<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agent extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'role_title',
        'division',
        'parent_id',
        'ai_model_id',
        'system_prompt',
        'sort_order',
        'is_active',
        'can_access_google',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'can_access_google' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Agent::class, 'parent_id')->orderBy('sort_order');
    }

    public function aiModel(): BelongsTo
    {
        return $this->belongsTo(AiModel::class, 'ai_model_id');
    }
}
