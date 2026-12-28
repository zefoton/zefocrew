<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChannelConfig;
use App\Models\Message;
use App\Services\AssistantRouterService;
use App\Services\TelegramService;
use App\Services\WhatsAppCommandService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TelegramWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        TelegramService $telegram,
        WhatsAppCommandService $commands,
        AssistantRouterService $assistants
    ): JsonResponse {
        $channel = ChannelConfig::where('channel', 'telegram')->first();
        $cfg = $channel?->config ?? [];
        $secret = (string) ($cfg['webhook_secret'] ?? '');
        $provided = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');

        if ($secret === '' || $provided === '' || ! hash_equals($secret, $provided)) {
            return response()->json(['error' => 'Invalid Telegram secret'], 401);
        }

        $updateId = (string) $request->input('update_id', '');
        $chatId = (string) data_get($request->all(), 'message.chat.id', '');
        $chatType = (string) data_get($request->all(), 'message.chat.type', 'private');
        $text = (string) data_get($request->all(), 'message.text', '');

        if ($updateId === '' || $chatId === '' || $text === '') {
            return response()->json(['status' => 'ignored'], 200);
        }

        $msgKey = "tg_update_{$updateId}";
        if (! Cache::add("tg_dedup:{$updateId}", true, now()->addHours(24)) || Message::where('wa_message_id', $msgKey)->exists()) {
            return response()->json(['status' => 'duplicate'], 200);
        }

        $isGroup = in_array($chatType, ['group', 'supergroup'], true);
        $fromUserId = (string) data_get($request->all(), 'message.from.id', '');
        $assistant = $assistants->findMatchingAssistant('telegram', $chatId, $isGroup);
        if ($assistant) {
            $senderAllowed = $assistants->isSenderAllowed($assistant, $fromUserId);
            $triggered = $assistants->isTriggered($assistant, $isGroup, $text, $request->all());
            $rateLimited = false;

            if ($senderAllowed && $triggered && ($assistant->rate_limit_per_minute ?? 0) > 0) {
                $rlKey = "assistant_rl:tg:{$assistant->id}:{$chatId}:{$fromUserId}";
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

            Message::create([
                'wa_message_id' => $msgKey,
                'channel' => 'telegram',
                'direction' => 'in',
                'sender_number' => $chatId,
                'recipient_number' => "assistant:{$assistant->slug}",
                'body' => $text,
                'metadata' => [
                    'assistant_id' => $assistant->id,
                    'group_id' => $chatId,
                    'sender_member' => $fromUserId,
                    'is_group' => $isGroup,
                    'triggered' => $triggered,
                    'sender_allowed' => $senderAllowed,
                    'reply_status' => $replyStatus,
                ],
                'processed_at' => $shouldReply ? now() : null,
            ]);

            if (! $shouldReply) {
                return response()->json(['status' => 'ignored', 'reason' => $rateLimited ? 'rate_limited' : ($senderAllowed ? 'not_tagged' : 'sender_not_whitelisted')], 200);
            }

            $reply = $assistants->replyAsAssistant($assistant, $text, "telegram:{$chatId}", $chatId, $fromUserId);
            $telegram->sendMessage($chatId, $reply, ['in_reply_to' => $msgKey, 'assistant_id' => $assistant->id, 'group_id' => $chatId, 'reply_status' => 'sent']);

            return response()->json(['status' => 'processed', 'assistant' => $assistant->name, 'reply' => $reply], 200);
        }

        $allowed = array_filter(array_map('trim', explode(',', (string) ($cfg['allowed_chat_ids'] ?? ''))));
        $isAllowed = in_array($chatId, $allowed, true);

        Message::create([
            'wa_message_id' => $msgKey,
            'channel' => 'telegram',
            'direction' => 'in',
            'sender_number' => $chatId,
            'recipient_number' => 'zefocrew',
            'body' => $text,
            'metadata' => ['allowed' => $isAllowed, 'ignored' => ! $isAllowed],
            'processed_at' => $isAllowed ? now() : null,
        ]);

        if (! $isAllowed) {
            return response()->json(['status' => 'ignored', 'reason' => 'unauthorized_chat'], 200);
        }

        $reply = $commands->handleOwnerMessage($text);
        $telegram->sendMessage($chatId, $reply, ['in_reply_to' => $msgKey]);

        return response()->json(['status' => 'processed', 'reply' => $reply], 200);
    }
}
