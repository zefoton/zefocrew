<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'is_active', 'permissions', 'daily_token_limit'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const FEATURES = [
        'tasks' => 'Tasks & Perintah Utama',
        'approvals' => 'Approvals (OK / BATAL)',
        'playground' => 'Playground AI',
        'models' => 'Katalog Models (CRUD)',
        'jobs' => 'Jobs & Routines',
        'memories' => 'Memori Jangka Panjang',
        'leads' => 'Leads & Klien',
        'org_reorder' => 'Drag & Drop Org Chart',
        'wa_web' => 'Kirim Pesan via WA Web',
        'knowledge' => 'Kelola Knowledge Base (RAG)',
        'mcp' => 'Kelola MCP Servers',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'permissions' => 'array',
            'daily_token_limit' => 'integer',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function hasTwoFactorEnabled(): bool
    {
        return ! empty($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' && $this->is_active;
    }

    public function hasRole(string ...$roles): bool
    {
        return $this->is_active && in_array($this->role, $roles, true);
    }

    public function canEditFeature(string $feature): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->role === 'admin') {
            return true;
        }

        $features = (array) data_get($this->permissions, 'features', []);
        if (array_is_list($features)) {
            return in_array($feature, $features, true);
        }

        return (bool) ($features[$feature] ?? false);
    }

    public function canEditAssistant(int|Assistant $assistant): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->role === 'admin') {
            return true;
        }

        $id = $assistant instanceof Assistant ? $assistant->id : $assistant;
        $allowed = array_map('intval', (array) data_get($this->permissions, 'assistants', []));

        return in_array($id, $allowed, true);
    }

    public function canEditAgent(int|Agent $agent): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->role === 'admin') {
            return true;
        }

        $id = $agent instanceof Agent ? $agent->id : $agent;
        $allowed = array_map('intval', (array) data_get($this->permissions, 'agents', []));

        return in_array($id, $allowed, true);
    }
}
