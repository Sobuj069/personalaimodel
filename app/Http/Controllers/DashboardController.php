<?php

namespace App\Http\Controllers;

use App\Models\AssistantMemory;
use App\Models\AssistantNotification;
use App\Models\AssistantSetting;
use App\Models\AssistantTask;
use App\Models\BrainSource;
use App\Models\ChatMessage;
use App\Models\DevTaskItem;
use App\Models\EmailItem;
use App\Models\YoutubeUpload;
use App\Services\DevTaskService;
use App\Services\FacebookIntegrationService;
use App\Services\GeminiAgentService;
use App\Services\GoogleIntegrationService;
use App\Services\GoogleMapsService;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        GeminiAgentService $gemini,
        GoogleIntegrationService $google,
        FacebookIntegrationService $facebook,
        TelegramService $telegram,
        DevTaskService $devTasks,
        GoogleMapsService $maps,
    ): View {
        // Ensure a cron secret exists for free external ping services like cron-job.org
        $cronToken = AssistantSetting::getValue('cron_secret_token');
        if (! $cronToken) {
            $cronToken = bin2hex(random_bytes(16));
            AssistantSetting::setValue('cron_secret_token', $cronToken);
        }

        return view('dashboard', [
            'availableModels' => GeminiAgentService::AVAILABLE_MODELS,
            'availableVoices' => GeminiAgentService::AVAILABLE_VOICES,
            'currentModel' => $gemini->getModel(),
            'currentModelLabel' => $gemini->getModelDisplayName(),
            'currentVoice' => $gemini->getTtsVoice(),
            'geminiConfigured' => $gemini->isConfigured(),
            'googleConnected' => $google->isConnected(),
            'googleHasCredentials' => $google->hasCredentials(),
            'googleAuthUrl' => $google->getAuthUrl(),
            'googleRedirectUri' => $google->getRedirectUri(),
            'telegramConfigured' => $telegram->isConfigured(),
            'devtaskConfigured' => $devTasks->isConfigured(),
            'devtaskUrl' => $devTasks->getUrl(),
            'devtaskEmail' => $devTasks->getEmail() ?? '',
            'ownerName' => AssistantSetting::getValue('owner_name', auth()->user()->name ?? 'Boss'),
            'customInstructions' => AssistantSetting::getValue('custom_instructions', ''),
            'telegramChatId' => AssistantSetting::getValue('telegram_chat_id', ''),
            'googleClientId' => AssistantSetting::getValue('google_client_id', ''),
            'facebookConfigured' => $facebook->isConfigured(),
            'facebookPageId' => $facebook->getPageId() ?? '',
            'cronUrl' => url('/cron/run?token='.$cronToken),
            'telegramWebhookUrl' => url('/telegram/webhook'),
            'briefingEnabled' => AssistantSetting::getValue('briefing_enabled', '0') === '1',
            'briefingTime' => AssistantSetting::getValue('briefing_time', '09:00'),
            'ollamaUrl' => $gemini->getOllamaUrl(),
            'googleMapsConfigured' => $maps->isConfigured(),
            'antigravityRunnerEnabled' => AssistantSetting::getValue('antigravity_runner_enabled', '0') === '1',
            'autoBriefingOnLogin' => (bool) session('trigger_morning_briefing', false)
                || (AssistantSetting::getValue('briefing_last_web_shown_date') !== now()->toDateString()),
        ]);
    }

    public function state(
        GeminiAgentService $gemini,
        GoogleIntegrationService $google,
        FacebookIntegrationService $facebook,
        TelegramService $telegram,
        DevTaskService $devTasks,
    ): JsonResponse {
        try {
            $devCounts = json_decode((string) AssistantSetting::getValue('devtask_tab_counts', '{}'), true) ?: [];

            $payload = [
                'ok' => true,
                'status' => [
                    'gemini' => $gemini->isConfigured(),
                    'model' => $gemini->getModel(),
                    'model_label' => $gemini->getModelDisplayName(),
                    'google' => $google->isConnected(),
                    'facebook' => $facebook->isConfigured(),
                    'telegram' => $telegram->isConfigured(),
                    'devtask' => $devTasks->isConfigured(),
                    'briefing_enabled' => AssistantSetting::getValue('briefing_enabled', '0') === '1',
                    'briefing_time' => AssistantSetting::getValue('briefing_time', '09:00'),
                    'briefing_last_sent_date' => AssistantSetting::getValue('briefing_last_sent_date'),
                    'briefing_last_web_shown_date' => AssistantSetting::getValue('briefing_last_web_shown_date'),
                    'antigravity_runner_enabled' => AssistantSetting::getValue('antigravity_runner_enabled', '0') === '1',
                ],
                'stats' => [
                    'pending_tasks' => AssistantTask::whereIn('status', ['pending', 'scheduled'])->count(),
                    'awaiting_approval' => AssistantTask::where('status', 'awaiting_approval')->count(),
                    'completed_tasks' => AssistantTask::where('status', 'completed')->count(),
                    'unread_emails' => EmailItem::whereIn('status', ['unread', 'summarized', 'draft_ready'])->count(),
                    'youtube_queue' => YoutubeUpload::whereIn('status', ['draft', 'scheduled'])->count(),
                    'unread_notifications' => AssistantNotification::where('is_read', false)->count(),
                    'devtask_active' => DevTaskItem::whereIn('status', ['pending', 'in_progress', 'on_hold', 'under_review'])->count(),
                    'memories_count' => AssistantMemory::count(),
                    'brain_sources_count' => BrainSource::count(),
                ],
                'messages' => ChatMessage::where('session_id', 'default')->latest('id')->limit(40)->get()->reverse()->values(),
                'tasks' => AssistantTask::latest('id')->limit(40)->get(),
                'emails' => EmailItem::orderByDesc('received_at')->latest('id')->limit(30)->get(),
                'youtube_uploads' => YoutubeUpload::latest('id')->limit(25)->get(),
                'dev_tasks' => DevTaskItem::orderByDesc('external_id')->limit(50)->get(),
                'devtask_counts' => $devCounts,
                'memories' => AssistantMemory::orderByDesc('is_pinned')->latest('id')->limit(50)->get(),
                'notifications' => AssistantNotification::latest('id')->limit(30)->get(),
            ];

            return response()->json($payload, 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'error' => 'Could not load dashboard state: '.$e->getMessage(),
            ], 500, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
        }
    }
}
