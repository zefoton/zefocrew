<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\TaskRun;
use App\Services\TokenBudgetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class UsageController extends Controller
{
    public function index(Request $request, TokenBudgetService $tokenBudget): View
    {
        $range = (string) $request->query('range', '7d');
        $division = (string) $request->query('division', 'all');
        $model = (string) $request->query('model', 'all');
        $status = (string) $request->query('status', 'all');
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');
        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [15, 30, 50, 100], true)) {
            $perPage = 15;
        }

        $query = TaskRun::with(['task', 'provider']);

        $nowWib = Carbon::now('Asia/Jakarta');
        if ($range === 'today') {
            $query->where('created_at', '>=', $nowWib->copy()->startOfDay()->utc());
        } elseif ($range === '7d') {
            $query->where('created_at', '>=', $nowWib->copy()->subDays(7)->startOfDay()->utc());
        } elseif ($range === '30d') {
            $query->where('created_at', '>=', $nowWib->copy()->subDays(30)->startOfDay()->utc());
        } elseif ($range === 'custom' && $from !== '') {
            $query->where('created_at', '>=', Carbon::parse($from, 'Asia/Jakarta')->startOfDay()->utc());
            if ($to !== '') {
                $query->where('created_at', '<=', Carbon::parse($to, 'Asia/Jakarta')->endOfDay()->utc());
            }
        }

        if ($division !== 'all' && $division !== '') {
            $query->where('division', $division);
        }
        if ($model !== 'all' && $model !== '') {
            $query->where('model', $model);
        }
        if ($status !== 'all' && $status !== '') {
            $query->where('status', $status);
        }

        $statsRow = (clone $query)->selectRaw('
            COUNT(*) as total_calls,
            COALESCE(SUM(prompt_tokens), 0) as sum_prompt,
            COALESCE(SUM(completion_tokens), 0) as sum_completion,
            COALESCE(SUM(total_tokens), 0) as sum_total,
            COALESCE(AVG(duration_ms), 0) as avg_duration,
            SUM(CASE WHEN status = \'success\' THEN 1 ELSE 0 END) as success_calls
        ')->first();

        $byModel = (clone $query)
            ->selectRaw('model, division, COUNT(*) as calls, COALESCE(SUM(total_tokens), 0) as tokens, COALESCE(AVG(duration_ms), 0) as avg_ms')
            ->groupBy('model', 'division')
            ->orderByDesc('tokens')
            ->get();

        // Build daily breakdown in Asia/Jakarta timezone (works across PostgreSQL & SQLite)
        $dailyMap = [];
        $startDate = match ($range) {
            'today' => $nowWib->copy()->startOfDay(),
            '30d' => $nowWib->copy()->subDays(29)->startOfDay(),
            'custom' => $from !== '' ? Carbon::parse($from, 'Asia/Jakarta')->startOfDay() : $nowWib->copy()->subDays(6)->startOfDay(),
            default => $nowWib->copy()->subDays(6)->startOfDay(),
        };
        $endDate = ($range === 'custom' && $to !== '')
            ? Carbon::parse($to, 'Asia/Jakarta')->startOfDay()
            : $nowWib->copy()->startOfDay();

        if ($startDate->diffInDays($endDate) <= 90) {
            for ($cursor = $startDate->copy(); $cursor->lte($endDate); $cursor->addDay()) {
                $key = $cursor->format('Y-m-d');
                $dailyMap[$key] = [
                    'date' => $key,
                    'label' => $cursor->format('d M'),
                    'tokens' => 0,
                    'prompt' => 0,
                    'completion' => 0,
                    'calls' => 0,
                ];
            }
        }

        $rawForChart = (clone $query)->get(['total_tokens', 'prompt_tokens', 'completion_tokens', 'created_at']);
        foreach ($rawForChart as $row) {
            $day = $row->created_at?->timezone('Asia/Jakarta')->format('Y-m-d');
            if (! $day) {
                continue;
            }
            if (! isset($dailyMap[$day])) {
                $dailyMap[$day] = [
                    'date' => $day,
                    'label' => Carbon::parse($day)->format('d M'),
                    'tokens' => 0,
                    'prompt' => 0,
                    'completion' => 0,
                    'calls' => 0,
                ];
            }
            $dailyMap[$day]['tokens'] += (int) $row->total_tokens;
            $dailyMap[$day]['prompt'] += (int) $row->prompt_tokens;
            $dailyMap[$day]['completion'] += (int) $row->completion_tokens;
            $dailyMap[$day]['calls'] += 1;
        }
        ksort($dailyMap);
        $dailySeries = array_values($dailyMap);

        $availableModels = TaskRun::query()->distinct()->orderBy('model')->pluck('model');
        $runs = $query->latest()->paginate($perPage)->withQueryString();

        return view('console.usage', [
            'runs' => $runs,
            'byModel' => $byModel,
            'dailySeries' => $dailySeries,
            'availableModels' => $availableModels,
            'stats' => $statsRow,
            'dailyUsage' => $tokenBudget->getDailyUsage(),
            'dailyLimit' => $tokenBudget->getDailyLimit(),
            'usagePercent' => $tokenBudget->getUsagePercent(),
            'filters' => compact('range', 'division', 'model', 'status', 'from', 'to', 'perPage'),
        ]);
    }

    public function updateLimit(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'daily_token_limit' => ['required', 'integer', 'min:1000', 'max:500000000'],
        ]);

        $security = AppSetting::getValue('security_settings', []);
        $security['daily_token_limit'] = (int) $validated['daily_token_limit'];
        AppSetting::setValue('security_settings', $security);

        return back()->with('status', 'Batas token harian diperbarui menjadi ' . number_format((int) $validated['daily_token_limit']) . ' token.');
    }
}
