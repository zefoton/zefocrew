<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Models\AiModel;
use App\Models\Assistant;
use App\Models\Message;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AssistantsController extends Controller
{
    public function index(): View
    {
        return view('console.assistants', [
            'assistants' => Assistant::with('aiModel.provider')->orderBy('id')->get(),
            'models' => AiModel::with('provider')->where('is_active', true)->orderBy('display_name')->get(),
        ]);
    }

    public function show(Request $request, Assistant $assistant): View
    {
        $tab = (string) $request->query('tab', 'overview');
        if (! in_array($tab, ['overview', 'logs', 'settings'], true)) {
            $tab = 'overview';
        }

        $perPage = (int) $request->query('per_page', 15);
        if (! in_array($perPage, [15, 30, 50, 100], true)) {
            $perPage = 15;
        }

        $direction = (string) $request->query('direction', 'all');
        $search = trim((string) $request->query('q', ''));

        $logsQuery = Message::where('channel', $assistant->channel)
            ->where(function ($q) use ($assistant) {
                $q->where('metadata->assistant_id', $assistant->id)
                    ->orWhere(function ($sub) {
                        $sub->where('direction', 'in')
                            ->where('metadata->is_group', true)
                            ->where('metadata->reply_status', 'ignored_not_whitelisted');
                    });
            });

        if (in_array($direction, ['in', 'out'], true)) {
            $logsQuery->where('direction', $direction);
        }

        if ($search !== '') {
            $logsQuery->where(function ($q) use ($search) {
                $q->where('wa_message_id', 'like', "%{$search}%")
                    ->orWhere('sender_number', 'like', "%{$search}%")
                    ->orWhere('recipient_number', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%");
            });
        }

        $inCount = Message::where('metadata->assistant_id', $assistant->id)->where('direction', 'in')->count();
        $outCount = Message::where('metadata->assistant_id', $assistant->id)->where('direction', 'out')->count();

        return view('console.assistants-show', [
            'assistant' => $assistant->load('aiModel.provider'),
            'models' => AiModel::with('provider')->where('is_active', true)->orderBy('display_name')->get(),
            'tab' => $tab,
            'logs' => $logsQuery->latest()->paginate($perPage)->withQueryString(),
            'perPage' => $perPage,
            'direction' => $direction,
            'search' => $search,
            'inCount' => $inCount,
            'outCount' => $outCount,
        ]);
    }

    public function create(): View
    {
        return view('console.assistants-create', [
            'models' => AiModel::with('provider')->where('is_active', true)->orderBy('display_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role_title' => ['required', 'string', 'max:160'],
            'personality' => ['nullable', 'string', 'max:4000'],
            'ai_model_id' => ['nullable', 'integer', 'exists:ai_models,id'],
            'channel' => ['required', 'in:whatsapp,telegram'],
            'whitelist_groups' => ['nullable', 'string', 'max:1000'],
            'whitelist_telegram' => ['nullable', 'string', 'max:1000'],
            'whitelist_senders' => ['nullable', 'string', 'max:1000'],
            'whitelist_targets' => ['nullable', 'string', 'max:2000'],
            'require_tag_in_group' => ['nullable', 'boolean'],
            'only_log_tagged' => ['nullable', 'boolean'],
            'rate_limit_per_minute' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'context_window_messages' => ['nullable', 'integer', 'min:0', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $mergedWhitelist = $this->mergeWhitelist($validated);
        if ($mergedWhitelist === '') {
            return back()->withErrors(['whitelist' => 'Minimal satu Group ID whitelist harus diisi.'])->withInput();
        }

        $slug = Str::slug($validated['name']);
        while (Assistant::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::random(3);
        }

        $rateLimit = isset($validated['rate_limit_per_minute']) && (int) $validated['rate_limit_per_minute'] > 0
            ? (int) $validated['rate_limit_per_minute']
            : null;
        $contextWindow = isset($validated['context_window_messages'])
            ? (int) $validated['context_window_messages']
            : 6;

        $assistant = Assistant::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'role_title' => $validated['role_title'],
            'personality' => $validated['personality'] ?? '',
            'ai_model_id' => $validated['ai_model_id'] ?? null,
            'channel' => $validated['channel'],
            'whitelist_targets' => $mergedWhitelist,
            'whitelist_senders' => trim((string) ($validated['whitelist_senders'] ?? '')),
            'require_tag_in_group' => $request->boolean('require_tag_in_group', true),
            'only_log_tagged' => $request->boolean('only_log_tagged', false),
            'rate_limit_per_minute' => $rateLimit,
            'context_window_messages' => $contextWindow,
            'allow_internal_tools' => false,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLogService::record('assistant_created', ['assistant_id' => $assistant->id, 'name' => $assistant->name]);

        return redirect()->route('console.assistants.show', $assistant)
            ->with('status', "Assistant '{$validated['name']}' berhasil dibuat.");
    }

    public function update(Request $request, Assistant $assistant): RedirectResponse
    {
        abort_unless($request->user()->canEditAssistant($assistant), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'role_title' => ['required', 'string', 'max:160'],
            'personality' => ['nullable', 'string', 'max:4000'],
            'ai_model_id' => ['nullable', 'integer', 'exists:ai_models,id'],
            'channel' => ['required', 'in:whatsapp,telegram'],
            'whitelist_groups' => ['nullable', 'string', 'max:1000'],
            'whitelist_telegram' => ['nullable', 'string', 'max:1000'],
            'whitelist_senders' => ['nullable', 'string', 'max:1000'],
            'whitelist_targets' => ['nullable', 'string', 'max:2000'],
            'require_tag_in_group' => ['nullable', 'boolean'],
            'only_log_tagged' => ['nullable', 'boolean'],
            'rate_limit_per_minute' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'context_window_messages' => ['nullable', 'integer', 'min:0', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $mergedWhitelist = $this->mergeWhitelist($validated);
        if ($mergedWhitelist === '') {
            return back()->withErrors(['whitelist' => 'Minimal satu Group ID whitelist harus diisi.'])->withInput();
        }

        $rateLimit = isset($validated['rate_limit_per_minute']) && (int) $validated['rate_limit_per_minute'] > 0
            ? (int) $validated['rate_limit_per_minute']
            : null;
        $contextWindow = isset($validated['context_window_messages'])
            ? (int) $validated['context_window_messages']
            : 6;

        $assistant->update([
            'name' => $validated['name'],
            'role_title' => $validated['role_title'],
            'personality' => $validated['personality'] ?? '',
            'ai_model_id' => $validated['ai_model_id'] ?? null,
            'channel' => $validated['channel'],
            'whitelist_targets' => $mergedWhitelist,
            'whitelist_senders' => trim((string) ($validated['whitelist_senders'] ?? '')),
            'require_tag_in_group' => $request->boolean('require_tag_in_group'),
            'only_log_tagged' => $request->boolean('only_log_tagged'),
            'rate_limit_per_minute' => $rateLimit,
            'context_window_messages' => $contextWindow,
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLogService::record('assistant_updated', ['assistant_id' => $assistant->id, 'name' => $assistant->name]);

        return redirect()->route('console.assistants.show', ['assistant' => $assistant, 'tab' => 'settings'])
            ->with('status', "Assistant '{$assistant->name}' diperbarui.");
    }

    public function destroy(Request $request, Assistant $assistant): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $name = $assistant->name;
        $id = $assistant->id;
        $assistant->delete();
        AuditLogService::record('assistant_deleted', ['assistant_id' => $id, 'name' => $name]);

        return redirect()->route('console.assistants')
            ->with('status', "Assistant '{$name}' dihapus.");
    }

    private function mergeWhitelist(array $validated): string
    {
        if (($validated['channel'] ?? 'whatsapp') === 'telegram') {
            $raw = (string) ($validated['whitelist_telegram'] ?? $validated['whitelist_targets'] ?? '');
            $items = array_filter(array_map('trim', explode(',', $raw)));

            return implode(', ', array_unique($items));
        }

        $groups = array_filter(array_map('trim', explode(',', (string) ($validated['whitelist_groups'] ?? $validated['whitelist_targets'] ?? ''))));

        return implode(', ', array_unique($groups));
    }
}
