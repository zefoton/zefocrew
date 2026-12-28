<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    protected $fillable = [
        'task_number',
        'command_type',
        'division',
        'assistant_id',
        'target_channel',
        'target_id',
        'title',
        'prompt',
        'status',
        'result',
        'review_notes',
        'deadline_at',
        'steps_used',
        'max_steps',
    ];

    protected $casts = [
        'assistant_id' => 'integer',
        'deadline_at' => 'datetime',
        'steps_used' => 'integer',
        'max_steps' => 'integer',
    ];

    public function runs(): HasMany
    {
        return $this->hasMany(TaskRun::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class);
    }
}
