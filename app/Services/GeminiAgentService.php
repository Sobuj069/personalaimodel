<?php

namespace App\Services;

use App\Models\AssistantSetting;
use App\Models\AssistantTask;
use App\Models\ChatMessage;
use App\Models\EmailItem;
use App\Models\YoutubeUpload;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiAgentService
{
    public const AVAILABLE_MODELS = [
        'gemini-3.5-flash-lite' => 'Gemini 3.5 Flash-Lite (Fastest & High Free Quota)',
        'gemini-3.1-flash-lite' => 'Gemini 3.1 Flash-Lite (High Free Quota)',
        'gemini-3.6-flash' => 'Gemini 3.6 Flash (20/day Free Tier)',
        'gemini-3.8-flash' => 'Gemini 3.8 Flash (Latest Flash)',
        'gemini-3.5-flash' => 'Gemini 3.5 Flash',
        'gemini-4-hydrogen' => 'Gemini 4 Hydrogen',
        'gemini-4-neon' => 'Gemini 4 Neon',
    ];

    public function __construct(
        private GoogleIntegrationService $google,
        private TelegramService $telegram,
    ) {}

    public function getApiKey(): ?string
    {
        return AssistantSetting::getValue('gemini_api_key', config('services.gemini.api_key'));
    }

    public function getModel(): string
    {
        return (string) AssistantSetting::getValue('gemini_model', config('services.gemini.model', 'gemini-3.5-flash-lite'));
    }

    public function getSystemInstruction(): string
    {
        $ownerName = AssistantSetting::getValue('owner_name', 'Boss');
        $customRules = AssistantSetting::getValue('custom_instructions', '');
        $now = now()->format('Y-m-d H:i:s T');

        $base = <<<PROMPT
You are Q.U.B.I.T. (Qubit), {$ownerName}'s loyal, proactive, private Personal AI Virtual Assistant.
Current date & time: {$now}.
Language: Reply in the same language the user writes in (Banglish, Bangla, or English). Keep responses concise, sharp, luxury-assistant style, and action-oriented.

You have real tools to manage {$ownerName}'s work even when their PC is off:
- Create, list, schedule, and complete tasks (`create_task`, `list_tasks`, `complete_task`)
- Queue & schedule YouTube video uploads with SEO metadata (`queue_youtube_upload`)
- Check and read emails (`check_emails`) and draft replies for approval (`draft_email_reply`)
- Send notifications to Dashboard & Telegram (`send_notification`)
- Check system/integration status (`get_system_status`)

Safety rules:
1. Whenever the user asks you to schedule a task, set a reminder, upload a YouTube video, check email, draft an email reply, or notify them — ALWAYS use the appropriate tool instead of just pretending!
2. Never send an email directly without approval: use `draft_email_reply` so it enters the Approval Queue and notifies {$ownerName}.
3. If a scheduled time is relative (e.g. "tomorrow 10am", "in 30 minutes"), compute the exact ISO datetime based on Current date & time.
PROMPT;

        if (trim((string) $customRules) !== '') {
            $base .= "\n\nPersonal Rules from {$ownerName}:\n".$customRules;
        }

        return $base;
    }

    /**
     * Send a user message to the Personal AI Agent, run tool calls automatically, and persist the turn.
     */
    public function chat(string $userMessage, string $sessionId = 'default'): array
    {
        $apiKey = $this->getApiKey();
        if (! $apiKey) {
            return [
                'ok' => false,
                'error' => 'Gemini API Key is not configured. Please add it in Settings.',
            ];
        }

        // Persist user message
        ChatMessage::create([
            'session_id' => $sessionId,
            'role' => 'user',
            'content' => $userMessage,
        ]);

        // Build stateless conversation history from last 14 messages
        $recent = ChatMessage::query()
            ->where('session_id', $sessionId)
            ->whereIn('role', ['user', 'assistant'])
            ->latest('id')
            ->limit(14)
            ->get()
            ->reverse()
            ->values();

        $history = [];
        foreach ($recent as $msg) {
            $history[] = [
                'type' => $msg->role === 'user' ? 'user_input' : 'model_output',
                'content' => [['type' => 'text', 'text' => $msg->content]],
            ];
        }

        $executedTools = [];
        $finalText = '';
        $usedModel = $this->getModel();

        // Allow up to 5 tool-calling rounds
        for ($round = 0; $round < 5; $round++) {
            $apiResult = $this->callInteractionsApi($history, $this->getToolDeclarations());

            if (! $apiResult['ok']) {
                return [
                    'ok' => false,
                    'error' => $apiResult['error'],
                ];
            }

            $data = $apiResult['data'];
            $usedModel = $apiResult['model'];
            $steps = $data['steps'] ?? [];

            $functionCalls = [];
            $textParts = [];

            foreach ($steps as $step) {
                $type = $step['type'] ?? '';

                if ($type === 'function_call') {
                    // PHP json_decode(..., true) turns {} into []; preserve JSON object for Turn 2
                    if (! isset($step['arguments']) || (is_array($step['arguments']) && empty($step['arguments']))) {
                        $step['arguments'] = new \stdClass();
                    }
                    $functionCalls[] = $step;
                } elseif ($type === 'model_output') {
                    foreach ($step['content'] ?? [] as $part) {
                        if (($part['type'] ?? '') === 'text' && isset($part['text'])) {
                            $textParts[] = $part['text'];
                        }
                    }
                }

                $history[] = $step;
            }

            if (empty($functionCalls)) {
                $finalText = trim(implode("\n", $textParts));
                break;
            }

            // Execute every requested tool call and push function_result back into history
            foreach ($functionCalls as $fc) {
                $name = $fc['name'] ?? '';
                $callId = $fc['id'] ?? uniqid('fc_');
                $args = is_array($fc['arguments'] ?? null) ? $fc['arguments'] : [];

                $toolResult = $this->executeTool($name, $args);

                $executedTools[] = [
                    'name' => $name,
                    'arguments' => $args,
                    'result' => $toolResult,
                ];

                $history[] = [
                    'type' => 'function_result',
                    'name' => $name,
                    'call_id' => $callId,
                    'result' => [
                        ['type' => 'text', 'text' => json_encode($toolResult, JSON_UNESCAPED_UNICODE)],
                    ],
                ];
            }
        }

        if ($finalText === '') {
            $finalText = ! empty($executedTools)
                ? 'Done! Ami apnar requested tool actions execute kore diyesi.'
                : 'Sorry, kono response pawa jayni. Abar try korun.';
        }

        $assistantMsg = ChatMessage::create([
            'session_id' => $sessionId,
            'role' => 'assistant',
            'content' => $finalText,
            'tool_calls' => ! empty($executedTools) ? $executedTools : null,
            'metadata' => ['model' => $usedModel],
        ]);

        return [
            'ok' => true,
            'message' => $assistantMsg,
            'reply' => $finalText,
            'tools_used' => $executedTools,
            'model' => $usedModel,
        ];
    }

    /**
     * Lightweight single-shot helper for summarizing emails, drafting replies, or generating YouTube SEO metadata.
     */
    public function generateText(string $prompt, ?string $systemInstruction = null): array
    {
        $history = [
            [
                'type' => 'user_input',
                'content' => [['type' => 'text', 'text' => $prompt]],
            ],
        ];

        $res = $this->callInteractionsApi($history, [], $systemInstruction);
        if (! $res['ok']) {
            return $res;
        }

        $text = [];
        foreach ($res['data']['steps'] ?? [] as $step) {
            if (($step['type'] ?? '') === 'model_output') {
                foreach ($step['content'] ?? [] as $part) {
                    if (($part['type'] ?? '') === 'text' && isset($part['text'])) {
                        $text[] = $part['text'];
                    }
                }
            }
        }

        return [
            'ok' => true,
            'text' => trim(implode("\n", $text)),
            'model' => $res['model'],
        ];
    }

    private function callInteractionsApi(array $input, array $tools = [], ?string $systemInstruction = null): array
    {
        $apiKey = $this->getApiKey();
        if (! $apiKey) {
            return ['ok' => false, 'error' => 'Missing Gemini API key.'];
        }

        $primaryModel = $this->getModel();
        $allCandidates = array_values(array_unique(array_merge(
            [$primaryModel],
            [
                'gemini-3.5-flash-lite',
                'gemini-3.1-flash-lite',
                'gemini-3.6-flash',
                'gemini-3.5-flash',
                'gemini-3.8-flash',
                'gemini-3.7-flash',
                'gemini-4-hydrogen',
            ]
        )));

        // Skip models recently rate-limited (unless all are on cooldown)
        $candidates = array_values(array_filter(
            $allCandidates,
            fn (string $m) => ! Cache::has("gemini_cooldown_{$m}")
        ));
        if (empty($candidates)) {
            $candidates = $allCandidates;
        }

        $lastError = 'Gemini API request failed.';

        foreach ($candidates as $model) {
            $payload = [
                'model' => $model,
                'store' => false,
                'system_instruction' => $systemInstruction ?? $this->getSystemInstruction(),
                'generation_config' => [
                    'thinking_level' => 'low',
                ],
                'input' => $input,
            ];

            if (! empty($tools)) {
                $payload['tools'] = $tools;
            }

            try {
                $response = Http::withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(8)
                    ->timeout(25)
                    ->post('https://generativelanguage.googleapis.com/v1beta/interactions', $payload);

                if ($response->successful()) {
                    return [
                        'ok' => true,
                        'data' => $response->json() ?? [],
                        'model' => $model,
                    ];
                }

                $errMsg = $response->json('error.message') ?? $response->body();
                $lastError = "({$model}) {$errMsg}";

                // Put rate-limited models on temporary cooldown and fail over immediately
                if ($response->status() === 429) {
                    Cache::put("gemini_cooldown_{$model}", true, now()->addMinutes(10));
                    Log::warning('Gemini model rate-limited; cooling down', ['model' => $model]);
                    continue;
                }

                if (in_array($response->status(), [404, 500, 503], true)) {
                    Log::warning('Gemini model fallback triggered', ['model' => $model, 'status' => $response->status()]);
                    continue;
                }

                return ['ok' => false, 'error' => $lastError];
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                Log::warning('Gemini HTTP exception', ['model' => $model, 'error' => $lastError]);
            }
        }

        return ['ok' => false, 'error' => $lastError];
    }

    private function getToolDeclarations(): array
    {
        return [
            [
                'type' => 'function',
                'name' => 'create_task',
                'description' => 'Create and optionally schedule a personal task or reminder to run automatically even when PC is off.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Short title of the task'],
                        'description' => ['type' => 'string', 'description' => 'Detailed task instructions'],
                        'type' => ['type' => 'string', 'enum' => ['general', 'reminder', 'email_check', 'youtube_upload']],
                        'priority' => ['type' => 'string', 'enum' => ['low', 'normal', 'high']],
                        'scheduled_at' => ['type' => 'string', 'description' => 'Optional ISO-8601 datetime (e.g. 2026-11-29T10:00:00+06:00) when the task should execute'],
                        'requires_approval' => ['type' => 'boolean', 'description' => 'Set true if owner must approve before execution'],
                    ],
                    'required' => ['title'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'list_tasks',
                'description' => 'List current tasks filtered by status (all, pending, scheduled, awaiting_approval, completed).',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['all', 'pending', 'scheduled', 'awaiting_approval', 'completed', 'failed']],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'complete_task',
                'description' => 'Mark an existing task as completed by its task ID.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'task_id' => ['type' => 'integer', 'description' => 'ID of the task to complete'],
                        'note' => ['type' => 'string', 'description' => 'Completion note or result summary'],
                    ],
                    'required' => ['task_id'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'check_emails',
                'description' => 'Sync Gmail (if connected) and retrieve recent unread or pending emails from the inbox.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'limit' => ['type' => 'integer', 'description' => 'Number of emails to retrieve (default 5)'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'draft_email_reply',
                'description' => 'Save an AI-drafted reply for an email ID and create an Approval Queue item so the owner can review and send with 1 click.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'email_id' => ['type' => 'integer', 'description' => 'Database ID of the email'],
                        'reply_body' => ['type' => 'string', 'description' => 'The drafted reply text'],
                    ],
                    'required' => ['email_id', 'reply_body'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'queue_youtube_upload',
                'description' => 'Create and optionally schedule a YouTube video upload entry with SEO title, description, tags, and privacy status.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'YouTube video title (max 100 chars)'],
                        'description' => ['type' => 'string', 'description' => 'SEO-friendly video description'],
                        'tags' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'List of video tags'],
                        'privacy_status' => ['type' => 'string', 'enum' => ['private', 'unlisted', 'public']],
                        'drive_file_id' => ['type' => 'string', 'description' => 'Optional Google Drive File ID of the video'],
                        'scheduled_at' => ['type' => 'string', 'description' => 'Optional ISO-8601 datetime to upload'],
                    ],
                    'required' => ['title'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'send_notification',
                'description' => 'Send an instant notification to the owner on the Web Dashboard and Telegram Bot.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string'],
                        'message' => ['type' => 'string'],
                        'level' => ['type' => 'string', 'enum' => ['info', 'success', 'warning', 'action_required']],
                    ],
                    'required' => ['title', 'message'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'get_system_status',
                'description' => 'Check status of Gemini AI, Google OAuth (Gmail/YouTube), Telegram Bot, pending tasks, and unread emails.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => new \stdClass(),
                ],
            ],
        ];
    }

    private function executeTool(string $name, array $args): array
    {
        try {
            return match ($name) {
                'create_task' => $this->toolCreateTask($args),
                'list_tasks' => $this->toolListTasks($args),
                'complete_task' => $this->toolCompleteTask($args),
                'check_emails' => $this->toolCheckEmails($args),
                'draft_email_reply' => $this->toolDraftEmailReply($args),
                'queue_youtube_upload' => $this->toolQueueYoutubeUpload($args),
                'send_notification' => $this->toolSendNotification($args),
                'get_system_status' => $this->toolGetSystemStatus(),
                default => ['ok' => false, 'error' => "Unknown tool: {$name}"],
            };
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function toolCreateTask(array $args): array
    {
        $scheduledAt = ! empty($args['scheduled_at']) ? Carbon::parse($args['scheduled_at']) : null;
        $requiresApproval = (bool) ($args['requires_approval'] ?? false);

        $status = $requiresApproval
            ? 'awaiting_approval'
            : ($scheduledAt ? 'scheduled' : 'pending');

        $task = AssistantTask::create([
            'title' => $args['title'] ?? 'Untitled Task',
            'description' => $args['description'] ?? null,
            'type' => $args['type'] ?? 'general',
            'priority' => $args['priority'] ?? 'normal',
            'status' => $status,
            'scheduled_at' => $scheduledAt,
            'requires_approval' => $requiresApproval,
        ]);

        if ($requiresApproval) {
            $this->telegram->notify(
                'Approval Needed: '.$task->title,
                $task->description ?: 'Open your dashboard to approve this task.',
                'action_required',
                $task->id
            );
        }

        return [
            'ok' => true,
            'task_id' => $task->id,
            'title' => $task->title,
            'status' => $task->status,
            'scheduled_at' => $task->scheduled_at?->toDateTimeString(),
        ];
    }

    private function toolListTasks(array $args): array
    {
        $status = $args['status'] ?? 'all';
        $q = AssistantTask::query()->latest('id')->limit(15);
        if ($status !== 'all') {
            $q->where('status', $status);
        }

        return [
            'ok' => true,
            'tasks' => $q->get(['id', 'title', 'type', 'status', 'priority', 'scheduled_at', 'requires_approval'])->toArray(),
        ];
    }

    private function toolCompleteTask(array $args): array
    {
        $task = AssistantTask::find($args['task_id'] ?? 0);
        if (! $task) {
            return ['ok' => false, 'error' => 'Task not found'];
        }

        $task->update([
            'status' => 'completed',
            'executed_at' => now(),
            'result_log' => $args['note'] ?? 'Completed via AI Assistant',
        ]);

        return ['ok' => true, 'task_id' => $task->id, 'status' => 'completed'];
    }

    private function toolCheckEmails(array $args): array
    {
        $limit = max(1, min(15, (int) ($args['limit'] ?? 5)));
        $syncStatus = null;

        if ($this->google->isConnected()) {
            $syncStatus = $this->google->syncGmailInbox($limit);
        }

        $emails = EmailItem::query()
            ->whereIn('status', ['unread', 'summarized', 'draft_ready'])
            ->latest('received_at')
            ->limit($limit)
            ->get(['id', 'from_name', 'from_email', 'subject', 'snippet', 'status', 'received_at'])
            ->toArray();

        return [
            'ok' => true,
            'google_connected' => $this->google->isConnected(),
            'sync_result' => $syncStatus,
            'emails' => $emails,
        ];
    }

    private function toolDraftEmailReply(array $args): array
    {
        $email = EmailItem::find($args['email_id'] ?? 0);
        if (! $email) {
            return ['ok' => false, 'error' => 'Email item not found'];
        }

        $replyBody = trim((string) ($args['reply_body'] ?? ''));
        $email->update([
            'ai_draft_reply' => $replyBody,
            'status' => 'draft_ready',
        ]);

        $task = AssistantTask::create([
            'title' => "Send Email Reply: {$email->subject}",
            'description' => "To: {$email->from_email}\n\n{$replyBody}",
            'type' => 'email_reply',
            'status' => 'awaiting_approval',
            'priority' => 'high',
            'requires_approval' => true,
            'payload' => [
                'email_id' => $email->id,
                'reply_body' => $replyBody,
            ],
        ]);

        $this->telegram->notify(
            "Email Reply Ready for Approval",
            "To: {$email->from_email}\nSubject: {$email->subject}\n\nDraft:\n{$replyBody}",
            'action_required',
            $task->id
        );

        return [
            'ok' => true,
            'email_id' => $email->id,
            'approval_task_id' => $task->id,
            'status' => 'awaiting_approval',
        ];
    }

    private function toolQueueYoutubeUpload(array $args): array
    {
        $scheduledAt = ! empty($args['scheduled_at']) ? Carbon::parse($args['scheduled_at']) : null;
        $driveId = $args['drive_file_id'] ?? null;

        $upload = YoutubeUpload::create([
            'title' => $args['title'] ?? 'Untitled Video',
            'description' => $args['description'] ?? '',
            'tags' => $args['tags'] ?? [],
            'privacy_status' => $args['privacy_status'] ?? 'private',
            'video_source' => $driveId ? 'google_drive' : 'local',
            'drive_file_id' => $driveId,
            'scheduled_at' => $scheduledAt,
            'status' => $scheduledAt ? 'scheduled' : 'draft',
        ]);

        $task = AssistantTask::create([
            'title' => "YouTube Upload: {$upload->title}",
            'description' => "Privacy: {$upload->privacy_status}. ".($driveId ? "Drive File: {$driveId}" : 'Attach video file in YouTube tab before publishing.'),
            'type' => 'youtube_upload',
            'status' => $scheduledAt && $driveId ? 'scheduled' : 'awaiting_approval',
            'requires_approval' => ! ($scheduledAt && $driveId),
            'scheduled_at' => $scheduledAt,
            'payload' => ['youtube_upload_id' => $upload->id],
        ]);

        return [
            'ok' => true,
            'youtube_upload_id' => $upload->id,
            'task_id' => $task->id,
            'status' => $upload->status,
            'google_connected' => $this->google->isConnected(),
        ];
    }

    private function toolSendNotification(array $args): array
    {
        $n = $this->telegram->notify(
            $args['title'] ?? 'Assistant Notification',
            $args['message'] ?? '',
            $args['level'] ?? 'info'
        );

        return [
            'ok' => true,
            'notification_id' => $n->id,
            'telegram_sent' => $this->telegram->isConfigured(),
        ];
    }

    private function toolGetSystemStatus(): array
    {
        return [
            'ok' => true,
            'gemini_configured' => ! empty($this->getApiKey()),
            'gemini_model' => $this->getModel(),
            'google_connected' => $this->google->isConnected(),
            'telegram_connected' => $this->telegram->isConfigured(),
            'pending_tasks' => AssistantTask::whereIn('status', ['pending', 'scheduled'])->count(),
            'awaiting_approval' => AssistantTask::where('status', 'awaiting_approval')->count(),
            'unread_emails' => EmailItem::whereIn('status', ['unread', 'summarized', 'draft_ready'])->count(),
            'queued_youtube_uploads' => YoutubeUpload::whereIn('status', ['draft', 'scheduled'])->count(),
        ];
    }
}
