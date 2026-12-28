<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    protected $fillable = [
        'name',
        'type',
        'cron_expression',
        'prompt',
        'assistant_id',
        'target_channel',
        'target_id',
        'run_once',
        'is_active',
        'last_run_at',
    ];

    protected $casts = [
        'assistant_id' => 'integer',
        'run_once' => 'boolean',
        'is_active' => 'boolean',
        'last_run_at' => 'datetime',
    ];

    public function assistant(): BelongsTo
    {
        return $this->belongsTo(Assistant::class);
    }
}
