<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Assistant;
use App\Models\McpServer;
use App\Services\AuditLogService;
use App\Services\McpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class McpController extends Controller
{
    public function index(): View
    {
        return view('console.mcp', [
            'servers' => McpServer::orderBy('id')->get(),
            'agents' => Agent::orderBy('name')->get(['id', 'name', 'role_title']),
            'assistants' => Assistant::orderBy('name')->get(['id', 'name', 'channel']),
        ]);
    }

    public function store(Request $request, McpService $mcp): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('mcp'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'endpoint_url' => ['required', 'url', 'max:500'],
            'auth_header_name' => ['nullable', 'string', 'max:100'],
            'auth_token' => ['nullable', 'string', 'max:1000'],
            'assigned_agent_ids' => ['nullable', 'array'],
            'assigned_agent_ids.*' => ['integer', 'exists:agents,id'],
            'assigned_assistant_ids' => ['nullable', 'array'],
            'assigned_assistant_ids.*' => ['integer', 'exists:assistants,id'],
        ]);

        $slug = Str::slug($validated['name']);
        while (McpServer::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::random(3);
        }

        $server = McpServer::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'transport' => 'http',
            'endpoint_url' => trim($validated['endpoint_url']),
            'auth_header_name' => trim((string) ($validated['auth_header_name'] ?? '')) ?: 'Authorization',
            'auth_token' => ($validated['auth_token'] ?? null) ?: null,
            'assigned_agent_ids' => array_values(array_map('intval', $validated['assigned_agent_ids'] ?? [])),
            'assigned_assistant_ids' => array_values(array_map('intval', $validated['assigned_assistant_ids'] ?? [])),
            'is_active' => true,
        ]);

        try {
            $tools = $mcp->discoverTools($server);
            $msg = "MCP Server '{$server->name}' ditambahkan (" . count($tools) . ' tools ditemukan).';
        } catch (\Throwable $e) {
            $msg = "MCP Server '{$server->name}' disimpan, namun sinkronisasi tools gagal: {$e->getMessage()}";
        }

        AuditLogService::record('mcp_created', ['mcp_id' => $server->id, 'name' => $server->name]);

        return back()->with('status', $msg);
    }

    public function update(Request $request, McpServer $mcpServer): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('mcp'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'endpoint_url' => ['required', 'url', 'max:500'],
            'auth_header_name' => ['nullable', 'string', 'max:100'],
            'auth_token' => ['nullable', 'string', 'max:1000'],
            'assigned_agent_ids' => ['nullable', 'array'],
            'assigned_agent_ids.*' => ['integer', 'exists:agents,id'],
            'assigned_assistant_ids' => ['nullable', 'array'],
            'assigned_assistant_ids.*' => ['integer', 'exists:assistants,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data = [
            'name' => $validated['name'],
            'endpoint_url' => trim($validated['endpoint_url']),
            'auth_header_name' => trim((string) ($validated['auth_header_name'] ?? '')) ?: 'Authorization',
            'assigned_agent_ids' => array_values(array_map('intval', $validated['assigned_agent_ids'] ?? [])),
            'assigned_assistant_ids' => array_values(array_map('intval', $validated['assigned_assistant_ids'] ?? [])),
            'is_active' => $request->boolean('is_active', true),
        ];

        if (! empty($validated['auth_token'])) {
            $data['auth_token'] = $validated['auth_token'];
        }

        $mcpServer->update($data);
        AuditLogService::record('mcp_updated', ['mcp_id' => $mcpServer->id, 'name' => $mcpServer->name]);

        return back()->with('status', "MCP Server '{$mcpServer->name}' & penugasan agen diperbarui.");
    }

    public function discover(Request $request, McpServer $mcpServer, McpService $mcp): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('mcp'), 403);

        try {
            $tools = $mcp->discoverTools($mcpServer);

            return back()->with('status', "Sinkronisasi '{$mcpServer->name}' berhasil: " . count($tools) . ' tools dimuat.');
        } catch (\Throwable $e) {
            return back()->withErrors(['mcp' => $e->getMessage()]);
        }
    }

    public function callTool(Request $request, McpServer $mcpServer, McpService $mcp): JsonResponse
    {
        abort_unless($request->user()->canEditFeature('mcp'), 403);

        $validated = $request->validate([
            'tool_name' => ['required', 'string', 'max:160'],
            'arguments_json' => ['nullable', 'string', 'max:10000'],
        ]);

        $args = [];
        if (! empty($validated['arguments_json'])) {
            $decoded = json_decode($validated['arguments_json'], true);
            if (! is_array($decoded)) {
                return response()->json(['ok' => false, 'error' => 'Format JSON arguments tidak valid.'], 422);
            }
            $args = $decoded;
        }

        try {
            $res = $mcp->callTool($mcpServer, $validated['tool_name'], $args);
            AuditLogService::record('mcp_tool_called', ['mcp_id' => $mcpServer->id, 'tool' => $validated['tool_name']]);

            return response()->json($res);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 502);
        }
    }

    public function destroy(Request $request, McpServer $mcpServer): RedirectResponse
    {
        abort_unless($request->user()->canEditFeature('mcp'), 403);

        $name = $mcpServer->name;
        $id = $mcpServer->id;
        $mcpServer->delete();
        AuditLogService::record('mcp_deleted', ['mcp_id' => $id, 'name' => $name]);

        return back()->with('status', "MCP Server '{$name}' dihapus.");
    }
}
