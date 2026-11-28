<?php

namespace App\Http\Controllers;

use App\Models\YoutubeUpload;
use App\Services\GeminiAgentService;
use App\Services\GoogleIntegrationService;
use App\Services\TelegramService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class YoutubeController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:5000'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'privacy_status' => ['required', 'in:private,unlisted,public'],
            'video_source' => ['required', 'in:local,google_drive'],
            'drive_file_id' => ['nullable', 'string', 'max:200'],
            'scheduled_at' => ['nullable', 'date'],
            'video_file' => ['nullable', 'file', 'max:512000'],
        ]);

        $videoPath = null;
        if ($request->hasFile('video_file')) {
            $videoPath = $request->file('video_file')->store('youtube_uploads', 'local');
        }

        $tags = collect(explode(',', (string) ($data['tags'] ?? '')))
            ->map(fn ($t) => trim($t))
            ->filter()
            ->values()
            ->all();

        $scheduledAt = ! empty($data['scheduled_at']) ? Carbon::parse($data['scheduled_at']) : null;

        $upload = YoutubeUpload::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'tags' => $tags,
            'privacy_status' => $data['privacy_status'],
            'video_source' => $data['video_source'],
            'video_path' => $videoPath,
            'drive_file_id' => $data['drive_file_id'] ?? null,
            'scheduled_at' => $scheduledAt,
            'status' => $scheduledAt ? 'scheduled' : 'draft',
        ]);

        return response()->json(['ok' => true, 'upload' => $upload]);
    }

    public function generateSeo(Request $request, GeminiAgentService $gemini): JsonResponse
    {
        $data = $request->validate([
            'topic' => ['required', 'string', 'max:500'],
            'language' => ['nullable', 'string', 'max:40'],
        ]);

        $lang = $data['language'] ?? 'Banglish / English';
        $prompt = <<<PROMPT
Generate high-CTR YouTube SEO metadata for a video about: "{$data['topic']}".
Language preference: {$lang}.
Return STRICT JSON (no markdown fences) with keys:
- "title": catchy title under 90 characters
- "description": engaging 2-paragraph description with hashtags
- "tags": array of 8-12 relevant SEO keywords
PROMPT;

        $res = $gemini->generateText($prompt, 'You are a YouTube growth & SEO strategist. Return valid JSON only.');
        if (! $res['ok']) {
            return response()->json($res, 422);
        }

        $clean = preg_replace('/^```json|```$/m', '', trim($res['text']));
        $decoded = json_decode(trim((string) $clean), true);

        if (! is_array($decoded)) {
            return response()->json(['ok' => false, 'error' => 'Could not parse AI SEO metadata. Try again.'], 422);
        }

        return response()->json(['ok' => true, 'seo' => $decoded]);
    }

    public function publishNow(YoutubeUpload $upload, GoogleIntegrationService $google, TelegramService $telegram): JsonResponse
    {
        $res = $google->uploadVideoToYouTube($upload);
        if ($res['ok']) {
            $telegram->notify('YouTube Video Published', "\"{$upload->title}\" uploaded: ".($res['url'] ?? ''), 'success');
        }

        return response()->json([
            'ok' => $res['ok'],
            'result' => $res,
            'upload' => $upload->fresh(),
        ], $res['ok'] ? 200 : 422);
    }

    public function destroy(YoutubeUpload $upload): JsonResponse
    {
        $upload->delete();

        return response()->json(['ok' => true]);
    }
}
