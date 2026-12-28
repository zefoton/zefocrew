<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Message;
use App\Services\AssistantRouterService;
use App\Services\GowaService;
use App\Services\WhatsAppCommandService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        GowaService $gowa,
        WhatsAppCommandService $commands,
        AssistantRouterService $assistants
    ): JsonResponse {
        if (! $this->verifySignature($request, $gowa)) {
            Log::warning('WhatsApp webhook signature verification failed.', ['ip' => $request->ip()]);

            return response()->json(['error' => 'Invalid signature'], 401);
        }

        $payload = $request->all();
        $event = (string) ($payload['event'] ?? 'message');
        if ($event !== 'message' && ! str_starts_with($event, 'message')) {
            return response()->json(['status' => 'ignored', 'reason' => "event_{$event}"], 200);
        }

        // Support both flat webhook payloads and GOWA v8+ nested payload.* structure
        $msgData = is_array($payload['payload'] ?? null) ? $payload['payload'] : $payload;

        $waMessageId = (string) ($msgData['message_id'] ?? $msgData['id'] ?? data_get($msgData, 'message.id', ''));
        $rawChatId = (string) ($msgData['chat_id'] ?? $msgData['from'] ?? $msgData['sender'] ?? data_get($msgData, 'message.from', ''));
        $rawSender = (string) ($msgData['from'] ?? $msgData['sender'] ?? data_get($msgData, 'message.from', ''));
        $body = (string) ($msgData['text'] ?? $msgData['body'] ?? $msgData['caption'] ?? data_get($msgData, 'message.text', ''));
        $senderName = (string) ($msgData['from_name'] ?? $msgData['pushname'] ?? '');

        // Process Voice Note, PDF, or Image attachments if present
        $mediaType = strtolower((string) ($msgData['media_type'] ?? data_get($msgData, 'media.type', '')));
        $mediaUrl = (string) ($msgData['url'] ?? $msgData['media_url'] ?? data_get($msgData, 'media.url', ''));
        $filename = (string) ($msgData['filename'] ?? '');
        if ($mediaUrl !== '' && in_array($mediaType, ['audio', 'ptt', 'voice', 'document', 'pdf', 'image'], true)) {
            $mediaSvc = app(\App\Services\MediaProcessorService::class);
            $bin = $mediaSvc->downloadGatewayMedia($mediaUrl);
            if ($bin !== null && $bin !== '') {
                if (in_array($mediaType, ['audio', 'ptt', 'voice'], true)) {
                    $transcript = $mediaSvc->transcribeAudio($bin, $filename ?: 'voice.ogg');
                    if ($transcript) {
                        $body = trim("[Voice Note]: {$transcript}\n{$body}");
                    }
                } elseif (str_ends_with(strtolower($filename), '.pdf') || $mediaType === 'pdf' || ($mediaType === 'document' && str_contains($bin, '%PDF'))) {
                    $pdfText = $mediaSvc->extractPdfText($bin);
                    if ($pdfText !== '') {
                        $body = trim("{$body}\n\n[Isi PDF {$filename}]:\n{$pdfText}");
                    }
                } elseif ($mediaType === 'image') {
                    $desc = $mediaSvc->describeImage($bin, 'image/jpeg', $body);
                    if ($desc) {
                        $body = trim("{$body}\n\n[Analisis Gambar]: {$desc}");
                    }
                }
            }
        }

        if (($waMessageId === '' && $rawChatId === '') || trim($body) === '') {
            return response()->json(['status' => 'ignored', 'reason' => 'empty_or_missing'], 200);
        }

        if ($waMessageId === '') {
            $waMessageId = 'in_' . hash('sha256', json_encode($msgData) ?: microtime());
        }

        $isGroup = str_ends_with($rawChatId, '@g.us');
        $rawSenderBase = explode(':', explode('@', $rawSender)[0])[0];
        $senderNumber = $gowa->normalizeNumber($rawSenderBase);
        $replyTarget = $isGroup ? $rawChatId : $senderNumber;

        $dedupKey = 'wa_dedup:' . hash('sha256', $waMessageId);
        if (! Cache::add($dedupKey, true, now()->addHours(24)) || Message::where('wa_message_id', $waMessageId)->exists()) {
            return response()->json(['status' => 'duplicate'], 200);
        }

        // 1. Check if an active Assistant is whitelisted for this group (Assistants are group-only)
        $assistant = $assistants->findMatchingAssistant('whatsapp', $replyTarget, $isGroup);
        if ($assistant) {
            $senderAllowed = $assistants->isSenderAllowed($assistant, $senderNumber);
            $triggered = $assistants->isTriggered($assistant, $isGroup, $body, $msgData);
            $rateLimited = false;

            if ($senderAllowed && $triggered && ($assistant->rate_limit_per_minute ?? 0) > 0) {
                $rlKey = "assistant_rl:{$assistant->id}:{$replyTarget}:{$senderNumber}";
                if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($rlKey, (int) $assistant->rate_limit_per_minute)) {
                    $rateLimited = true;
                } else {
                    \Illuminate\Support\Facades\RateLimiter::hit($rlKey, 60);
                }
            }

            $shouldReply = $senderAllowed && $triggered && ! $rateLimited;

            $replyStatus = $shouldReply
                ? 'replied'
                : ($rateLimited
                    ? 'ignored_rate_limited'
                    : (! $senderAllowed ? 'ignored_sender_not_whitelisted' : 'ignored_not_tagged'));

            $replyReason = match ($replyStatus) {
                'replied' => "Dijawab oleh Assistant {$assistant->name}",
                'ignored_rate_limited' => "Dibatasi rate limit ({$assistant->rate_limit_per_minute} pesan/menit)",
                'ignored_sender_not_whitelisted' => "Tidak dijawab (Nomor pengirim {$senderNumber} tidak masuk whitelist anggota)",
                default => "Tidak dijawab karena {$assistant->name} tidak di-tag di grup",
            };

            if ($shouldReply || ! $assistant->only_log_tagged) {
                Message::create([
                    'wa_message_id' => $waMessageId,
                    'channel' => 'whatsapp',
                    'direction' => 'in',
                    'sender_number' => $replyTarget,
                    'recipient_number' => "assistant:{$assistant->slug}",
                    'body' => $body,
                    'metadata' => [
                        'assistant_id' => $assistant->id,
                        'group_id' => $replyTarget,
                        'sender_member' => $senderNumber,
                        'sender_name' => $senderName,
                        'is_group' => true,
                        'triggered' => $triggered,
                        'sender_allowed' => $senderAllowed,
                        'reply_status' => $replyStatus,
                        'reply_reason' => $replyReason,
                    ],
                    'processed_at' => $shouldReply ? now() : null,
                ]);
            }

            if (! $shouldReply) {
                return response()->json([
                    'status' => 'ignored',
                    'reason' => $rateLimited ? 'rate_limited' : ($senderAllowed ? 'not_tagged' : 'sender_not_whitelisted'),
                ], 200);
            }

            $reply = $assistants->replyAsAssistant($assistant, $body, "whatsapp:{$replyTarget}", $replyTarget, $senderNumber);
            $gowa->sendMessage($replyTarget, $reply, [
                'in_reply_to' => $waMessageId,
                'assistant_id' => $assistant->id,
                'group_id' => $replyTarget,
                'reply_status' => 'sent',
            ]);

            return response()->json(['status' => 'processed', 'assistant' => $assistant->name, 'reply' => $reply], 200);
        }

        // 2. Fallback to CEO Command Center (Owner DM or whitelisted CEO group)
        $settings = $gowa->getSettings();
        $ownerNumber = $gowa->normalizeNumber($settings['owner_number']);
        $allowedGroups = array_filter(array_map('trim', explode(',', $settings['allowed_group_ids'] ?? '')));

        $isAuthorized = $isGroup
            ? in_array($rawChatId, $allowedGroups, true)
            : ($ownerNumber !== '' && hash_equals($ownerNumber, $senderNumber));

        Message::create([
            'wa_message_id' => $waMessageId,
            'channel' => 'whatsapp',
            'direction' => 'in',
            'sender_number' => $isGroup ? $rawChatId : $senderNumber,
            'recipient_number' => 'zefocrew',
            'body' => $body,
            'metadata' => [
                'is_owner' => ! $isGroup && $isAuthorized,
                'is_group' => $isGroup,
                'group_id' => $isGroup ? $rawChatId : null,
                'sender_member' => $senderNumber,
                'sender_name' => $senderName,
                'ignored' => ! $isAuthorized,
                'reply_status' => $isAuthorized ? 'replied' : 'ignored_not_whitelisted',
                'reply_reason' => $isAuthorized
                    ? 'Diproses oleh CEO Command Center'
                    : ($isGroup ? 'Tidak dijawab (Group ID belum masuk whitelist)' : 'Tidak dijawab (Nomor tidak masuk whitelist)'),
            ],
            'processed_at' => $isAuthorized ? now() : null,
        ]);

        if (! $isAuthorized) {
            return response()->json(['status' => 'ignored', 'reason' => 'unauthorized_sender'], 200);
        }

        $reply = $commands->handleOwnerMessage($body);
        $gowa->sendMessage($replyTarget, $reply, ['in_reply_to' => $waMessageId, 'reply_status' => 'sent']);

        return response()->json(['status' => 'processed', 'reply' => $reply], 200);
    }

    private function verifySignature(Request $request, GowaService $gowa): bool
    {
        $secret = $gowa->getSettings()['webhook_secret'];
        if ($secret === '') {
            return false;
        }

        $sigHeader = (string) ($request->header('X-Hub-Signature-256') ?? $request->header('X-Webhook-Signature') ?? '');
        if ($sigHeader !== '') {
            $provided = str_starts_with($sigHeader, 'sha256=') ? substr($sigHeader, 7) : $sigHeader;
            $expected = hash_hmac('sha256', $request->getContent(), $secret);

            return hash_equals($expected, $provided);
        }

        $directSecret = (string) $request->header('X-Webhook-Secret', '');

        return $directSecret !== '' && hash_equals($secret, $directSecret);
    }
}
