<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Assistant;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UsersController extends Controller
{
    public function index(): View
    {
        return view('console.users', [
            'users' => User::orderBy('id')->get(),
            'roles' => ['admin', 'user'],
            'features' => User::FEATURES,
            'assistants' => Assistant::orderBy('name')->get(['id', 'name', 'channel']),
            'agents' => Agent::orderBy('name')->get(['id', 'name', 'role_title']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['admin', 'user'])],
        ]);

        $created = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        AuditLogService::record('user_created', ['target_user_id' => $created->id, 'email' => $created->email, 'role' => $created->role]);

        return back()->with('status', "Pengguna {$validated['email']} ({$validated['role']}) ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => ['sometimes', 'required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', Rule::in(['admin', 'user'])],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->id === $request->user()->id && (! $validated['is_active'] || $validated['role'] !== $user->role)) {
            return back()->withErrors(['user' => 'Tidak dapat menonaktifkan atau mengubah role akun Anda sendiri.']);
        }

        $data = [
            'role' => $validated['role'],
            'is_active' => $validated['is_active'],
        ];
        if (array_key_exists('name', $validated)) {
            $data['name'] = $validated['name'];
        }
        if (array_key_exists('email', $validated)) {
            $data['email'] = $validated['email'];
        }
        if (array_key_exists('phone', $validated)) {
            $data['phone'] = $validated['phone'];
        }
        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);
        AuditLogService::record('user_updated', ['target_user_id' => $user->id, 'email' => $user->email, 'role' => $user->role, 'is_active' => $user->is_active]);

        return back()->with('status', "Data pengguna {$user->email} diperbarui.");
    }

    public function updatePermissions(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'features' => ['nullable', 'array'],
            'features.*' => ['string', Rule::in(array_keys(User::FEATURES))],
            'assistants' => ['nullable', 'array'],
            'assistants.*' => ['integer', 'exists:assistants,id'],
            'agents' => ['nullable', 'array'],
            'agents.*' => ['integer', 'exists:agents,id'],
            'daily_token_limit' => ['nullable', 'integer', 'min:0', 'max:500000000'],
        ]);

        $limit = isset($validated['daily_token_limit']) && (int) $validated['daily_token_limit'] > 0
            ? (int) $validated['daily_token_limit']
            : null;

        $permissions = [
            'features' => array_values($validated['features'] ?? []),
            'assistants' => array_values(array_map('intval', $validated['assistants'] ?? [])),
            'agents' => array_values(array_map('intval', $validated['agents'] ?? [])),
        ];

        $user->update([
            'permissions' => $permissions,
            'daily_token_limit' => $limit,
        ]);

        AuditLogService::record('user_permissions_updated', [
            'target_user_id' => $user->id,
            'email' => $user->email,
            'permissions' => $permissions,
            'daily_token_limit' => $limit,
        ]);

        return back()->with('status', "Izin granular & limit token untuk {$user->email} berhasil disimpan.");
    }

    public function resetTwoFactor(User $user): RedirectResponse
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLogService::record('admin_reset_two_factor', [
            'target_user_id' => $user->id,
            'email' => $user->email,
        ]);

        return back()->with('status', "2FA untuk pengguna {$user->email} telah direset.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Tidak dapat menghapus akun yang sedang login.']);
        }

        $email = $user->email;
        $id = $user->id;
        $user->delete();
        AuditLogService::record('user_deleted', ['target_user_id' => $id, 'email' => $email]);

        return back()->with('status', "Pengguna {$email} dihapus.");
    }
}
