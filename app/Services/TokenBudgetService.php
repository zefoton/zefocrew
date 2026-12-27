<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Task;
use App\Models\TaskRun;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

class TokenBudgetService
{
    public function getDailyUsage(): int
    {
        $startOfDay = Carbon::now('Asia/Jakarta')->startOfDay()->utc();

        return (int) TaskRun::query()
            ->where('created_at', '>=', $startOfDay)
            ->sum('total_tokens');
    }

    public function getUserDailyUsage(User $user): int
    {
        $startOfDay = Carbon::now('Asia/Jakarta')->startOfDay()->utc();

        return (int) TaskRun::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $startOfDay)
            ->sum('total_tokens');
    }

    public function canUserSpend(User $user): bool
    {
        if (! $this->canSpend()) {
            return false;
        }

        if ($user->daily_token_limit === null || $user->daily_token_limit <= 0) {
            return true;
        }

        return $this->getUserDailyUsage($user) < $user->daily_token_limit;
    }

    public function getDailyLimit(): int
    {
        $security = AppSetting::getValue('security_settings', []);
        $dbLimit = (int) ($security['daily_token_limit'] ?? 0);

        return max(1, $dbLimit > 0 ? $dbLimit : (int) config('zefocrew.ai.daily_token_limit', 2000000));
    }

    public function getUsagePercent(): float
    {
        return round(($this->getDailyUsage() / $this->getDailyLimit()) * 100, 2);
    }

    public function canSpend(): bool
    {
        return $this->getDailyUsage() < $this->getDailyLimit();
    }

    public function claimDailyWarningIfNeeded(): bool
    {
        $warnPercent = (int) config('zefocrew.ai.token_warn_percent', 80);
        if ($this->getUsagePercent() < $warnPercent) {
            return false;
        }

        $dateKey = Carbon::now('Asia/Jakarta')->format('Y-m-d');
        $cacheKey = "zefocrew:token_warn_sent:{$dateKey}";

        return Cache::add($cacheKey, true, now()->addHours(24));
    }

    public function recordRun(
        Task $task,
        string $division,
        string $model,
        int $promptTokens,
        int $completionTokens,
        int $durationMs,
        string $status = 'success',
        ?string $errorMessage = null,
        ?int $providerId = null,
        ?int $userId = null
    ): TaskRun {
        return TaskRun::create([
            'task_id' => $task->id,
            'provider_id' => $providerId,
            'user_id' => $userId,
            'division' => $division,
            'model' => $model,
            'prompt_tokens' => max(0, $promptTokens),
            'completion_tokens' => max(0, $completionTokens),
            'total_tokens' => max(0, $promptTokens + $completionTokens),
            'duration_ms' => max(0, $durationMs),
            'status' => $status,
            'error_message' => $errorMessage,
        ]);
    }
}
