<?php

namespace App\Http\Controllers;

use App\Models\AssistantSetting;
use App\Services\GeminiAgentService;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    public function handle(Request $request, GeminiAgentService $agent, TelegramService $telegram): JsonResponse
    {
        $message = $request->input('message');
        if (! is_array($message) || empty($message['text'])) {
            return response()->json(['ok' => true]);
        }

        $chatId = (string) ($message['chat']['id'] ?? '');
        $allowedChatId = $telegram->getChatId();

        // Auto-bind first owner who messages the bot if Chat ID is not set yet
        if (! $allowedChatId && $chatId !== '') {
            AssistantSetting::setValue('telegram_chat_id', $chatId);
            $allowedChatId = $chatId;
        }

        // Protect personal assistant: only respond to configured owner chat ID
        if ($allowedChatId && $chatId !== $allowedChatId) {
            return response()->json(['ok' => true]);
        }

        $text = trim((string) $message['text']);
        if ($text === '/start') {
            $telegram->sendMessage("🤖 Personal AI Assistant online! Apnar Chat ID: <code>{$chatId}</code>\nAmake je kono task din — mail check, reminder, ba YouTube upload!", $chatId);

            return response()->json(['ok' => true]);
        }

        $result = $agent->chat($text, 'telegram_'.$chatId);
        $reply = $result['ok'] ? $result['reply'] : ('Error: '.($result['error'] ?? 'Failed to process message'));

        $telegram->sendMessage(htmlspecialchars($reply, ENT_QUOTES, 'UTF-8'), $chatId);

        return response()->json(['ok' => true]);
    }
}
