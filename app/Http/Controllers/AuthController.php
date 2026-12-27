<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogService;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request, string $entranceToken): View|RedirectResponse
    {
        $this->assertValidEntranceToken($request, $entranceToken);

        if (Auth::check() && $request->session()->has('zf_session_token')) {
            $token = (string) $request->session()->get('zf_session_token');
            URL::defaults(['sessionToken' => $token]);

            return redirect()->route('console.index', ['sessionToken' => $token]);
        }

        return view('auth.login', [
            'entranceToken' => $entranceToken,
        ]);
    }

    public function login(Request $request, string $entranceToken): RedirectResponse
    {
        $this->assertValidEntranceToken($request, $entranceToken);

        if ($request->filled('website_url')) {
            return back()->withErrors(['email' => 'Permintaan tidak valid.']);
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! $user->is_active || ! Hash::check($credentials['password'], $user->password)) {
            AuditLogService::record('login_failed', ['email' => $credentials['email']]);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak cocok.']);
        }

        if ($user->hasTwoFactorEnabled()) {
            $request->session()->regenerate();
            $request->session()->put([
                'zf_entrance_token' => $entranceToken,
                'zf_2fa_user_id' => $user->id,
                'zf_2fa_expires_at' => now()->addMinutes(10)->timestamp,
            ]);

            return redirect()->route('login.two-factor', ['entranceToken' => $entranceToken]);
        }

        return $this->completeLogin($request, $user, false);
    }

    public function showTwoFactor(Request $request, string $entranceToken): View|RedirectResponse
    {
        $this->assertValidEntranceToken($request, $entranceToken);

        $user = $this->resolvePendingTwoFactorUser($request);
        if (! $user) {
            return redirect()->route('login', ['entranceToken' => $entranceToken])
                ->withErrors(['email' => 'Sesi verifikasi 2FA telah kedaluwarsa. Silakan login ulang.']);
        }

        return view('auth.two-factor', [
            'entranceToken' => $entranceToken,
            'email' => $user->email,
        ]);
    }

    public function verifyTwoFactor(Request $request, string $entranceToken, TotpService $totp): RedirectResponse
    {
        $this->assertValidEntranceToken($request, $entranceToken);

        $user = $this->resolvePendingTwoFactorUser($request);
        if (! $user) {
            return redirect()->route('login', ['entranceToken' => $entranceToken])
                ->withErrors(['email' => 'Sesi verifikasi 2FA telah kedaluwarsa. Silakan login ulang.']);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $rawCode = trim($validated['code']);
        $normalizedTotp = preg_replace('/[\s-]+/', '', $rawCode) ?? '';
        $secret = (string) $user->two_factor_secret;

        $verified = false;
        $method = 'totp';

        if (preg_match('/^\d{6}$/', $normalizedTotp) && $totp->verifyCode($secret, $normalizedTotp)) {
            $replayKey = "zf_totp_used:{$user->id}:{$normalizedTotp}";
            if (Cache::add($replayKey, true, 90)) {
                $verified = true;
            }
        } else {
            $recoveryCodes = (array) ($user->two_factor_recovery_codes ?? []);
            $normalizedRecovery = strtoupper($rawCode);
            foreach ($recoveryCodes as $idx => $storedCode) {
                if (hash_equals(strtoupper((string) $storedCode), $normalizedRecovery)) {
                    unset($recoveryCodes[$idx]);
                    $user->forceFill([
                        'two_factor_recovery_codes' => array_values($recoveryCodes),
                    ])->save();
                    $verified = true;
                    $method = 'recovery_code';
                    break;
                }
            }
        }

        if (! $verified) {
            AuditLogService::record('two_factor_failed', ['email' => $user->email], $user);

            return back()->withErrors([
                'code' => 'Kode autentikator atau recovery code tidak valid.',
            ]);
        }

        return $this->completeLogin($request, $user, true, $method);
    }

    public function extendSession(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $hours = ! empty($validated['days'])
            ? ((int) $validated['days']) * 24
            : (int) ($validated['hours'] ?? 5);

        $newExpiry = now()->addHours($hours);
        $request->session()->put('zf_session_expires_at', $newExpiry->timestamp);

        return back()->with('status', "Masa aktif sesi diperpanjang {$hours} jam (hingga {$newExpiry->timezone('Asia/Jakarta')->format('d M Y H:i')} WIB).");
    }

    public function logout(Request $request): RedirectResponse
    {
        AuditLogService::record('logout', ['email' => Auth::user()?->email], Auth::user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function completeLogin(Request $request, User $user, bool $twoFactor, string $method = 'password'): RedirectResponse
    {
        Auth::login($user, false);
        AuditLogService::record('login_success', [
            'email' => $user->email,
            'two_factor' => $twoFactor,
            'method' => $method,
        ], $user);

        $request->session()->forget(['zf_entrance_token', 'zf_2fa_user_id', 'zf_2fa_expires_at']);
        $request->session()->regenerate();

        $sessionToken = Str::random(24);
        $defaultMinutes = (int) config('session.lifetime', 120);
        $request->session()->put([
            'zf_session_token' => $sessionToken,
            'zf_session_expires_at' => now()->addMinutes($defaultMinutes)->timestamp,
        ]);

        URL::defaults(['sessionToken' => $sessionToken]);

        return redirect()->route('console.index', ['sessionToken' => $sessionToken]);
    }

    private function resolvePendingTwoFactorUser(Request $request): ?User
    {
        $userId = (int) $request->session()->get('zf_2fa_user_id', 0);
        $expiresAt = (int) $request->session()->get('zf_2fa_expires_at', 0);

        if ($userId <= 0 || now()->timestamp >= $expiresAt) {
            $request->session()->forget(['zf_2fa_user_id', 'zf_2fa_expires_at']);

            return null;
        }

        $user = User::find($userId);
        if (! $user || ! $user->is_active || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['zf_2fa_user_id', 'zf_2fa_expires_at']);

            return null;
        }

        return $user;
    }

    private function assertValidEntranceToken(Request $request, string $provided): void
    {
        $expected = (string) $request->session()->get('zf_entrance_token', '');
        if ($expected === '' || ! hash_equals($expected, $provided)) {
            abort(404);
        }
    }
}
