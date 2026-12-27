<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        if (! Auth::attempt($credentials, false)) {
            AuditLogService::record('login_failed', ['email' => $credentials['email']]);

            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak cocok.']);
        }

        AuditLogService::record('login_success', ['email' => $credentials['email']], Auth::user());

        $request->session()->forget('zf_entrance_token');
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

    private function assertValidEntranceToken(Request $request, string $provided): void
    {
        $expected = (string) $request->session()->get('zf_entrance_token', '');
        if ($expected === '' || ! hash_equals($expected, $provided)) {
            abort(404);
        }
    }
}
