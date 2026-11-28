<?php

namespace App\Console\Commands;

use App\Models\AssistantSetting;
use App\Services\GeminiAgentService;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TelegramListenCommand extends Command
{
    protected $signature = 'telegram:listen';

    protected $description = 'Listen to Telegram bot messages via long-polling (works on localhost without webhook)';

    public function handle(GeminiAgentService $agent, TelegramService $telegram): int
    {
        $token = $telegram->getBotToken();
        if (! $token) {
            $this->error('TELEGRAM_BOT_TOKEN is not configured.');

            return self::FAILURE;
        }

        // Delete any old webhook so getUpdates polling works
        Http::timeout(10)->post("https://api.telegram.org/bot{$token}/deleteWebhook");

        $this->info('Telegram Bot listener started! Waiting for messages on your bot... (Press Ctrl+C to stop)');
        $offset = 0;

        while (true) {
            try {
                $response = Http::timeout(35)->get("https://api.telegram.org/bot{$token}/getUpdates", [
                    'offset' => $offset,
                    'timeout' => 25,
                ]);

                if (! $response->successful()) {
                    sleep(3);
                    continue;
                }

                $updates = $response->json('result') ?? [];
                foreach ($updates as $update) {
                    $offset = ($update['update_id'] ?? 0) + 1;
                    $message = $update['message'] ?? null;
                    if (! is_array($message) || empty($message['text'])) {
                        continue;
                    }

                    $chatId = (string) ($message['chat']['id'] ?? '');
                    $fromName = trim(($message['from']['first_name'] ?? '').' '.($message['from']['last_name'] ?? ''));
                    $text = trim((string) $message['text']);

                    $allowedChatId = $telegram->getChatId();

                    // Auto-bind first owner who sends /start if no Chat ID is saved yet
                    if (! $allowedChatId) {
                        AssistantSetting::setValue('telegram_chat_id', $chatId);
                        $allowedChatId = $chatId;
                        $this->info("Auto-saved Owner Telegram Chat ID: {$chatId} ({$fromName})");
                    } elseif ($chatId !== $allowedChatId) {
                        $this->warn("Ignored message from unauthorized chat ID: {$chatId}");
                        continue;
                    }

                    $this->line("[{$chatId}] {$fromName}: {$text}");

                    if ($text === '/start') {
                        $telegram->sendMessage(
                            "🤖 <b>Assalamu Alaikum {$fromName}!</b>\nApnar Personal AI Assistant (@SMcloudit_bot) connected & active!\n\nYour Chat ID: <code>{$chatId}</code>\nAmake je kono task bolun — mail check, reminder, ba YouTube video schedule!",
                            $chatId
                        );
                        continue;
                    }

                    // Show typing indicator
                    Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendChatAction", [
                        'chat_id' => $chatId,
                        'action' => 'typing',
                    ]);

                    $result = $agent->chat($text, 'telegram_'.$chatId);
                    $reply = $result['ok']
                        ? $result['reply']
                        : ('⚠️ Error: '.($result['error'] ?? 'Could not process request'));

                    $telegram->sendMessage(htmlspecialchars($reply, ENT_QUOTES, 'UTF-8'), $chatId);
                    $this->info('Replied via '.($result['model'] ?? 'Gemini').' (tools: '.count($result['tools_used'] ?? []).')');
                }
            } catch (\Throwable $e) {
                $this->warn('Polling error: '.$e->getMessage());
                sleep(3);
            }
        }
    }
}
