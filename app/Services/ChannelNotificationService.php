<?php

namespace App\Services;

use App\Models\AppSetting;

class ChannelNotificationService
{
    public function __construct(
        private readonly GowaService $whatsapp,
        private readonly TelegramService $telegram,
    ) {}

    public static function defaults(): array
    {
        return [
            'approval_alert' => ['enabled' => true, 'channel' => 'default', 'target' => ''],
            'morning_briefing' => ['enabled' => true, 'channel' => 'default', 'target' => ''],
            'evening_summary' => ['enabled' => true, 'channel' => 'default', 'target' => ''],
            'server_alert' => ['enabled' => true, 'channel' => 'default', 'target' => ''],
            'job_error' => ['enabled' => true, 'channel' => 'default', 'target' => ''],
        ];
    }

    public function getEventConfig(string $eventKey): array
    {
        $settings = AppSetting::getValue('notification_settings', self::defaults());
        $entry = $settings[$eventKey] ?? ['enabled' => true, 'channel' => 'default', 'target' => ''];

        if (is_bool($entry)) {
            return ['enabled' => $entry, 'channel' => 'default', 'target' => ''];
        }

        return [
            'enabled' => (bool) ($entry['enabled'] ?? true),
            'channel' => (string) ($entry['channel'] ?? 'default'),
            'target' => trim((string) ($entry['target'] ?? '')),
        ];
    }

    public function getDefaultChannel(): string
    {
        $ch = (string) AppSetting::getValue('default_channel', 'whatsapp');

        return in_array($ch, ['whatsapp', 'telegram'], true) ? $ch : 'whatsapp';
    }

    public function notify(string $eventKey, string $text, array $metadata = []): bool
    {
        $cfg = $this->getEventConfig($eventKey);
        if (! $cfg['enabled']) {
            return false;
        }

        $channel = $cfg['channel'] === 'default' ? $this->getDefaultChannel() : $cfg['channel'];
        $target = $cfg['target'];

        if ($channel === 'telegram') {
            if ($target !== '') {
                return $this->telegram->sendMessage($target, $text, $metadata);
            }

            $tgCfg = $this->telegram->getConfig();
            $chatIds = array_filter(array_map('trim', explode(',', (string) ($tgCfg['allowed_chat_ids'] ?? ''))));
            $sent = false;
            foreach ($chatIds as $chatId) {
                if ($this->telegram->sendMessage($chatId, $text, $metadata)) {
                    $sent = true;
                }
            }

            return $sent;
        }

        if ($target !== '') {
            return $this->whatsapp->sendMessage($target, $text, $metadata);
        }

        return $this->whatsapp->sendToOwner($text, $metadata);
    }
}
