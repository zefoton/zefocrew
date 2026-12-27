<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Assistant;
use App\Models\McpServer;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class McpService
{
    public function __construct(
        private WebResearchService $webResearch
    ) {}

    public function discoverTools(McpServer $server): array
    {
        $url = $this->validateMcpUrl($server->endpoint_url);
        $headers = $this->buildHeaders($server);
        $sessionId = $this->initializeSession($url, $headers);
        if ($sessionId) {
            $headers['Mcp-Session-Id'] = $sessionId;
        }

        $res = Http::timeout(15)
            ->withHeaders($headers)
            ->post($url, [
                'jsonrpc' => '2.0',
                'id' => 2,
                'method' => 'tools/list',
                'params' => (object) [],
            ]);

        if (! $res->successful()) {
            $server->update([
                'last_synced_at' => now(),
                'last_status' => 'HTTP ' . $res->status(),
            ]);

            throw new RuntimeException("Gagal menghubungi MCP Server (HTTP {$res->status()}).");
        }

        $payload = $this->decodeMcpResponse($res);
        $tools = $payload['result']['tools'] ?? [];
        if (! is_array($tools)) {
            $tools = [];
        }

        $normalized = collect($tools)->map(fn ($t) => [
            'name' => (string) ($t['name'] ?? ''),
            'description' => (string) ($t['description'] ?? ''),
            'inputSchema' => $t['inputSchema'] ?? [],
        ])->filter(fn ($t) => $t['name'] !== '')->values()->all();

        $server->update([
            'tools' => $normalized,
            'last_synced_at' => now(),
            'last_status' => 'OK (' . count($normalized) . ' tools)',
        ]);

        return $normalized;
    }

    public function callTool(McpServer $server, string $toolName, array $arguments = [], ?string $sessionId = null): array
    {
        $url = $this->validateMcpUrl($server->endpoint_url);
        $headers = $this->buildHeaders($server);
        $sid = $sessionId ?: $this->initializeSession($url, $headers);
        if ($sid) {
            $headers['Mcp-Session-Id'] = $sid;
        }

        $res = Http::timeout(35)
            ->withHeaders($headers)
            ->post($url, [
                'jsonrpc' => '2.0',
                'id' => random_int(10, 9999),
                'method' => 'tools/call',
                'params' => [
                    'name' => $toolName,
                    'arguments' => empty($arguments) ? (object) [] : $arguments,
                ],
            ]);

        if (! $res->successful()) {
            throw new RuntimeException("MCP tools/call gagal (HTTP {$res->status()}).");
        }

        $payload = $this->decodeMcpResponse($res);
        $err = $payload['error'] ?? null;
        if ($err) {
            throw new RuntimeException('MCP Error: ' . ($err['message'] ?? json_encode($err)));
        }

        return [
            'ok' => true,
            'session_id' => $sid,
            'result' => $payload['result'] ?? null,
        ];
    }

    public function initializeSession(string $url, array $headers): ?string
    {
        try {
            $res = Http::timeout(10)
                ->withHeaders($headers)
                ->post($url, [
                    'jsonrpc' => '2.0',
                    'id' => 1,
                    'method' => 'initialize',
                    'params' => [
                        'protocolVersion' => '2024-11-05',
                        'capabilities' => (object) [],
                        'clientInfo' => [
                            'name' => 'ZefoCrew',
                            'version' => '1.0.0',
                        ],
                    ],
                ]);

            if (! $res->successful()) {
                return null;
            }

            $sid = $res->header('Mcp-Session-Id') ?: $res->header('mcp-session-id');
            if ($sid) {
                Http::timeout(5)
                    ->withHeaders(array_merge($headers, ['Mcp-Session-Id' => $sid]))
                    ->post($url, [
                        'jsonrpc' => '2.0',
                        'method' => 'notifications/initialized',
                    ]);
            }

            return $sid ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function getServersForAgent(Agent $agent): array
    {
        return McpServer::where('is_active', true)->get()
            ->filter(fn (McpServer $s) => in_array($agent->id, array_map('intval', $s->assigned_agent_ids ?? []), true))
            ->values()
            ->all();
    }

    public function getServersForAssistant(Assistant $assistant): array
    {
        return McpServer::where('is_active', true)->get()
            ->filter(fn (McpServer $s) => in_array($assistant->id, array_map('intval', $s->assigned_assistant_ids ?? []), true))
            ->values()
            ->all();
    }

    public function summarizeToolsForPrompt(array $servers): string
    {
        if (empty($servers)) {
            return '';
        }

        $lines = [];
        foreach ($servers as $srv) {
            $toolNames = collect($srv->tools ?? [])->map(fn ($t) => $t['name'] . (! empty($t['description']) ? " ({$t['description']})" : ''))->implode(', ');
            $lines[] = "- MCP '{$srv->name}' [{$srv->slug}]: " . ($toolNames ?: 'Belum ada tool tersinkron');
        }

        return "MCP Servers & Tools yang tersedia:\n" . implode("\n", $lines);
    }

    private function validateMcpUrl(string $url): string
    {
        $parts = parse_url(trim($url));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = (int) ($parts['port'] ?? 0);

        // Explicitly allow the isolated internal Playwright Browser MCP container
        if (in_array($host, ['browser', 'zefocrew-browser'], true) && $port === 8931) {
            return trim($url);
        }

        return $this->webResearch->validatePublicUrl($url);
    }

    private function decodeMcpResponse(Response $res): array
    {
        $body = trim((string) $res->body());
        if ($body === '') {
            return [];
        }

        $json = json_decode($body, true);
        if (is_array($json)) {
            return $json;
        }

        // Handle Streamable HTTP SSE format: "event: message\ndata: {...}"
        $lastPayload = [];
        foreach (preg_split('/\r?\n/', $body) ?: [] as $line) {
            if (str_starts_with($line, 'data:')) {
                $raw = trim(substr($line, 5));
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $lastPayload = $decoded;
                }
            }
        }

        return $lastPayload;
    }

    private function buildHeaders(McpServer $server): array
    {
        $headers = [
            'Accept' => 'application/json, text/event-stream',
            'Content-Type' => 'application/json',
        ];
        if ($server->auth_token) {
            $headerName = trim((string) ($server->auth_header_name ?: 'Authorization'));
            $val = $headerName === 'Authorization' && ! str_starts_with($server->auth_token, 'Bearer ')
                ? "Bearer {$server->auth_token}"
                : $server->auth_token;
            $headers[$headerName] = $val;
        }

        return $headers;
    }
}
