<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiProvider extends Model
{
    protected $fillable = [
        'name',
        'template',
        'base_url',
        'api_key',
        'available_models',
        'default_model',
        'is_active',
        'last_tested_at',
        'last_test_status',
        'last_test_message',
    ];

    protected $hidden = [
        'api_key',
    ];

    protected $casts = [
        'api_key' => 'encrypted',
        'available_models' => 'array',
        'is_active' => 'boolean',
        'last_tested_at' => 'datetime',
    ];

    public function models(): HasMany
    {
        return $this->hasMany(AiModel::class, 'provider_id');
    }

    public function maskedKey(): string
    {
        $key = (string) $this->api_key;
        if (strlen($key) <= 8) {
            return '••••••••';
        }

        return substr($key, 0, 4) . '••••••••' . substr($key, -4);
    }
}
