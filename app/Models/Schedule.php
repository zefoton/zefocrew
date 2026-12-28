<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    protected $fillable = [
        'name',
        'type',
        'cron_expression',
        'prompt',
        'run_once',
        'is_active',
        'last_run_at',
    ];

    protected $casts = [
        'run_once' => 'boolean',
        'is_active' => 'boolean',
        'last_run_at' => 'datetime',
    ];
}
