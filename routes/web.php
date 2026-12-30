<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Console\AgentsController;
use App\Http\Controllers\Console\AssistantsController;
use App\Http\Controllers\Console\GoogleOAuthController;
use App\Http\Controllers\Console\JobsController;
use App\Http\Controllers\Console\KnowledgeController;
use App\Http\Controllers\Console\LeadsController;
use App\Http\Controllers\Console\McpController;
use App\Http\Controllers\Console\MemoriesController;
use App\Http\Controllers\Console\ModelsController;
use App\Http\Controllers\Console\NotesController;
use App\Http\Controllers\Console\PlaygroundController;
use App\Http\Controllers\Console\ProfileController;
use App\Http\Controllers\Console\SettingsController;
use App\Http\Controllers\Console\UsageController;
use App\Http\Controllers\Console\UsersController;
use App\Http\Controllers\Console\WaWebController;
use App\Http\Controllers\Console\WhatsAppLogsController;
use App\Http\Controllers\ConsoleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

// Root auto-issues a per-session/per-device entrance token and redirects directly to /login/{entranceToken}
Route::get('/', function (Request $request) {
    $token = (string) $request->session()->get('zf_session_token', '');
    $expiresAt = (int) $request->session()->get('zf_session_expires_at', 0);

    if (Auth::check() && $token !== '' && now()->timestamp < $expiresAt) {
        return redirect()->route('console.index', ['sessionToken' => $token]);
    }

    $entranceToken = (string) $request->session()->get('zf_entrance_token', '');
    if ($entranceToken === '') {
        $entranceToken = 'zf-ent-' . Str::random(20);
        $request->session()->put('zf_entrance_token', $entranceToken);
    }

    return redirect()->route('login', ['entranceToken' => $entranceToken]);
})->name('home');

