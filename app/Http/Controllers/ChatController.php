<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Services\GeminiAgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ChatController extends Controller
{
    public function send(Request $request, GeminiAgentService $agent): JsonResponse
    {
        @set_time_limit(120);

        $data = $request->validate([
            'message' => ['required_without:attachment', 'nullable', 'string', 'max:6000'],
            'session_id' => ['nullable', 'string', 'max:64'],
            'include_audio' => ['nullable', 'boolean'],
            'mode' => ['nullable', 'string', 'in:auto,devtasks,search,gmail,calendar,briefing,antigravity,youtube,reminder,status'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,pdf,txt,md,csv,json,log,php,js,py,sql,html,css'],
        ]);

        $attachments = [];
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $originalName = $file->getClientOriginalName() ?: 'attachment';
            $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
            $safeBase = Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) ?: 'file';
            $filename = uniqid('att_', true).'_'.substr($safeBase, 0, 40).'.'.$ext;
            $storagePath = 'chat_attachments/'.$filename;
            $bytes = file_get_contents($file->getRealPath());

            if ($bytes !== false) {
                Storage::disk('local')->put($storagePath, $bytes);
                $attachments[] = [
                    'name' => $originalName,
                    'filename' => $filename,
                    'storage_path' => $storagePath,
                    'mime_type' => $file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream',
                    'size' => strlen($bytes),
                    'bytes' => $bytes,
                    'url' => route('api.chat.attachment', ['filename' => $filename]),
                ];
            }
        }

        $messageText = trim((string) ($data['message'] ?? ''));
        if ($messageText === '' && ! empty($attachments)) {
            $messageText = 'Analyze this attached file and summarize key points or issues.';
        }

        try {
            $result = $agent->chat(
                $messageText,
                $data['session_id'] ?? 'default',
                $data['mode'] ?? 'auto',
                $attachments
            );
        } catch (\Throwable $e) {
            Log::error('QUBIT ChatController::send exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile().':'.$e->getLine(),
            ]);

            return response()->json([
                'ok' => false,
                'error' => 'Neural Core Error: '.Str::limit($e->getMessage(), 180),
            ], 500);
        }

        // Bundle instant Bangla female audio right inside /api/chat for ZERO-DELAY playback when text appears!
        if (! empty($result['ok']) && $request->boolean('include_audio', false) && ! empty($result['reply'])) {
            try {
                $tts = $agent->synthesizeSpeech($result['reply']);
                if (! empty($tts['ok']) && ! empty($tts['audio_base64'])) {
                    $result['audio_base64'] = $tts['audio_base64'];
                    $result['audio_mime'] = $tts['mime_type'] ?? 'audio/mpeg';
                    $result['audio_voice'] = $tts['voice'] ?? 'Qubit Bangla Female';
                    $result['audio_is_fallback'] = (bool) ($tts['is_fallback'] ?? false);
                    $result['spoken_text'] = $tts['spoken_text'] ?? $result['reply'];
                }
            } catch (\Throwable $e) {
                Log::warning('QUBIT bundled TTS failed; returning text reply anyway', ['error' => $e->getMessage()]);
            }
        }

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function clear(Request $request): JsonResponse
    {
        $sessionId = $request->input('session_id', 'default');
        ChatMessage::where('session_id', $sessionId)->delete();

        return response()->json(['ok' => true]);
    }

    public function tts(Request $request, GeminiAgentService $agent): JsonResponse
    {
        @set_time_limit(60);

        $data = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
            'voice' => ['nullable', 'string', 'max:40'],
        ]);

        $res = $agent->synthesizeSpeech($data['text'], $data['voice'] ?? null);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function stt(Request $request, GeminiAgentService $agent): JsonResponse
    {
        @set_time_limit(60);

        $request->validate([
            'audio' => ['required', 'file', 'max:15360'],
        ]);

        $file = $request->file('audio');
        $bytes = file_get_contents($file->getRealPath());
        $mime = $file->getClientMimeType() ?: 'audio/webm';

        $res = $agent->transcribeAudio(base64_encode($bytes), $mime);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function attachment(string $filename): BinaryFileResponse
    {
        $safe = basename($filename);
        $path = 'chat_attachments/'.$safe;
        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return response()->file(Storage::disk('local')->path($path));
    }
}
