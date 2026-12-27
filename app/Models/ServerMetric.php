<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServerMetric extends Model
{
    protected $fillable = [
        'node_name',
        'cpu_percent',
        'ram_percent',
        'disk_percent',
        'uptime_seconds',
        'ssl_days_remaining',
        'raw_payload',
        'recorded_at',
    ];

    protected $casts = [
        'cpu_percent' => 'float',
        'ram_percent' => 'float',
        'disk_percent' => 'float',
        'uptime_seconds' => 'integer',
        'ssl_days_remaining' => 'integer',
        'raw_payload' => 'array',
        'recorded_at' => 'datetime',
    ];
}