// Secret Login Entrance (invalid or missing entranceToken -> 404)
Route::get('/login/{entranceToken}', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login/{entranceToken}', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
Route::get('/login/{entranceToken}/two-factor', [AuthController::class, 'showTwoFactor'])->name('login.two-factor');
Route::post('/login/{entranceToken}/two-factor', [AuthController::class, 'verifyTwoFactor'])->middleware('throttle:10,1')->name('login.two-factor.verify');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Session-token-protected Console (invalid or expired sessionToken -> 404)
Route::middleware(['auth', 'session.token'])
    ->prefix('s/{sessionToken}/console')
    ->name('console.')
    ->group(function () {
        Route::get('/', [ConsoleController::class, 'index'])->name('index');
        Route::post('/session/extend', [AuthController::class, 'extendSession'])->name('session.extend');
        Route::get('/inbox', [ConsoleController::class, 'inbox'])->name('inbox');
        Route::get('/org', [ConsoleController::class, 'org'])->name('org');
        Route::post('/org/reorder', [AgentsController::class, 'reorder'])->name('org.reorder');
        Route::get('/tasks', [ConsoleController::class, 'tasks'])->name('tasks');
        Route::post('/command', [ConsoleController::class, 'sendCommand'])->name('command');
        Route::post('/approvals/{approval}/decide', [ConsoleController::class, 'decideApproval'])->name('approvals.decide');

        // Assistants (viewable by all, create/delete admin only, update controlled by per-assistant RBAC)
        Route::get('/assistants', [AssistantsController::class, 'index'])->name('assistants');
        Route::middleware('role:admin')->group(function () {
            Route::get('/assistants/create', [AssistantsController::class, 'create'])->name('assistants.create');
            Route::post('/assistants', [AssistantsController::class, 'store'])->name('assistants.store');
            Route::delete('/assistants/{assistant}', [AssistantsController::class, 'destroy'])->name('assistants.destroy');
        });
        Route::patch('/assistants/{assistant}', [AssistantsController::class, 'update'])->name('assistants.update');
        Route::get('/assistants/{assistant}', [AssistantsController::class, 'show'])->name('assistants.show');
        Route::get('/channels/whatsapp/groups', [SettingsController::class, 'whatsappGroups'])->name('channels.whatsapp.groups');

        // Notes / Catatan (Google Keep-style, viewable by all, editable with permission)
        Route::get('/notes', [NotesController::class, 'index'])->name('notes');
        Route::post('/notes', [NotesController::class, 'store'])->name('notes.store');
        Route::post('/notes/permissions', [NotesController::class, 'updateGlobalPermissions'])->name('notes.permissions');
        Route::patch('/notes/{note}', [NotesController::class, 'update'])->name('notes.update');
        Route::patch('/notes/{note}/permissions', [NotesController::class, 'updateCardPermissions'])->name('notes.card-permissions');
        Route::post('/notes/{note}/pin', [NotesController::class, 'togglePin'])->name('notes.pin');
        Route::post('/notes/{note}/archive', [NotesController::class, 'toggleArchive'])->name('notes.archive');
        Route::post('/notes/{note}/check/{index}', [NotesController::class, 'toggleCheck'])->name('notes.check');
        Route::delete('/notes/{note}', [NotesController::class, 'destroy'])->name('notes.destroy');

        // Memories & Leads CRUD (viewable by all, editable with permission)
        Route::get('/memories', [MemoriesController::class, 'index'])->name('memories');
        Route::post('/memories', [MemoriesController::class, 'store'])->name('memories.store');
        Route::patch('/memories/{memory}', [MemoriesController::class, 'update'])->name('memories.update');
        Route::delete('/memories/{memory}', [MemoriesController::class, 'destroy'])->name('memories.destroy');

        Route::get('/leads', [LeadsController::class, 'index'])->name('leads');
        Route::post('/leads', [LeadsController::class, 'store'])->name('leads.store');
        Route::patch('/leads/{lead}', [LeadsController::class, 'update'])->name('leads.update');
        Route::delete('/leads/{lead}', [LeadsController::class, 'destroy'])->name('leads.destroy');

        // Knowledge Base (RAG) & MCP Servers
        Route::get('/knowledge', [KnowledgeController::class, 'index'])->name('knowledge');
        Route::post('/knowledge', [KnowledgeController::class, 'store'])->name('knowledge.store');
        Route::post('/knowledge/{document}/toggle', [KnowledgeController::class, 'toggle'])->name('knowledge.toggle');
        Route::delete('/knowledge/{document}', [KnowledgeController::class, 'destroy'])->name('knowledge.destroy');

        Route::get('/mcp', [McpController::class, 'index'])->name('mcp');
        Route::post('/mcp', [McpController::class, 'store'])->name('mcp.store');
        Route::patch('/mcp/{mcpServer}', [McpController::class, 'update'])->name('mcp.update');
        Route::post('/mcp/{mcpServer}/discover', [McpController::class, 'discover'])->name('mcp.discover');
        Route::post('/mcp/{mcpServer}/call', [McpController::class, 'callTool'])->name('mcp.call');
        Route::delete('/mcp/{mcpServer}', [McpController::class, 'destroy'])->name('mcp.destroy');

        // Agents & Models Catalog
        Route::get('/agents', [AgentsController::class, 'index'])->name('agents');
        Route::get('/agents/{agent}', [AgentsController::class, 'show'])->name('agents.show');
        Route::post('/agents/{agent}/chat', [AgentsController::class, 'chat'])->middleware('throttle:30,1')->name('agents.chat');
        Route::post('/agents', [AgentsController::class, 'store'])->name('agents.store');
        Route::patch('/agents/{agent}', [AgentsController::class, 'update'])->name('agents.update');
        Route::delete('/agents/{agent}', [AgentsController::class, 'destroy'])->name('agents.destroy');

        Route::get('/models', [ModelsController::class, 'index'])->name('models');
        Route::post('/models', [ModelsController::class, 'store'])->name('models.store');
        Route::post('/models/batch', [ModelsController::class, 'batch'])->name('models.batch');
        Route::patch('/models/{model}', [ModelsController::class, 'update'])->name('models.update');
        Route::delete('/models/{model}', [ModelsController::class, 'destroy'])->name('models.destroy');

        // Ephemeral Playground
        Route::get('/playground', [PlaygroundController::class, 'index'])->name('playground');
        Route::post('/playground/chat', [PlaygroundController::class, 'chat'])->middleware('throttle:30,1')->name('playground.chat');

        // Usage, WA Web & WhatsApp Logs
        Route::get('/usage', [UsageController::class, 'index'])->name('usage');
        Route::post('/usage/limit', [UsageController::class, 'updateLimit'])->name('usage.limit');
        Route::get('/whatsapp-logs', [WhatsAppLogsController::class, 'index'])->name('whatsapp.logs');

        Route::get('/wa-web', [WaWebController::class, 'index'])->name('wa.web');
        Route::get('/wa-web/chats', [WaWebController::class, 'chats'])->name('wa.web.chats');
        Route::get('/wa-web/contacts', [WaWebController::class, 'contacts'])->name('wa.web.contacts');
        Route::get('/wa-web/avatar', [WaWebController::class, 'avatar'])->name('wa.web.avatar');
        Route::get('/wa-web/info', [WaWebController::class, 'info'])->name('wa.web.info');
        Route::get('/wa-web/messages', [WaWebController::class, 'messages'])->name('wa.web.messages');
        Route::post('/wa-web/send', [WaWebController::class, 'send'])->middleware('throttle:60,1')->name('wa.web.send');

        // Jobs & Routines
        Route::get('/jobs', [JobsController::class, 'index'])->name('jobs');
        Route::get('/jobs/history', [JobsController::class, 'history'])->name('jobs.history');
        Route::post('/jobs/schedules', [JobsController::class, 'storeSchedule'])->name('jobs.schedules.store');
        Route::post('/jobs/schedules/{schedule}/toggle', [JobsController::class, 'toggleSchedule'])->name('jobs.schedules.toggle');
        Route::post('/jobs/schedules/{schedule}/run', [JobsController::class, 'runNow'])->name('jobs.schedules.run');
        Route::delete('/jobs/schedules/{schedule}', [JobsController::class, 'destroySchedule'])->name('jobs.schedules.destroy');

        // Users & Roles (admin only)
        Route::middleware('role:admin')->group(function () {
            Route::get('/users', [UsersController::class, 'index'])->name('users');
            Route::post('/users', [UsersController::class, 'store'])->name('users.store');
            Route::patch('/users/{user}', [UsersController::class, 'update'])->name('users.update');
            Route::patch('/users/{user}/permissions', [UsersController::class, 'updatePermissions'])->name('users.permissions');
            Route::post('/users/{user}/reset-two-factor', [UsersController::class, 'resetTwoFactor'])->name('users.reset-two-factor');
            Route::delete('/users/{user}', [UsersController::class, 'destroy'])->name('users.destroy');
        });

        // Profile (all authenticated users)
        Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
        Route::post('/profile/two-factor/setup', [ProfileController::class, 'setupTwoFactor'])->name('profile.two-factor.setup');
        Route::post('/profile/two-factor/confirm', [ProfileController::class, 'confirmTwoFactor'])->name('profile.two-factor.confirm');
        Route::post('/profile/two-factor/recovery-codes', [ProfileController::class, 'regenerateRecoveryCodes'])->name('profile.two-factor.recovery');
        Route::delete('/profile/two-factor', [ProfileController::class, 'disableTwoFactor'])->name('profile.two-factor.disable');

        // Settings (system tabs & mutations admin only)
        Route::middleware('role:admin')->group(function () {
            Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
            Route::post('/settings/security', [SettingsController::class, 'saveSecurity'])->name('settings.security');
            Route::post('/settings/providers/probe', [SettingsController::class, 'probeProvider'])->name('settings.providers.probe');
            Route::post('/settings/providers', [SettingsController::class, 'storeProvider'])->name('settings.providers.store');
            Route::patch('/settings/providers/{provider}', [SettingsController::class, 'updateProvider'])->name('settings.providers.update');
            Route::post('/settings/providers/{provider}/load-models', [SettingsController::class, 'loadModels'])->name('settings.providers.load');
            Route::delete('/settings/providers/{provider}', [SettingsController::class, 'destroyProvider'])->name('settings.providers.destroy');
            Route::post('/settings/channels/default', [SettingsController::class, 'saveDefaultChannel'])->name('settings.channels.default');
            Route::post('/settings/channels/whatsapp', [SettingsController::class, 'saveWhatsapp'])->name('settings.channels.whatsapp');
            Route::post('/settings/channels/whatsapp/test', [SettingsController::class, 'testWhatsapp'])->name('settings.channels.whatsapp.test');
            Route::post('/settings/channels/whatsapp/qr', [SettingsController::class, 'whatsappQr'])->name('settings.channels.whatsapp.qr');
            Route::get('/settings/channels/whatsapp/status', [SettingsController::class, 'whatsappStatus'])->name('settings.channels.whatsapp.status');
            Route::post('/settings/channels/whatsapp/logout', [SettingsController::class, 'whatsappLogout'])->name('settings.channels.whatsapp.logout');
            Route::post('/settings/channels/telegram', [SettingsController::class, 'saveTelegram'])->name('settings.channels.telegram');
            Route::post('/settings/channels/telegram/test', [SettingsController::class, 'testTelegram'])->name('settings.channels.telegram.test');
            Route::post('/settings/notifications', [SettingsController::class, 'saveNotifications'])->name('settings.notifications');
            Route::post('/settings/backup/settings', [SettingsController::class, 'saveBackupSettings'])->name('settings.backup.settings');
            Route::post('/settings/backup/create', [SettingsController::class, 'createBackup'])->name('settings.backup.create');
            Route::post('/settings/backup/upload', [SettingsController::class, 'uploadBackup'])->name('settings.backup.upload');
            Route::get('/settings/backup/{filename}/download', [SettingsController::class, 'downloadBackup'])->name('settings.backup.download');
            Route::post('/settings/backup/{filename}/restore', [SettingsController::class, 'restoreBackup'])->name('settings.backup.restore');
            Route::delete('/settings/backup/{filename}', [SettingsController::class, 'deleteBackup'])->name('settings.backup.delete');
            Route::post('/settings/google', [GoogleOAuthController::class, 'saveConfig'])->name('settings.google.save');
            Route::post('/settings/google/simple', [GoogleOAuthController::class, 'saveSimple'])->name('settings.google.simple');
            Route::post('/settings/google/test', [GoogleOAuthController::class, 'testSimple'])->name('settings.google.test');
            Route::get('/settings/google/connect', [GoogleOAuthController::class, 'redirect'])->name('settings.google.connect');
            Route::post('/settings/google/disconnect', [GoogleOAuthController::class, 'disconnect'])->name('settings.google.disconnect');
        });
    });

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/google/oauth/callback', [GoogleOAuthController::class, 'callback'])->name('google.oauth.callback');
});
