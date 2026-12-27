<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Assistant extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'role_title',
        'personality',
        'ai_model_id',
        'channel',
        'whitelist_targets',
        'whitelist_senders',
        'require_tag_in_group',
        'only_log_tagged',
        'rate_limit_per_minute',
        'context_window_messages',
        'allow_internal_tools',
        'is_active',
    ];

    protected $casts = [
        'require_tag_in_group' => 'boolean',
        'only_log_tagged' => 'boolean',
        'rate_limit_per_minute' => 'integer',
        'context_window_messages' => 'integer',
        'allow_internal_tools' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function aiModel(): BelongsTo
    {
        return $this->belongsTo(AiModel::class, 'ai_model_id');
    }

    public function parsedWhitelist(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->whitelist_targets))));
    }

    public function parsedSenderWhitelist(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->whitelist_senders))));
    }
}
