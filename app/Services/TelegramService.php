<?php

namespace App\Services;

use App\Models\AssistantNotification;
use App\Models\AssistantSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    public function getBotToken(): ?string
    {
        return AssistantSetting::getValue('telegram_bot_token', config('services.telegram.bot_token'));
    }

    public function getChatId(): ?string
    {
        return AssistantSetting::getValue('telegram_chat_id', config('services.telegram.chat_id'));
    }

    public function isConfigured(): bool
    {
        return ! empty($this->getBotToken()) && ! empty($this->getChatId());
    }

    public function sendMessage(string $text, ?string $chatId = null, array $replyMarkup = []): array
    {
        $token = $this->getBotToken();
        $targetChat = $chatId ?: $this->getChatId();

        if (! $token || ! $targetChat) {
            return ['ok' => false, 'error' => 'Telegram Bot Token or Chat ID is not configured yet.'];
        }

        $payload = [
            'chat_id' => $targetChat,
            'text' => $text,
            'parse_mode' => 'HTML',
        ];

        if (! empty($replyMarkup)) {
            $payload['reply_markup'] = $replyMarkup;
        }

        try {
            $response = Http::timeout(15)->post("https://api.telegram.org/bot{$token}/sendMessage", $payload);
            $json = $response->json() ?? [];

            if (! $response->successful() || empty($json['ok'])) {
                return ['ok' => false, 'error' => $json['description'] ?? 'Telegram API error'];
            }

            return ['ok' => true, 'data' => $json['result'] ?? []];
        } catch (\Throwable $e) {
            Log::warning('Telegram send failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function notify(string $title, string $message, string $level = 'info', ?int $taskId = null): AssistantNotification
    {
        $notification = AssistantNotification::create([
            'title' => $title,
            'message' => $message,
            'level' => $level,
            'channel' => $this->isConfigured() ? 'telegram' : 'web',
            'task_id' => $taskId,
        ]);

        if ($this->isConfigured()) {
            $emoji = match ($level) {
                'success' => '✅',
                'warning' => '⚠️',
                'action_required' => '🔔',
                default => '🤖',
            };

            $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
            $safeMessage = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
            $this->sendMessage("{$emoji} <b>{$safeTitle}</b>\n\n{$safeMessage}");
        }

        return $notification;
    }

    public function setWebhook(string $webhookUrl): array
    {
        $token = $this->getBotToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Telegram Bot Token missing.'];
        }

        try {
            $response = Http::timeout(15)->post("https://api.telegram.org/bot{$token}/setWebhook", [
                'url' => $webhookUrl,
            ]);

            return $response->json() ?? ['ok' => false, 'error' => 'Invalid response'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function detectOwnerChatId(): array
    {
        $token = $this->getBotToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Telegram Bot Token missing.'];
        }

        try {
            $response = Http::timeout(15)->get("https://api.telegram.org/bot{$token}/getUpdates");
            $updates = $response->json('result') ?? [];

            foreach (array_reverse($updates) as $u) {
                $chatId = $u['message']['chat']['id'] ?? null;
                if ($chatId) {
                    AssistantSetting::setValue('telegram_chat_id', (string) $chatId);

                    return ['ok' => true, 'chat_id' => (string) $chatId];
                }
            }

            return ['ok' => false, 'error' => 'No messages found yet. Open @SMcloudit_bot on Telegram, send /start, then click again.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
