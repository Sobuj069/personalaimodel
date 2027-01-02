<?php

namespace App\Http\Controllers;

use App\Models\AssistantNotification;
use App\Models\AssistantSetting;
use App\Models\AssistantTask;
use App\Models\SocialMetricSnapshot;
use App\Models\YoutubeUpload;
use App\Services\BriefingService;
use App\Services\FacebookIntegrationService;
use App\Services\GoogleIntegrationService;
use App\Services\SocialAnalyticsStoreService;
use App\Services\TaskRunnerService;
use App\Services\TelegramService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IntegrationController extends Controller
{
    public function saveSettings(Request $request): JsonResponse
    {
        $data = $request->validate([
            'owner_name' => ['nullable', 'string', 'max:80'],
            'groq_api_key' => ['nullable', 'string', 'max:300'],
            'elevenlabs_api_key' => ['nullable', 'string', 'max:300'],
            'gemini_api_key' => ['nullable', 'string', 'max:300'],
            'gemini_model' => ['nullable', 'string', 'max:80'],
            'gemini_tts_voice' => ['nullable', 'string', 'max:40'],
            'custom_instructions' => ['nullable', 'string', 'max:4000'],
            'telegram_bot_token' => ['nullable', 'string', 'max:300'],
            'telegram_chat_id' => ['nullable', 'string', 'max:100'],
            'google_client_id' => ['nullable', 'string', 'max:300'],
            'google_client_secret' => ['nullable', 'string', 'max:300'],
            'facebook_page_id' => ['nullable', 'string', 'max:120'],
            'facebook_page_access_token' => ['nullable', 'string', 'max:600'],
            'devtask_url' => ['nullable', 'url', 'max:250'],
            'devtask_email' => ['nullable', 'email', 'max:180'],
            'devtask_password' => ['nullable', 'string', 'max:200'],
            'briefing_enabled' => ['nullable', 'boolean'],
            'briefing_time' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'ollama_url' => ['nullable', 'url', 'max:250'],
            'google_maps_api_key' => ['nullable', 'string', 'max:300'],
        ]);

        if (isset($data['owner_name'])) {
            AssistantSetting::setValue('owner_name', $data['owner_name']);
        }
        if (! empty($data['groq_api_key']) && strlen(trim($data['groq_api_key'])) >= 25) {
            AssistantSetting::setValue('groq_api_key', trim($data['groq_api_key']), true);
        }
        if (! empty($data['elevenlabs_api_key']) && strlen(trim($data['elevenlabs_api_key'])) >= 20) {
            AssistantSetting::setValue('elevenlabs_api_key', trim($data['elevenlabs_api_key']), true);
            Cache::forget('tts_cooldown_elevenlabs');
        }
        if (! empty($data['gemini_api_key']) && strlen(trim($data['gemini_api_key'])) >= 25) {
            AssistantSetting::setValue('gemini_api_key', trim($data['gemini_api_key']), true);
        }
        if (! empty($data['gemini_model'])) {
            AssistantSetting::setValue('gemini_model', $data['gemini_model']);
        }
        if (! empty($data['gemini_tts_voice'])) {
            AssistantSetting::setValue('gemini_tts_voice', $data['gemini_tts_voice']);
        }
        if (array_key_exists('custom_instructions', $data)) {
            AssistantSetting::setValue('custom_instructions', $data['custom_instructions'] ?? '');
        }
        if (! empty($data['telegram_bot_token']) && str_contains($data['telegram_bot_token'], ':')) {
            AssistantSetting::setValue('telegram_bot_token', trim($data['telegram_bot_token']), true);
        }
        if (array_key_exists('telegram_chat_id', $data)) {
            AssistantSetting::setValue('telegram_chat_id', trim((string) ($data['telegram_chat_id'] ?? '')));
        }
        if (array_key_exists('google_client_id', $data)) {
            AssistantSetting::setValue('google_client_id', trim((string) ($data['google_client_id'] ?? '')));
        }
        if (! empty($data['google_client_secret'])) {
            AssistantSetting::setValue('google_client_secret', trim($data['google_client_secret']), true);
        }
        if (array_key_exists('facebook_page_id', $data)) {
            AssistantSetting::setValue('facebook_page_id', trim((string) ($data['facebook_page_id'] ?? '')));
        }
        if (! empty($data['facebook_page_access_token']) && strlen(trim($data['facebook_page_access_token'])) >= 25) {
            AssistantSetting::setValue('facebook_page_access_token', trim($data['facebook_page_access_token']), true);
        }
        if (! empty($data['devtask_url'])) {
            AssistantSetting::setValue('devtask_url', rtrim(trim($data['devtask_url']), '/'));
        }
        if (! empty($data['devtask_email'])) {
            AssistantSetting::setValue('devtask_email', trim($data['devtask_email']));
        }
        if (! empty($data['devtask_password'])) {
            AssistantSetting::setValue('devtask_password', $data['devtask_password'], true);
        }
        if (array_key_exists('briefing_enabled', $data)) {
            AssistantSetting::setValue('briefing_enabled', $request->boolean('briefing_enabled') ? '1' : '0');
        }
        if (! empty($data['briefing_time'])) {
            AssistantSetting::setValue('briefing_time', $data['briefing_time']);
        }
        if (! empty($data['ollama_url'])) {
            AssistantSetting::setValue('ollama_url', rtrim(trim($data['ollama_url']), '/'));
        }
        if (! empty($data['google_maps_api_key']) && strlen(trim($data['google_maps_api_key'])) >= 20) {
            AssistantSetting::setValue('google_maps_api_key', trim($data['google_maps_api_key']), true);
        }

        return response()->json(['ok' => true, 'message' => 'Settings saved securely!']);
    }

    public function previewBriefing(BriefingService $briefing): JsonResponse
    {
        return response()->json($briefing->build(true), 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function dailyAutoBriefing(Request $request, BriefingService $briefing): JsonResponse
    {
        $force = $request->boolean('force', false);
        $today = now()->toDateString();
        $lastWebShown = AssistantSetting::getValue('briefing_last_web_shown_date');

        if (! $force && $lastWebShown === $today) {
            return response()->json([
                'ok' => true,
                'should_show' => false,
                'date' => $today,
            ]);
        }

        $data = $briefing->build(false);
        AssistantSetting::setValue('briefing_last_web_shown_date', $today);

        // Save one Alert Feed entry per day so it's always accessible in Notification Center
        $alreadyLogged = AssistantNotification::query()
            ->where('title', 'Q.U.B.I.T. Daily Morning Briefing')
            ->whereDate('created_at', $today)
            ->exists();

        if (! $alreadyLogged) {
            AssistantNotification::create([
                'title' => 'Q.U.B.I.T. Daily Morning Briefing',
                'message' => $data['summary_text'],
                'level' => 'info',
                'is_read' => false,
            ]);
        }

        $events = $data['calendar_events'] ?? [];
        $counts = $data['counts'] ?? [];
        $rawOwner = trim((string) AssistantSetting::getValue('owner_name', 'সবুজ'));
        $owner = ($rawOwner === '' || in_array(strtolower($rawOwner), ['boss', 'owner'], true)) ? 'সবুজ' : $rawOwner;

        $spokenParts = ["আসসালামু আলাইকুম {$owner}! আজকের মর্নিং ব্রিফিং শুরু করছি।"];
        if (count($events) > 0) {
            $eventTitles = collect($events)->take(3)->map(function (array $ev): string {
                $t = trim((string) ($ev['summary'] ?? 'ইভেন্ট'));
                $when = trim((string) ($ev['start_formatted'] ?? ''));

                return $when !== '' ? "{$t} ({$when})" : $t;
            })->implode(', ');
            $spokenParts[] = 'তোমার ক্যালেন্ডারে '.count($events)."টি ইভেন্ট আছে: {$eventTitles}।";
        } else {
            $spokenParts[] = 'আজকের ক্যালেন্ডারে নতুন কোনো ইভেন্ট সেট করা নেই।';
        }
        $spokenParts[] = sprintf(
            'অ্যাকটিভ ডেভটাস্ক %dটা, আনরিড ইমেইল %dটা, আর পেন্ডিং টাস্ক %dটা।',
            (int) ($counts['active_devtasks'] ?? 0),
            (int) ($counts['unread_emails'] ?? 0),
            (int) ($counts['pending_tasks'] ?? 0),
        );

        return response()->json([
            'ok' => true,
            'should_show' => true,
            'date' => $today,
            'briefing' => $data,
            'spoken_text' => implode(' ', $spokenParts),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function sendBriefing(BriefingService $briefing): JsonResponse
    {
        return response()->json($briefing->sendBriefing(true), 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function testTelegram(TelegramService $telegram): JsonResponse
    {
        $res = $telegram->sendMessage("🤖 <b>Personal AI Assistant Connected!</b>\nApnar Telegram notification ar remote control ready ache.");

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function detectTelegramChatId(TelegramService $telegram): JsonResponse
    {
        $res = $telegram->detectOwnerChatId();

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function googleRedirect(GoogleIntegrationService $google): RedirectResponse
    {
        $url = $google->getAuthUrl();
        if (! $url) {
            return redirect()->route('dashboard')->with('error', 'Please save Google Client ID & Client Secret in Settings first.');
        }

        return redirect()->away($url);
    }

    public function googleCallback(Request $request, GoogleIntegrationService $google): RedirectResponse
    {
        if ($request->has('error')) {
            return redirect()->route('dashboard')->with('error', 'Google authorization cancelled: '.$request->string('error'));
        }

        $code = (string) $request->query('code', '');
        if ($code === '') {
            return redirect()->route('dashboard')->with('error', 'Missing authorization code from Google.');
        }

        $res = $google->exchangeCodeForTokens($code);
        if (! $res['ok']) {
            return redirect()->route('dashboard')->with('error', $res['error'] ?? 'Failed to connect Google.');
        }

        return redirect()->route('dashboard')->with('success', 'Google account (Gmail + Calendar + YouTube + Drive) connected successfully!');
    }

    public function disconnectGoogle(): JsonResponse
    {
        AssistantSetting::whereIn('key', ['google_access_token', 'google_refresh_token', 'google_token_expires_at'])->delete();

        return response()->json(['ok' => true]);
    }

    public function cronRun(Request $request, TaskRunnerService $runner): JsonResponse
    {
        $expected = AssistantSetting::getValue('cron_secret_token');
        $provided = (string) $request->query('token', '');

        if (! $expected || ! hash_equals((string) $expected, $provided)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized cron token'], 403);
        }

        $summary = $runner->runDueTasks();

        return response()->json(['ok' => true, 'executed_at' => now()->toIso8601String(), 'summary' => $summary]);
    }

    private function verifyAntigravityToken(Request $request): bool
    {
        $provided = (string) ($request->query('token') ?: $request->bearerToken() ?: '');
        if ($provided === '') {
            return false;
        }

        $bridgeToken = (string) config('services.antigravity.bridge_token', '');
        $cronToken = (string) AssistantSetting::getValue('cron_secret_token', '');

        if ($bridgeToken !== '' && hash_equals($bridgeToken, $provided)) {
            return true;
        }

        return $cronToken !== '' && hash_equals($cronToken, $provided);
    }

    public function toggleAntigravityRunner(Request $request): JsonResponse
    {
        $current = AssistantSetting::getValue('antigravity_runner_enabled', '0') === '1';
        $next = $request->has('enabled') ? $request->boolean('enabled') : ! $current;

        AssistantSetting::setValue('antigravity_runner_enabled', $next ? '1' : '0');

        return response()->json([
            'ok' => true,
            'enabled' => $next,
            'message' => $next
                ? 'Antigravity 5-min Runner ENABLED — queued plans will now run automatically.'
                : 'Antigravity 5-min Runner DISABLED — 0 AI credits will be used until you enable it again.',
        ]);
    }

    public function antigravityPlans(Request $request): JsonResponse
    {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        $runnerEnabled = AssistantSetting::getValue('antigravity_runner_enabled', '0') === '1';
        if (! $runnerEnabled) {
            return response()->json([
                'ok' => true,
                'runner_enabled' => false,
                'count' => 0,
                'plans' => [],
            ]);
        }

        $plans = AssistantTask::query()
            ->where('type', 'antigravity_plan')
            ->whereIn('status', ['pending', 'scheduled'])
            ->where(function ($q) {
                $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now());
            })
            ->orderBy('id')
            ->limit(10)
            ->get(['id', 'title', 'description', 'priority', 'payload', 'scheduled_at', 'created_at']);

        return response()->json([
            'ok' => true,
            'runner_enabled' => true,
            'count' => $plans->count(),
            'plans' => $plans,
        ]);
    }

    public function antigravityClaim(Request $request, AssistantTask $task): JsonResponse
    {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        if ($task->type !== 'antigravity_plan') {
            return response()->json(['ok' => false, 'error' => 'Not an Antigravity plan task'], 422);
        }

        $task->update(['status' => 'running']);

        return response()->json(['ok' => true, 'task' => $task->fresh()]);
    }

    public function antigravityComplete(Request $request, AssistantTask $task, TelegramService $telegram): JsonResponse
    {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        $data = $request->validate([
            'status' => ['nullable', 'in:completed,failed'],
            'summary' => ['required', 'string', 'max:4000'],
        ]);

        $finalStatus = $data['status'] ?? 'completed';
        $task->update([
            'status' => $finalStatus,
            'executed_at' => now(),
            'result_log' => $data['summary'],
        ]);

        $telegram->notify(
            $finalStatus === 'completed' ? "Antigravity Plan Completed: {$task->title}" : "Antigravity Plan Failed: {$task->title}",
            $data['summary'],
            $finalStatus === 'completed' ? 'success' : 'warning',
            $task->id
        );

        return response()->json(['ok' => true, 'task' => $task->fresh()]);
    }

    public function testFacebook(FacebookIntegrationService $facebook): JsonResponse
    {
        $res = $facebook->testConnection();

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function antigravitySocialStatus(
        Request $request,
        GoogleIntegrationService $google,
        FacebookIntegrationService $facebook,
    ): JsonResponse {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        return response()->json([
            'ok' => true,
            'youtube' => [
                'has_credentials' => $google->hasCredentials(),
                'connected' => $google->isConnected(),
            ],
            'facebook' => [
                'connected' => $facebook->isConfigured(),
                'page_id' => $facebook->getPageId(),
            ],
        ]);
    }

    public function antigravityPublish(
        Request $request,
        GoogleIntegrationService $google,
        FacebookIntegrationService $facebook,
        TelegramService $telegram,
    ): JsonResponse {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'facebook_caption' => ['nullable', 'string', 'max:5000'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'privacy_status' => ['nullable', 'in:private,unlisted,public'],
            'platforms' => ['nullable', 'string', 'max:80'],
            'scheduled_at' => ['nullable', 'date'],
            'publish_now' => ['nullable', 'boolean'],
            'video_file' => ['required', 'file', 'max:512000'],
            'thumbnail_file' => ['nullable', 'image', 'max:5120'],
        ]);

        $videoPath = $request->file('video_file')->store('youtube_uploads', 'local');
        $thumbnailPath = $request->hasFile('thumbnail_file')
            ? $request->file('thumbnail_file')->store('youtube_thumbnails', 'local')
            : null;

        $platforms = collect(explode(',', (string) ($data['platforms'] ?? 'youtube,facebook')))
            ->map(fn ($p) => strtolower(trim($p)))
            ->filter(fn ($p) => in_array($p, ['youtube', 'facebook'], true))
            ->unique()
            ->values()
            ->all();
        if (empty($platforms)) {
            $platforms = ['youtube'];
        }

        $tags = collect(explode(',', (string) ($data['tags'] ?? '')))
            ->map(fn ($t) => trim($t))
            ->filter()
            ->values()
            ->all();

        $scheduledAt = ! empty($data['scheduled_at']) ? Carbon::parse($data['scheduled_at']) : null;
        $publishNow = $request->has('publish_now') ? $request->boolean('publish_now') : ($scheduledAt === null);
        $initialStatus = $scheduledAt && ! $publishNow ? 'scheduled' : 'draft';

        $upload = YoutubeUpload::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'facebook_caption' => $data['facebook_caption'] ?? null,
            'tags' => $tags,
            'privacy_status' => $data['privacy_status'] ?? 'private',
            'platforms' => $platforms,
            'video_source' => 'local',
            'video_path' => $videoPath,
            'thumbnail_path' => $thumbnailPath,
            'scheduled_at' => $scheduledAt,
            'status' => in_array('youtube', $platforms, true) ? $initialStatus : 'skipped',
            'facebook_status' => in_array('facebook', $platforms, true) ? $initialStatus : 'skipped',
        ]);

        if (! $publishNow) {
            return response()->json([
                'ok' => true,
                'queued' => true,
                'upload' => $upload,
            ]);
        }

        $results = [];
        $anyOk = false;
        $notes = [];

        if (in_array('youtube', $platforms, true)) {
            $ytRes = $google->uploadVideoToYouTube($upload);
            $results['youtube'] = $ytRes;
            if ($ytRes['ok']) {
                $anyOk = true;
                $notes[] = 'YouTube: '.($ytRes['url'] ?? $ytRes['youtube_video_id']);
                if (! empty($ytRes['thumbnail_error'])) {
                    $notes[] = 'YT Thumb note: '.$ytRes['thumbnail_error'];
                }
            } else {
                $notes[] = 'YouTube failed: '.($ytRes['error'] ?? 'Unknown error');
            }
        }

        if (in_array('facebook', $platforms, true)) {
            $fbRes = $facebook->uploadVideoToPage($upload);
            $results['facebook'] = $fbRes;
            if ($fbRes['ok']) {
                $anyOk = true;
                $notes[] = 'Facebook: '.($fbRes['url'] ?? $fbRes['facebook_video_id']);
            } else {
                $notes[] = 'Facebook failed: '.($fbRes['error'] ?? 'Unknown error');
            }
        }

        if ($anyOk) {
            $telegram->notify('Antigravity Auto-Published', "\"{$upload->title}\"\n".implode("\n", $notes), 'success');
        }

        return response()->json([
            'ok' => $anyOk,
            'results' => $results,
            'upload' => $upload->fresh(),
        ], $anyOk ? 200 : 422);
    }

    public function antigravityYoutubeVideos(Request $request, GoogleIntegrationService $google): JsonResponse
    {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        $res = $google->listYouTubeVideos((int) $request->query('limit', 25));

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function antigravityDeleteYoutubeVideo(
        Request $request,
        string $videoId,
        GoogleIntegrationService $google,
    ): JsonResponse {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        $res = $google->deleteYouTubeVideo($videoId);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    /**
     * Receive a video chunk (<= 4 MB) so large HD videos upload cleanly even on 8 MB PHP hosts.
     */
    public function antigravityPublishChunk(Request $request): JsonResponse
    {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        $data = $request->validate([
            'upload_id' => ['required', 'string', 'max:80'],
            'chunk_index' => ['required', 'integer', 'min:0'],
            'chunk_file' => ['required', 'file', 'max:8192'],
        ]);

        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $data['upload_id']) ?: 'upload';
        $relDir = 'youtube_chunks';
        Storage::disk('local')->makeDirectory($relDir);
        $partPath = Storage::disk('local')->path("{$relDir}/{$safeId}.part");

        $in = fopen($request->file('chunk_file')->getRealPath(), 'rb');
        $out = fopen($partPath, ((int) $data['chunk_index'] === 0) ? 'wb' : 'ab');
        if (! $in || ! $out) {
            return response()->json(['ok' => false, 'error' => 'Failed to open chunk stream.'], 500);
        }
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);

        return response()->json([
            'ok' => true,
            'upload_id' => $safeId,
            'chunk_index' => (int) $data['chunk_index'],
            'bytes_total' => filesize($partPath),
        ]);
    }

    /**
     * Finalize a chunked video upload, attach thumbnail & captions, and publish to YouTube / Facebook.
     */
    public function antigravityPublishFinalize(
        Request $request,
        GoogleIntegrationService $google,
        FacebookIntegrationService $facebook,
        TelegramService $telegram,
    ): JsonResponse {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        $data = $request->validate([
            'upload_id' => ['required', 'string', 'max:80'],
            'filename' => ['nullable', 'string', 'max:180'],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'facebook_caption' => ['nullable', 'string', 'max:5000'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'privacy_status' => ['nullable', 'in:private,unlisted,public'],
            'platforms' => ['nullable', 'string', 'max:80'],
            'scheduled_at' => ['nullable', 'date'],
            'publish_now' => ['nullable', 'boolean'],
            'thumbnail_file' => ['nullable', 'image', 'max:5120'],
        ]);

        $safeId = preg_replace('/[^a-zA-Z0-9_-]/', '', $data['upload_id']) ?: 'upload';
        $partRel = "youtube_chunks/{$safeId}.part";
        if (! Storage::disk('local')->exists($partRel)) {
            return response()->json(['ok' => false, 'error' => 'Chunked video upload not found.'], 404);
        }

        $ext = strtolower(pathinfo((string) ($data['filename'] ?? 'video.mp4'), PATHINFO_EXTENSION));
        if (! in_array($ext, ['mp4', 'mov', 'mkv', 'webm'], true)) {
            $ext = 'mp4';
        }
        $videoRel = "youtube_uploads/{$safeId}.{$ext}";
        Storage::disk('local')->move($partRel, $videoRel);

        $thumbnailPath = $request->hasFile('thumbnail_file')
            ? $request->file('thumbnail_file')->store('youtube_thumbnails', 'local')
            : null;

        $platforms = collect(explode(',', (string) ($data['platforms'] ?? 'youtube,facebook')))
            ->map(fn ($p) => strtolower(trim($p)))
            ->filter(fn ($p) => in_array($p, ['youtube', 'facebook'], true))
            ->unique()
            ->values()
            ->all();
        if (empty($platforms)) {
            $platforms = ['youtube'];
        }

        $tags = collect(explode(',', (string) ($data['tags'] ?? '')))
            ->map(fn ($t) => trim($t))
            ->filter()
            ->values()
            ->all();

        $scheduledAt = ! empty($data['scheduled_at']) ? Carbon::parse($data['scheduled_at']) : null;
        $publishNow = $request->has('publish_now') ? $request->boolean('publish_now') : ($scheduledAt === null);
        $initialStatus = $scheduledAt && ! $publishNow ? 'scheduled' : 'draft';

        $upload = YoutubeUpload::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'facebook_caption' => $data['facebook_caption'] ?? null,
            'tags' => $tags,
            'privacy_status' => $data['privacy_status'] ?? 'private',
            'platforms' => $platforms,
            'video_source' => 'local',
            'video_path' => $videoRel,
            'thumbnail_path' => $thumbnailPath,
            'scheduled_at' => $scheduledAt,
            'status' => in_array('youtube', $platforms, true) ? $initialStatus : 'skipped',
            'facebook_status' => in_array('facebook', $platforms, true) ? $initialStatus : 'skipped',
        ]);

        if (! $publishNow) {
            return response()->json(['ok' => true, 'queued' => true, 'upload' => $upload]);
        }

        $results = [];
        $anyOk = false;
        $notes = [];

        if (in_array('youtube', $platforms, true)) {
            $ytRes = $google->uploadVideoToYouTube($upload);
            $results['youtube'] = $ytRes;
            if ($ytRes['ok']) {
                $anyOk = true;
                $notes[] = 'YouTube: '.($ytRes['url'] ?? $ytRes['youtube_video_id']);
                if (! empty($ytRes['thumbnail_error'])) {
                    $notes[] = 'YT Thumb note: '.$ytRes['thumbnail_error'];
                }
            } else {
                $notes[] = 'YouTube failed: '.($ytRes['error'] ?? 'Unknown error');
            }
        }

        if (in_array('facebook', $platforms, true)) {
            $fbRes = $facebook->uploadVideoToPage($upload);
            $results['facebook'] = $fbRes;
            if ($fbRes['ok']) {
                $anyOk = true;
                $notes[] = 'Facebook: '.($fbRes['url'] ?? $fbRes['facebook_video_id']);
            } else {
                $notes[] = 'Facebook failed: '.($fbRes['error'] ?? 'Unknown error');
            }
        }

        if ($anyOk) {
            $telegram->notify('Antigravity Auto-Published', "\"{$upload->title}\"\n".implode("\n", $notes), 'success');
        }

        return response()->json([
            'ok' => $anyOk,
            'results' => $results,
            'upload' => $upload->fresh(),
        ], $anyOk ? 200 : 422);
    }

    public function socialAnalytics(
        Request $request,
        GoogleIntegrationService $google,
        FacebookIntegrationService $facebook,
        SocialAnalyticsStoreService $store,
    ): JsonResponse {
        $limit = max(1, min(30, (int) $request->query('limit', 15)));
        $yt = $google->getYouTubeAnalytics($limit);
        $fb = $facebook->getPageAnalytics($limit);

        // Save daily snapshot silently whenever refreshed (builds permanent date-by-date archive!)
        try {
            $store->recordDailySnapshot($limit);
        } catch (\Throwable) {
        }

        return response()->json([
            'ok' => true,
            'fetched_at' => now()->toIso8601String(),
            'youtube' => $yt,
            'facebook' => $fb,
            'total_records' => SocialMetricSnapshot::count(),
        ]);
    }

    public function socialAnalyticsHistory(Request $request, SocialAnalyticsStoreService $store): JsonResponse
    {
        $days = max(0, min(3650, (int) $request->query('days', 30)));
        $platform = $request->query('platform');
        $mediaId = $request->query('media_id');

        return response()->json($store->getHistory(
            $days,
            is_string($platform) ? $platform : null,
            is_string($mediaId) ? $mediaId : null
        ));
    }

    public function socialAnalyticsVideoDeep(
        string $platform,
        string $videoId,
        GoogleIntegrationService $google,
        FacebookIntegrationService $facebook,
        SocialAnalyticsStoreService $store,
    ): JsonResponse {
        $platform = strtolower($platform);
        $res = match ($platform) {
            'youtube' => $google->getYouTubeDeepAnalytics($videoId),
            'facebook' => $facebook->getVideoDeepInsights($videoId),
            default => ['ok' => false, 'error' => 'Unsupported platform.'],
        };

        if (! empty($res['ok'])) {
            try {
                $store->persistDeepMetrics($platform, $videoId, $res);
            } catch (\Throwable $e) {
                $res['warnings'] = array_merge($res['warnings'] ?? [], ['History save error: '.$e->getMessage()]);
            }
        }

        $history = SocialMetricSnapshot::query()
            ->where('platform', $platform)
            ->where('media_id', $videoId)
            ->orderByDesc('recorded_date')
            ->limit(60)
            ->get(['recorded_date', 'views', 'reach', 'likes', 'reactions', 'comments', 'shares', 'avg_watch_seconds', 'completion_rate', 'drop_off_label'])
            ->map(fn (SocialMetricSnapshot $r) => [
                'recorded_date' => $r->recorded_date?->toDateString(),
                'views' => $r->views,
                'reach' => $r->reach,
                'likes' => $r->likes,
                'reactions' => $r->reactions,
                'comments' => $r->comments,
                'shares' => $r->shares,
                'avg_watch_seconds' => $r->avg_watch_seconds,
                'completion_rate' => $r->completion_rate,
                'drop_off_label' => $r->drop_off_label,
            ])
            ->values();

        return response()->json([
            ...$res,
            'history' => $history,
        ], ! empty($res['ok']) ? 200 : 422);
    }

    public function antigravityVideoDeep(
        Request $request,
        string $platform,
        string $videoId,
        GoogleIntegrationService $google,
        FacebookIntegrationService $facebook,
        SocialAnalyticsStoreService $store,
    ): JsonResponse {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        return $this->socialAnalyticsVideoDeep($platform, $videoId, $google, $facebook, $store);
    }

    public function antigravityFacebookDiagnose(
        Request $request,
        FacebookIntegrationService $facebook,
    ): JsonResponse {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        $pageId = $facebook->getPageId();
        $token = $facebook->getPageAccessToken();
        if (! $pageId || ! $token) {
            return response()->json(['ok' => false, 'error' => 'Facebook not configured']);
        }

        $base = 'https://graph.facebook.com/v21.0';
        $probes = [
            'page' => ["{$base}/{$pageId}", ['fields' => 'id,name,followers_count,fan_count']],
            'page_insights_single' => ["{$base}/{$pageId}/insights", ['metric' => 'page_media_view', 'period' => 'day']],
            'page_insights_unique' => ["{$base}/{$pageId}/insights", ['metric' => 'page_total_media_view_unique', 'period' => 'day']],
            'page_insights_video_views' => ["{$base}/{$pageId}/insights", ['metric' => 'page_video_views', 'period' => 'day']],
            'page_insights_engagements' => ["{$base}/{$pageId}/insights", ['metric' => 'page_post_engagements', 'period' => 'day']],
            'page_insights_follows' => ["{$base}/{$pageId}/insights", ['metric' => 'page_daily_follows', 'period' => 'day']],
            'published_posts' => ["{$base}/{$pageId}/published_posts", ['fields' => 'id', 'limit' => 1]],
            'video_insights_test' => ["{$base}/1843012786792149/video_insights", ['metric' => 'total_video_views']],
            'reel_insights_test' => ["{$base}/1843012786792149/video_insights", ['metric' => 'fb_reels_total_plays']],
            'token_permissions' => ["{$base}/me/permissions", []],
        ];

        $out = [];
        foreach ($probes as $key => [$url, $params]) {
            try {
                $r = Http::withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(12)
                    ->get($url, [...$params, 'access_token' => $token]);
                $json = $r->json() ?? [];
                $out[$key] = [
                    'status' => $r->status(),
                    'ok' => $r->successful(),
                    'data_count' => isset($json['data']) && is_array($json['data']) ? count($json['data']) : null,
                    'sample_keys' => isset($json['data'][0]) && is_array($json['data'][0]) ? array_keys($json['data'][0]) : null,
                    'error_code' => $json['error']['code'] ?? null,
                    'error_message' => $json['error']['message'] ?? null,
                    'permissions' => $key === 'token_permissions' && isset($json['data']) ? $json['data'] : null,
                ];
            } catch (\Throwable $e) {
                $out[$key] = ['status' => 0, 'error_message' => $e->getMessage()];
            }
        }

        $tokenMeta = null;
        try {
            $dbg = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(10)
                ->get("{$base}/debug_token", [
                    'input_token' => $token,
                    'access_token' => $token,
                ]);
            if ($dbg->successful()) {
                $d = $dbg->json('data', []);
                $tokenMeta = [
                    'type' => $d['type'] ?? null,
                    'app_id' => $d['app_id'] ?? null,
                    'application' => $d['application'] ?? null,
                    'is_valid' => $d['is_valid'] ?? null,
                    'expires_at' => $d['expires_at'] ?? null,
                    'scopes' => $d['scopes'] ?? null,
                ];
            }
        } catch (\Throwable) {
        }

        return response()->json([
            'ok' => true,
            'page_id' => $pageId,
            'token_meta' => $tokenMeta,
            'probes' => $out,
        ]);
    }

    public function socialAnalyticsSnapshot(SocialAnalyticsStoreService $store): JsonResponse
    {
        return response()->json($store->recordDailySnapshot(30));
    }

    public function socialAnalyticsExport(Request $request): StreamedResponse
    {
        $platform = $request->query('platform');
        $query = SocialMetricSnapshot::query()->orderByDesc('recorded_date')->orderBy('platform')->orderByDesc('views');
        if (is_string($platform) && in_array($platform, ['youtube', 'facebook'], true)) {
            $query->where('platform', $platform);
        }

        $filename = 'deshibuzz_social_analytics_'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'wb');
            // UTF-8 BOM so Bengali titles render crisply inside Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Platform', 'Type', 'Media ID', 'Title', 'Published At', 'Views', 'Reach', 'Likes', 'Reactions', 'Comments', 'Shares', 'Subscribers/Followers', 'Avg Watch (sec)', 'Duration (sec)', 'Completion %', 'Drop-off Point', 'URL']);
            $query->chunk(200, function ($rows) use ($out): void {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->recorded_date?->toDateString(),
                        $r->platform,
                        $r->record_type,
                        $r->media_id,
                        $r->title,
                        $r->published_at?->toIso8601String(),
                        $r->views,
                        $r->reach,
                        $r->likes,
                        $r->reactions,
                        $r->comments,
                        $r->shares,
                        $r->subscribers,
                        $r->avg_watch_seconds,
                        $r->duration_seconds,
                        $r->completion_rate,
                        $r->drop_off_label,
                        $r->url,
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function antigravitySocialResearch(
        Request $request,
        SocialAnalyticsStoreService $store,
    ): JsonResponse {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        $days = max(0, min(3650, (int) $request->query('days', 30)));
        $platform = $request->query('platform');

        return response()->json($store->getHistory(
            $days,
            is_string($platform) ? $platform : null
        ));
    }

    public function socialCreatorDashboard(
        Request $request,
        GoogleIntegrationService $google,
        FacebookIntegrationService $facebook,
    ): JsonResponse {
        $days = max(7, min(90, (int) $request->query('days', 28)));

        return response()->json([
            'ok' => true,
            'days' => $days,
            'fetched_at' => now()->toIso8601String(),
            'youtube_studio' => $google->getYouTubeStudioDashboard($days),
            'facebook_creator' => $facebook->getCreatorDashboard($days),
        ]);
    }

    public function antigravityCreatorDashboard(
        Request $request,
        GoogleIntegrationService $google,
        FacebookIntegrationService $facebook,
    ): JsonResponse {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        $days = max(7, min(90, (int) $request->query('days', 28)));

        return response()->json([
            'ok' => true,
            'days' => $days,
            'fetched_at' => now()->toIso8601String(),
            'youtube_studio' => $google->getYouTubeStudioDashboard($days),
            'facebook_creator' => $facebook->getCreatorDashboard($days),
        ]);
    }

    public function antigravitySocialAnalytics(
        Request $request,
        GoogleIntegrationService $google,
        FacebookIntegrationService $facebook,
    ): JsonResponse {
        if (! $this->verifyAntigravityToken($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized bridge token'], 403);
        }

        $limit = max(1, min(30, (int) $request->query('limit', 15)));

        return response()->json([
            'ok' => true,
            'fetched_at' => now()->toIso8601String(),
            'youtube' => $google->getYouTubeAnalytics($limit),
            'facebook' => $facebook->getPageAnalytics($limit),
        ]);
    }
}
