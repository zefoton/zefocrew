<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServerNode extends Model
{
    protected $fillable = [
        'name',
        'host',
        'token_hash',
        'is_active',
        'last_seen_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_seen_at' => 'datetime',
    ];
}
