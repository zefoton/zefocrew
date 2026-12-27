<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class McpServer extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'transport',
        'endpoint_url',
        'auth_header_name',
        'auth_token',
        'tools',
        'assigned_agent_ids',
        'assigned_assistant_ids',
        'is_active',
        'last_synced_at',
        'last_status',
    ];

    protected $casts = [
        'auth_token' => 'encrypted',
        'tools' => 'array',
        'assigned_agent_ids' => 'array',
        'assigned_assistant_ids' => 'array',
        'is_active' => 'boolean',
        'last_synced_at' => 'datetime',
    ];
}
