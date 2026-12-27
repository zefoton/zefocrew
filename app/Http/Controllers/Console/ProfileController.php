<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\TokenBudgetService;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(Request $request, TokenBudgetService $tokenBudget, TotpService $totp): View
    {
        $user = $request->user();

        $pendingQrSvg = null;
        $pendingSecret = null;

        if (! empty($user->two_factor_secret) && $user->two_factor_confirmed_at === null) {
            $pendingSecret = (string) $user->two_factor_secret;
            $uri = $totp->getOtpAuthUri('ZefoCrew', $user->email, $pendingSecret);
            $pendingQrSvg = $totp->renderQrSvg($uri, 188);
        }

        return view('console.profile', [
            'user' => $user,
            'dailyUsage' => $tokenBudget->getUserDailyUsage($user),
            'features' => User::FEATURES,
            'pendingSecret' => $pendingSecret,
            'pendingQrSvg' => $pendingQrSvg,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
        ]);

        AuditLogService::record('profile_updated', ['email' => $user->email]);

        return redirect()->route('console.profile')
            ->with('status', 'Informasi profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        AuditLogService::record('password_changed', ['email' => $user->email]);

        return redirect()->route('console.profile')
            ->with('status', 'Password berhasil diperbarui.');
    }

    public function setupTwoFactor(Request $request, TotpService $totp): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('console.profile')
                ->withErrors(['two_factor' => '2FA sudah aktif di akun Anda.']);
        }

        $user->forceFill([
            'two_factor_secret' => $totp->generateSecret(),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLogService::record('two_factor_setup_started', ['email' => $user->email]);

        return redirect()->route('console.profile')
            ->with('status', 'Scan QR Code menggunakan Google Authenticator atau Proton Authenticator, lalu masukkan kode 6 digit untuk mengaktifkan 2FA.');
    }

    public function confirmTwoFactor(Request $request, TotpService $totp): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:16'],
        ]);

        if (empty($user->two_factor_secret)) {
            return redirect()->route('console.profile')
                ->withErrors(['code' => 'Setup 2FA belum dimulai. Klik Aktifkan 2FA terlebih dahulu.']);
        }

        if (! $totp->verifyCode((string) $user->two_factor_secret, $validated['code'])) {
            return redirect()->route('console.profile')
                ->withErrors(['code' => 'Kode 6 digit TOTP tidak cocok. Pastikan jam perangkat sinkron lalu coba lagi.']);
        }

        $recoveryCodes = $totp->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_recovery_codes' => $recoveryCodes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        AuditLogService::record('two_factor_enabled', ['email' => $user->email]);

        return redirect()->route('console.profile')
            ->with('status', 'Autentikasi Dua Faktor (2FA) berhasil diaktifkan!')
            ->with('recovery_codes_once', $recoveryCodes);
    }

    public function regenerateRecoveryCodes(Request $request, TotpService $totp): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('console.profile')
                ->withErrors(['two_factor' => '2FA belum aktif di akun ini.']);
        }

        $recoveryCodes = $totp->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => $recoveryCodes,
        ])->save();

        AuditLogService::record('two_factor_recovery_regenerated', ['email' => $user->email]);

        return redirect()->route('console.profile')
            ->with('status', 'Recovery codes baru berhasil dibuat. Simpan di tempat aman.')
            ->with('recovery_codes_once', $recoveryCodes);
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            $request->validate([
                'current_password' => ['required', 'current_password'],
            ]);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        AuditLogService::record('two_factor_disabled', ['email' => $user->email]);

        return redirect()->route('console.profile')
            ->with('status', 'Autentikasi Dua Faktor (2FA) telah dinonaktifkan.');
    }
}
