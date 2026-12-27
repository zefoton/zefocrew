<?php

namespace App\Http\Controllers\Console;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\GowaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WaWebController extends Controller
{
    public function index(Request $request, GowaService $gowa): View
    {
        $deviceStatus = $gowa->getDeviceStatus();
        $initialChats = ($deviceStatus['state'] ?? '') === 'logged_in'
            ? ($gowa->listChats(50)['chats'] ?? [])
            : [];

        return view('console.wa-web', [
            'deviceStatus' => $deviceStatus,
            'initialChats' => $initialChats,
            'canSend' => $request->user()->canEditFeature('wa_web'),
        ]);
    }

    public function chats(Request $request, GowaService $gowa): JsonResponse
    {
        $limit = (int) $request->query('limit', 50);
        $search = (string) $request->query('q', '');

        $res = $gowa->listChats($limit, $search);

        return response()->json($res, ($res['ok'] ?? false) ? 200 : 502);
    }

    public function messages(Request $request, GowaService $gowa): JsonResponse
    {
        $jid = trim((string) $request->query('jid', ''));
        if (! $this->isValidJid($jid)) {
            return response()->json(['ok' => false, 'messages' => [], 'message' => 'JID chat tidak valid.'], 422);
        }

        $limit = (int) $request->query('limit', 50);
        $res = $gowa->getChatMessages($jid, $limit);

        return response()->json($res, ($res['ok'] ?? false) ? 200 : 502);
    }

    public function contacts(GowaService $gowa): JsonResponse
    {
        $res = $gowa->listContacts();

        return response()->json($res, ($res['ok'] ?? false) ? 200 : 502);
    }

    public function avatar(Request $request, GowaService $gowa)
    {
        $jid = trim((string) $request->query('jid', ''));
        if (! $this->isValidJid($jid)) {
            abort(404);
        }

        $img = $gowa->getAvatarImage($jid);
        if (! $img || empty($img['body'])) {
            abort(404);
        }

        return response(base64_decode($img['body']), 200, [
            'Content-Type' => $img['mime'] ?? 'image/jpeg',
            'Cache-Control' => 'private, max-age=900',
        ]);
    }

    public function info(Request $request, GowaService $gowa): JsonResponse
    {
        $jid = trim((string) $request->query('jid', ''));
        if (! $this->isValidJid($jid)) {
            return response()->json(['ok' => false], 422);
        }

        return response()->json($gowa->getUserInfo($jid));
    }

    public function send(Request $request, GowaService $gowa): JsonResponse
    {
        abort_unless($request->user()->canEditFeature('wa_web'), 403);

        $validated = $request->validate([
            'jid' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $target = trim($validated['jid']);
        if (! str_contains($target, '@')) {
            $normalized = $gowa->normalizeNumber($target);
            if ($normalized === '') {
                return response()->json(['ok' => false, 'message' => 'Nomor tujuan tidak valid.'], 422);
            }
            $target = $normalized . '@s.whatsapp.net';
        } elseif (! $this->isValidJid($target)) {
            return response()->json(['ok' => false, 'message' => 'JID tujuan tidak valid.'], 422);
        }

        $ok = $gowa->sendMessage($target, $validated['message'], [
            'sent_via' => 'wa_web',
            'sent_by_user_id' => $request->user()->id,
        ]);

        AuditLogService::record('wa_web_message_sent', [
            'target_jid' => $target,
            'delivered' => $ok,
        ]);

        if (! $ok) {
            return response()->json(['ok' => false, 'message' => 'Gagal mengirim pesan via ZefoCore WhatsApp.'], 502);
        }

        return response()->json([
            'ok' => true,
            'target_jid' => $target,
            'message' => 'Pesan terkirim.',
        ]);
    }

    private function isValidJid(string $jid): bool
    {
        return (bool) preg_match('/^[0-9A-Za-z._-]+@(s\.whatsapp\.net|g\.us|lid)$/', $jid);
    }
}
