<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'task_id',
        'round',
        'reviewer_division',
        'reviewer_model',
        'verdict',
        'notes',
    ];

    protected $casts = [
        'round' => 'integer',
    ];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
