<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approval extends Model
{
    protected $fillable = [
        'approval_code',
        'task_id',
        'action_type',
        'target',
        'payload',
        'payload_hash',
        'status',
        'expires_at',
        'decided_at',
        'executed_at',
        'execution_output',
    ];

    protected $casts = [
        'payload' => 'array',
        'expires_at' => 'datetime',
        'decided_at' => 'datetime',
        'executed_at' => 'datetime',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public static function computePayloadHash(string $actionType, string $target, array $payload): string
    {
        $canonical = json_encode([
            'action_type' => $actionType,
            'target' => $target,
            'payload' => $payload,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return hash('sha256', (string) $canonical);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
