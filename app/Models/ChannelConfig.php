<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChannelConfig extends Model
{
    protected $fillable = [
        'channel',
        'is_active',
        'config',
        'last_status',
        'last_checked_at',
    ];

    protected $hidden = [
        'config',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'config' => 'encrypted:array',
        'last_checked_at' => 'datetime',
    ];
}
