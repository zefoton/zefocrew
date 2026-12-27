<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\GoogleWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GoogleOAuthController extends Controller
{
    public function saveConfig(Request $request, GoogleWorkspaceService $google): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'client_id' => ['required', 'string', 'max:300'],
            'client_secret' => ['nullable', 'string', 'max:300'],
            'scopes' => ['nullable', 'array'],
            'scopes.*' => ['string'],
        ]);

        $google->saveOAuthConfig(
            $validated['client_id'],
            $validated['client_secret'] ?? null,
            $validated['scopes'] ?? []
        );

        AuditLogService::record('google_oauth_config_saved', ['scopes' => $validated['scopes'] ?? []]);

        return redirect()->route('console.settings', ['tab' => 'google'])
            ->with('status', 'Konfigurasi Google OAuth & pilihan akses (scopes) disimpan.');
    }

    public function redirect(Request $request, GoogleWorkspaceService $google): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $cfg = $google->getOAuthConfig();
        $state = Str::random(32);
        $request->session()->put('google_oauth_state', $state);
        $request->session()->put('google_oauth_return_token', (string) $request->session()->get('zf_session_token', ''));

        try {
            $url = $google->buildAuthUrl(route('google.oauth.callback'), $state, $cfg['selected_scopes']);

            return redirect()->away($url);
        } catch (\Throwable $e) {
            return redirect()->route('console.settings', ['tab' => 'google'])
                ->withErrors(['google' => $e->getMessage()]);
        }
    }

    public function callback(Request $request, GoogleWorkspaceService $google): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $sessionToken = (string) ($request->session()->pull('google_oauth_return_token') ?: $request->session()->get('zf_session_token', ''));
        $settingsUrl = $sessionToken !== ''
            ? route('console.settings', ['sessionToken' => $sessionToken, 'tab' => 'google'])
            : route('home');

        if ($request->filled('error')) {
            return redirect($settingsUrl)->withErrors(['google' => 'Google OAuth dibatalkan: ' . $request->query('error')]);
        }

        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $providedState = (string) $request->query('state', '');
        if ($expectedState === '' || ! hash_equals($expectedState, $providedState)) {
            abort(403, 'Invalid OAuth state.');
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect($settingsUrl)->withErrors(['google' => 'Kode OAuth dari Google kosong.']);
        }

        try {
            $conn = $google->exchangeCode($code, route('google.oauth.callback'), $request->user()->id);
            AuditLogService::record('google_oauth_connected', ['email' => $conn->email, 'scopes' => $conn->granted_scopes]);

            return redirect($settingsUrl)->with('status', "Akun Google ({$conn->email}) berhasil terhubung dengan scope terbaru.");
        } catch (\Throwable $e) {
            return redirect($settingsUrl)->withErrors(['google' => $e->getMessage()]);
        }
    }

    public function disconnect(Request $request, GoogleWorkspaceService $google): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $conn = $google->getConnection();
        if ($conn) {
            AuditLogService::record('google_oauth_disconnected', ['email' => $conn->email]);
            $conn->delete();
        }

        return redirect()->route('console.settings', ['tab' => 'google'])
            ->with('status', 'Koneksi Google Workspace diputuskan.');
    }

    public function saveSimple(Request $request, GoogleWorkspaceService $google): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'ical_url' => ['nullable', 'url', 'max:1000'],
            'imap_host' => ['nullable', 'string', 'max:160'],
            'imap_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'imap_email' => ['nullable', 'email', 'max:190'],
            'imap_password' => ['nullable', 'string', 'max:200'],
        ]);

        try {
            $google->saveSimpleConfig(
                $validated['ical_url'] ?? '',
                $validated['imap_host'] ?? 'imap.gmail.com',
                (int) ($validated['imap_port'] ?? 993),
                $validated['imap_email'] ?? '',
                $validated['imap_password'] ?? null
            );
            AuditLogService::record('google_simple_config_saved', [
                'has_ical' => ! empty($validated['ical_url']),
                'imap_email' => $validated['imap_email'] ?? '',
            ]);

            return redirect()->route('console.settings', ['tab' => 'google'])
                ->with('status', 'Pengaturan Google Calendar (iCal) & Email (IMAP) berhasil disimpan.');
        } catch (\Throwable $e) {
            return redirect()->route('console.settings', ['tab' => 'google'])
                ->withErrors(['google' => $e->getMessage()]);
        }
    }

    public function testSimple(Request $request, GoogleWorkspaceService $google): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $res = $google->testSimpleConnection();

        return redirect()->route('console.settings', ['tab' => 'google'])
            ->with($res['ok'] ? 'status' : 'error', $res['message']);
    }
}
