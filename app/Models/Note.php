<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Note extends Model
{
    public const COLORS = ['default', 'amber', 'emerald', 'sky', 'indigo', 'rose'];

    protected $fillable = [
        'title',
        'type',
        'content',
        'items',
        'color',
        'is_pinned',
        'is_archived',
        'source',
        'created_by',
        'owner_sender_id',
        'access_rules',
    ];

    protected $casts = [
        'items' => 'array',
        'access_rules' => 'array',
        'is_pinned' => 'boolean',
        'is_archived' => 'boolean',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function displayTitle(): string
    {
        $title = trim((string) $this->title);
        if ($title !== '') {
            return $title;
        }

        if ($this->type === 'checklist') {
            $first = data_get($this->items, '0.text', 'Daftar Tanpa Judul');

            return mb_substr((string) $first, 0, 60);
        }

        $line = strtok(trim((string) $this->content), "\n");

        return $line ? mb_substr($line, 0, 60) : "Catatan #{$this->id}";
    }
}
