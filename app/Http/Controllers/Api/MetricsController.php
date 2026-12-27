<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServerMetric;
use App\Models\ServerNode;
use App\Services\GowaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class MetricsController extends Controller
{
    public function report(Request $request, GowaService $gowa): JsonResponse
    {
        $bearer = (string) $request->bearerToken();
        if ($bearer === '') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $tokenHash = hash('sha256', $bearer);
        $node = ServerNode::where('token_hash', $tokenHash)->where('is_active', true)->first();
        if (! $node) {
            return response()->json(['error' => 'Invalid node token'], 401);
        }

        $validated = $request->validate([
            'cpu_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'ram_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'disk_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'uptime_seconds' => ['required', 'integer', 'min:0'],
            'ssl_days_remaining' => ['nullable', 'integer', 'min:-365', 'max:3650'],
        ]);

        $metric = ServerMetric::create([
            'node_name' => $node->name,
            'cpu_percent' => $validated['cpu_percent'],
            'ram_percent' => $validated['ram_percent'],
            'disk_percent' => $validated['disk_percent'],
            'uptime_seconds' => $validated['uptime_seconds'],
            'ssl_days_remaining' => $validated['ssl_days_remaining'] ?? null,
            'raw_payload' => $validated,
            'recorded_at' => now(),
        ]);

        $node->update(['last_seen_at' => now()]);

        $this->checkThresholdsAndAlert($metric, $gowa);

        return response()->json(['status' => 'recorded', 'node' => $node->name], 201);
    }

    public function health(): JsonResponse
    {
        $dbOk = false;
        $redisOk = false;

        try {
            DB::select('SELECT 1');
            $dbOk = true;
        } catch (\Throwable) {
        }

        try {
            Redis::connection()->ping();
            $redisOk = true;
        } catch (\Throwable) {
        }

        $healthy = $dbOk && $redisOk;

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'postgres' => $dbOk,
            'redis' => $redisOk,
            'timestamp' => now()->toIso8601String(),
        ], $healthy ? 200 : 503);
    }

    private function checkThresholdsAndAlert(ServerMetric $metric, GowaService $gowa): void
    {
        $alerts = [];
        if ($metric->disk_percent >= (float) config('zefocrew.monitoring.disk_threshold', 85)) {
            $alerts[] = "Disk {$metric->disk_percent}%";
        }
        if ($metric->cpu_percent >= (float) config('zefocrew.monitoring.cpu_threshold', 90)) {
            $alerts[] = "CPU {$metric->cpu_percent}%";
        }
        if ($metric->ram_percent >= (float) config('zefocrew.monitoring.ram_threshold', 90)) {
            $alerts[] = "RAM {$metric->ram_percent}%";
        }
        if ($metric->ssl_days_remaining !== null && $metric->ssl_days_remaining <= (int) config('zefocrew.monitoring.ssl_days_threshold', 14)) {
            $alerts[] = "SSL sisa {$metric->ssl_days_remaining} hari";
        }

        if ($alerts === []) {
            return;
        }

        $lockKey = "zefocrew:alert:{$metric->node_name}:" . md5(implode(',', $alerts));
        if (Cache::add($lockKey, true, now()->addMinutes(30))) {
            $gowa->sendToOwner(
                "ALERT SERVER [{$metric->node_name}]: " . implode(', ', $alerts),
                ['type' => 'server_alert', 'node' => $metric->node_name]
            );
        }
    }
}
