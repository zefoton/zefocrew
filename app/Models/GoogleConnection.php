<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoogleConnection extends Model
{
    protected $fillable = [
        'user_id',
        'email',
        'selected_scopes',
        'granted_scopes',
        'access_token',
        'refresh_token',
        'expires_at',
        'needs_reauth',
    ];

    protected $casts = [
        'selected_scopes' => 'array',
        'granted_scopes' => 'array',
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'expires_at' => 'datetime',
        'needs_reauth' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
