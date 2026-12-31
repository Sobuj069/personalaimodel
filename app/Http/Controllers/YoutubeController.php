<?php

namespace App\Http\Controllers;

use App\Models\YoutubeUpload;
use App\Services\FacebookIntegrationService;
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
            'facebook_caption' => ['nullable', 'string', 'max:5000'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'privacy_status' => ['required', 'in:private,unlisted,public'],
            'video_source' => ['required', 'in:local,google_drive'],
            'drive_file_id' => ['nullable', 'string', 'max:200'],
            'scheduled_at' => ['nullable', 'date'],
            'video_file' => ['nullable', 'file', 'max:512000'],
            'thumbnail_file' => ['nullable', 'image', 'max:5120'],
            'platforms' => ['nullable', 'array'],
            'platforms.*' => ['in:youtube,facebook'],
        ]);

        $videoPath = null;
        if ($request->hasFile('video_file')) {
            $videoPath = $request->file('video_file')->store('youtube_uploads', 'local');
        }

        $thumbnailPath = null;
        if ($request->hasFile('thumbnail_file')) {
            $thumbnailPath = $request->file('thumbnail_file')->store('youtube_thumbnails', 'local');
        }

        $platforms = collect($data['platforms'] ?? ['youtube'])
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
        $initialStatus = $scheduledAt ? 'scheduled' : 'draft';

        $upload = YoutubeUpload::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? '',
            'facebook_caption' => $data['facebook_caption'] ?? null,
            'tags' => $tags,
            'privacy_status' => $data['privacy_status'],
            'platforms' => $platforms,
            'video_source' => $data['video_source'],
            'video_path' => $videoPath,
            'thumbnail_path' => $thumbnailPath,
            'drive_file_id' => $data['drive_file_id'] ?? null,
            'scheduled_at' => $scheduledAt,
            'status' => in_array('youtube', $platforms, true) ? $initialStatus : 'skipped',
            'facebook_status' => in_array('facebook', $platforms, true) ? $initialStatus : 'skipped',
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

    public function publishNow(
        YoutubeUpload $upload,
        GoogleIntegrationService $google,
        FacebookIntegrationService $facebook,
        TelegramService $telegram,
    ): JsonResponse {
        $platforms = $upload->targetPlatforms();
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
            $telegram->notify('Social Video Published', "\"{$upload->title}\"\n".implode("\n", $notes), 'success');
        }

        return response()->json([
            'ok' => $anyOk,
            'result' => $results['youtube'] ?? $results['facebook'] ?? ['ok' => false],
            'results' => $results,
            'upload' => $upload->fresh(),
        ], $anyOk ? 200 : 422);
    }

    public function destroy(YoutubeUpload $upload): JsonResponse
    {
        $upload->delete();

        return response()->json(['ok' => true]);
    }
}
