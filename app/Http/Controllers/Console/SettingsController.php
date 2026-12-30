<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\AiProvider;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\ChannelConfig;
use App\Services\AuditLogService;
use App\Services\BackupService;
use App\Services\ChannelNotificationService;
use App\Services\GoogleWorkspaceService;
use App\Services\GowaService;
use App\Services\ProviderService;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingsController extends Controller
{
    public function index(Request $request, GowaService $gowa, TelegramService $telegram, BackupService $backups, GoogleWorkspaceService $google): View
    {
        abort_unless($request->user()->isAdmin(), 403, 'Hanya Admin yang dapat mengakses pengaturan sistem.');

        $tab = (string) $request->query('tab', 'security');
        if (! in_array($tab, ['security', 'appearance', 'providers', 'channels', 'notifications', 'google', 'backup', 'audit'], true)) {
            $tab = 'security';
        }

        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [15, 30, 50, 100], true)) {
            $perPage = 15;
        }

        return view('console.settings', [
            'tab' => $tab,
            'templates' => ProviderService::templates(),
            'providers' => AiProvider::orderBy('id')->get(),
            'waSettings' => $gowa->getSettings(),
            'waDeviceStatus' => $tab === 'channels' ? $gowa->getDeviceStatus() : ['ok' => false, 'state' => 'unknown'],
            'waChannel' => ChannelConfig::where('channel', 'whatsapp')->first(),
            'tgSettings' => $telegram->getConfig(),
            'tgChannel' => ChannelConfig::where('channel', 'telegram')->first(),
            'defaultChannel' => AppSetting::getValue('default_channel', 'whatsapp'),
            'notifications' => AppSetting::getValue('notification_settings', ChannelNotificationService::defaults()),
            'securitySettings' => AppSetting::getValue('security_settings', [
                'daily_token_limit' => config('zefocrew.ai.daily_token_limit', 2000000),
                'require_manual_approval' => true,
                'scrub_secrets' => true,
            ]),
            'backups' => $tab === 'backup' ? $backups->listBackups() : [],
            'maxBackups' => $tab === 'backup' ? $backups->getMaxBackups() : 7,
            'auditLogs' => $tab === 'audit' ? AuditLog::with('user')->latest('id')->paginate($perPage)->withQueryString() : null,
            'perPage' => $perPage,
            'googleConfig' => $tab === 'google' ? $google->getOAuthConfig() : [],
            'googleSimple' => $tab === 'google' ? $google->getSimpleConfig() : [],
            'googleConfigured' => $tab === 'google' ? $google->isConfigured() : false,
            'googleConn' => $tab === 'google' ? $google->getConnection() : null,
            'googleScopes' => GoogleWorkspaceService::AVAILABLE_SCOPES,
            'timezones' => AppSetting::TIMEZONES,
            'currentTimezone' => AppSetting::getSystemTimezone(),
            'googleRedirectUri' => route('google.oauth.callback'),
        ]);
    }

    public function saveAccount(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $data = ['name' => $validated['name'], 'email' => $validated['email']];
        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }
        $user->update($data);

        return redirect()->route('console.settings', ['tab' => 'account'])
            ->with('status', 'Pengaturan akun berhasil diperbarui.');
    }

    public function saveSecurity(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'daily_token_limit' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'timezone' => ['nullable', Rule::in(array_keys(AppSetting::TIMEZONES))],
            'require_manual_approval' => ['nullable', 'boolean'],
            'scrub_secrets' => ['nullable', 'boolean'],
        ]);

        AppSetting::setValue('security_settings', [
            'daily_token_limit' => (int) $validated['daily_token_limit'],
            'require_manual_approval' => $request->boolean('require_manual_approval'),
            'scrub_secrets' => $request->boolean('scrub_secrets'),
        ]);

        if (! empty($validated['timezone'])) {
            AppSetting::setValue('app_timezone', $validated['timezone']);
        }

        return redirect()->route('console.settings', ['tab' => 'security'])
            ->with('status', 'Pengaturan keamanan, zona waktu, & batas token disimpan.');
    }

    public function probeProvider(Request $request, ProviderService $providerService): JsonResponse
    {
        $validated = $request->validate([
            'template' => ['required', Rule::in(array_keys(ProviderService::templates()))],
            'base_url' => ['required', 'url', 'max:255'],
            'api_key' => ['required', 'string', 'max:500'],
        ]);

        try {
            $models = $providerService->probeCredentials($validated['template'], $validated['base_url'], $validated['api_key']);

            return response()->json([
                'ok' => true,
                'models' => $models,
                'message' => 'Test berhasil! ' . count($models) . ' model tersedia dan siap disimpan.',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function storeProvider(Request $request, ProviderService $providerService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'template' => ['required', Rule::in(array_keys(ProviderService::templates()))],
            'base_url' => ['required', 'url', 'max:255'],
            'api_key' => ['required', 'string', 'max:500'],
        ]);

        $models = $providerService->probeCredentials($validated['template'], $validated['base_url'], $validated['api_key']);
        $safeUrl = $providerService->validateSafeBaseUrl($validated['base_url']);

        $provider = AiProvider::create([
            'name' => $validated['name'],
            'template' => $validated['template'],
            'base_url' => $safeUrl,
            'api_key' => $validated['api_key'],
            'available_models' => $models,
            'default_model' => $models[0] ?? null,
            'is_active' => true,
            'last_tested_at' => now(),
            'last_test_status' => 'ok',
            'last_test_message' => count($models) . ' model berhasil dimuat.',
        ]);

        $providerService->syncModelsToCatalog($provider, $models);
        AuditLogService::record('provider_created', ['provider_id' => $provider->id, 'name' => $provider->name]);

        return redirect()->route('console.settings', ['tab' => 'providers'])
            ->with('status', "Provider '{$provider->name}' dan " . count($models) . ' model berhasil disimpan.');
    }

    public function updateProvider(Request $request, AiProvider $provider, ProviderService $providerService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'template' => ['required', Rule::in(array_keys(ProviderService::templates()))],
            'base_url' => ['required', 'url', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $safeUrl = $providerService->validateSafeBaseUrl($validated['base_url']);

        $data = [
            'name' => $validated['name'],
            'template' => $validated['template'],
            'base_url' => $safeUrl,
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['api_key'])) {
            $data['api_key'] = $validated['api_key'];
        }

        $provider->update($data);
        AuditLogService::record('provider_updated', ['provider_id' => $provider->id, 'name' => $provider->name, 'is_active' => $provider->is_active]);

        return redirect()->route('console.settings', ['tab' => 'providers'])
            ->with('status', "Provider '{$provider->name}' berhasil diperbarui.");
    }

    public function loadModels(AiProvider $provider, ProviderService $providerService): RedirectResponse
    {
        try {
            $models = $providerService->loadModels($provider);

            return redirect()->route('console.settings', ['tab' => 'providers'])
                ->with('status', "[{$provider->name}] Berhasil memuat " . count($models) . ' model ke katalog Models.');
        } catch (\Throwable $e) {
            return redirect()->route('console.settings', ['tab' => 'providers'])
                ->withErrors(['provider' => "[{$provider->name}] Gagal memuat model: {$e->getMessage()}"]);
        }
    }

    public function destroyProvider(AiProvider $provider): RedirectResponse
    {
        $name = $provider->name;
        $provider->delete();

        return redirect()->route('console.settings', ['tab' => 'providers'])
            ->with('status', "Provider '{$name}' dihapus.");
    }

    public function saveWhatsapp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['nullable', 'boolean'],
            'gowa_base_url' => ['required', 'url', 'max:255'],
            'gowa_basic_auth' => ['nullable', 'string', 'max:160'],
            'webhook_secret' => ['nullable', 'string', 'max:255'],
            'owner_number' => ['required', 'string', 'max:32'],
            'allowed_group_ids' => ['nullable', 'string', 'max:1000'],
        ]);

        $existing = ChannelConfig::where('channel', 'whatsapp')->first();
        $oldCfg = $existing?->config ?? [];

        ChannelConfig::updateOrCreate(
            ['channel' => 'whatsapp'],
            [
                'is_active' => $request->boolean('is_active'),
                'config' => [
                    'gowa_base_url' => rtrim($validated['gowa_base_url'], '/'),
                    'gowa_basic_auth' => ($validated['gowa_basic_auth'] ?? '') ?: ($oldCfg['gowa_basic_auth'] ?? config('zefocrew.whatsapp.gowa_basic_auth')),
                    'webhook_secret' => ($validated['webhook_secret'] ?? '') ?: ($oldCfg['webhook_secret'] ?? config('zefocrew.whatsapp.webhook_secret')),
                    'owner_number' => $validated['owner_number'],
                    'allowed_group_ids' => $validated['allowed_group_ids'] ?? '',
                ],
            ]
        );

        return redirect()->route('console.settings', ['tab' => 'channels'])
            ->with('status', 'Konfigurasi ZefoCore WhatsApp & Whitelist Grup disimpan.');
    }

    public function testWhatsapp(GowaService $gowa): RedirectResponse
    {
        $res = $gowa->testConnection();
        ChannelConfig::where('channel', 'whatsapp')->update([
            'last_status' => $res['ok'] ? 'ok' : 'error',
            'last_checked_at' => now(),
        ]);

        return redirect()->route('console.settings', ['tab' => 'channels'])
            ->with($res['ok'] ? 'status' : 'error', $res['message']);
    }

    public function whatsappQr(GowaService $gowa): JsonResponse
    {
        return response()->json($gowa->loginQr());
    }

    public function whatsappStatus(GowaService $gowa): JsonResponse
    {
        return response()->json($gowa->getDeviceStatus());
    }

    public function whatsappLogout(GowaService $gowa): RedirectResponse
    {
        $res = $gowa->logoutDevice();

        return redirect()->route('console.settings', ['tab' => 'channels'])
            ->with($res['ok'] ? 'status' : 'error', $res['message']);
    }

    public function saveTelegram(Request $request, TelegramService $telegram): RedirectResponse
    {
        $validated = $request->validate([
            'is_active' => ['nullable', 'boolean'],
            'bot_token' => ['nullable', 'string', 'max:255'],
            'allowed_chat_ids' => ['required', 'string', 'max:255'],
        ]);

        $existing = ChannelConfig::where('channel', 'telegram')->first();
        $oldCfg = $existing?->config ?? [];
        $token = $validated['bot_token'] ?: ($oldCfg['bot_token'] ?? '');
        $secret = $oldCfg['webhook_secret'] ?? bin2hex(random_bytes(16));

        ChannelConfig::updateOrCreate(
            ['channel' => 'telegram'],
            [
                'is_active' => $request->boolean('is_active'),
                'config' => [
                    'bot_token' => $token,
                    'allowed_chat_ids' => $validated['allowed_chat_ids'],
                    'webhook_secret' => $secret,
                ],
            ]
        );

        $msg = 'Konfigurasi Channel Telegram disimpan.';
        if ($token !== '' && $request->boolean('is_active')) {
            $whRes = $telegram->setWebhook($token, url('/api/webhook/telegram'), $secret);
            $msg .= ' ' . $whRes['message'];
        }

        return redirect()->route('console.settings', ['tab' => 'channels'])
            ->with('status', $msg);
    }

    public function testTelegram(TelegramService $telegram): RedirectResponse
    {
        $cfg = $telegram->getConfig();
        $token = (string) ($cfg['bot_token'] ?? '');
        if ($token === '') {
            return redirect()->route('console.settings', ['tab' => 'channels'])
                ->withErrors(['channel' => 'Bot Token Telegram belum diisi.']);
        }

        $res = $telegram->testConnection($token);
        ChannelConfig::where('channel', 'telegram')->update([
            'last_status' => $res['ok'] ? 'ok' : 'error',
            'last_checked_at' => now(),
        ]);

        return redirect()->route('console.settings', ['tab' => 'channels'])
            ->with($res['ok'] ? 'status' : 'error', $res['message']);
    }

    public function saveDefaultChannel(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'default_channel' => ['required', 'in:whatsapp,telegram'],
        ]);

        AppSetting::setValue('default_channel', $validated['default_channel']);

        return redirect()->route('console.settings', ['tab' => 'channels'])
            ->with('status', 'Channel default notifikasi & approval diatur ke ' . strtoupper($validated['default_channel']) . '.');
    }

    public function saveNotifications(Request $request): RedirectResponse
    {
        $keys = array_keys(ChannelNotificationService::defaults());
        $payload = [];
        foreach ($keys as $key) {
            $channel = (string) $request->input("notif_{$key}_channel", 'default');
            $payload[$key] = [
                'enabled' => $request->boolean("notif_{$key}_enabled"),
                'channel' => in_array($channel, ['default', 'whatsapp', 'telegram'], true) ? $channel : 'default',
                'target' => trim((string) $request->input("notif_{$key}_target", '')),
            ];
        }

        AppSetting::setValue('notification_settings', $payload);

        return redirect()->route('console.settings', ['tab' => 'notifications'])
            ->with('status', 'Pengaturan notifikasi, channel tujuan, dan silent mode disimpan.');
    }

    public function whatsappGroups(Request $request, GowaService $gowa): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isAdmin() || ! empty($user->permissions['assistants'] ?? []), 403);

        $res = $gowa->listGroups();

        return response()->json($res, ($res['ok'] ?? false) ? 200 : 502);
    }

    public function saveBackupSettings(Request $request, BackupService $backups): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'max_backups' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $backups->setMaxBackups((int) $validated['max_backups']);
        AuditLogService::record('backup_settings_updated', ['max_backups' => (int) $validated['max_backups']]);

        return redirect()->route('console.settings', ['tab' => 'backup'])
            ->with('status', "Retensi backup diatur maksimal {$validated['max_backups']} file.");
    }

    public function createBackup(Request $request, BackupService $backups): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        try {
            $created = $backups->createBackup();
            AuditLogService::record('backup_created', ['filename' => $created['filename'], 'size_bytes' => $created['size_bytes']]);

            return redirect()->route('console.settings', ['tab' => 'backup'])
                ->with('status', "Backup terenkripsi '{$created['filename']}' berhasil dibuat.");
        } catch (\Throwable $e) {
            return redirect()->route('console.settings', ['tab' => 'backup'])
                ->withErrors(['backup' => 'Gagal membuat backup: ' . $e->getMessage()]);
        }
    }

    public function uploadBackup(Request $request, BackupService $backups): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $request->validate([
            'backup_file' => ['required', 'file', 'max:102400'],
        ]);

        try {
            $saved = $backups->storeUploadedBackup($request->file('backup_file'));
            AuditLogService::record('backup_uploaded', ['filename' => $saved['filename'], 'size_bytes' => $saved['size_bytes']]);

            return redirect()->route('console.settings', ['tab' => 'backup'])
                ->with('status', "File backup '{$saved['filename']}' terverifikasi & diunggah.");
        } catch (\Throwable $e) {
            return redirect()->route('console.settings', ['tab' => 'backup'])
                ->withErrors(['backup' => 'Upload ditolak: ' . $e->getMessage()]);
        }
    }

    public function downloadBackup(Request $request, string $filename, BackupService $backups): BinaryFileResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $path = $backups->getBackupPath($filename);
        AuditLogService::record('backup_downloaded', ['filename' => $filename]);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/octet-stream',
        ]);
    }

    public function restoreBackup(Request $request, string $filename, BackupService $backups): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        try {
            $backups->restoreBackup($filename);
            AuditLogService::record('backup_restored', ['filename' => $filename]);

            return redirect()->route('console.settings', ['tab' => 'backup'])
                ->with('status', "Database berhasil di-restore dari '{$filename}'.");
        } catch (\Throwable $e) {
            AuditLogService::record('backup_restore_failed', ['filename' => $filename, 'error' => $e->getMessage()]);

            return redirect()->route('console.settings', ['tab' => 'backup'])
                ->withErrors(['backup' => 'Restore gagal: ' . $e->getMessage()]);
        }
    }

    public function deleteBackup(Request $request, string $filename, BackupService $backups): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        try {
            $backups->deleteBackup($filename);
            AuditLogService::record('backup_deleted', ['filename' => $filename]);

            return redirect()->route('console.settings', ['tab' => 'backup'])
                ->with('status', "Backup '{$filename}' dihapus.");
        } catch (\Throwable $e) {
            return redirect()->route('console.settings', ['tab' => 'backup'])
                ->withErrors(['backup' => $e->getMessage()]);
        }
    }
}
