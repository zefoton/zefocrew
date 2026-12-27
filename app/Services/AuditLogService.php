<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogService
{
    public static function record(string $event, array $details = [], ?User $user = null): void
    {
        try {
            $actor = $user ?? auth()->user();
            $req = request();

            AuditLog::create([
                'user_id' => $actor?->id,
                'event' => $event,
                'ip_address' => $req ? $req->ip() : null,
                'user_agent' => $req ? substr((string) $req->userAgent(), 0, 255) : null,
                'details' => $details,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            // Never let audit logging break primary request flows
        }
    }
}
