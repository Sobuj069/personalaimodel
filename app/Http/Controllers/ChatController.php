<?php

namespace App\Http\Controllers;

use App\Models\ChatMessage;
use App\Services\GeminiAgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function send(Request $request, GeminiAgentService $agent): JsonResponse
    {
        @set_time_limit(120);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:6000'],
            'session_id' => ['nullable', 'string', 'max:64'],
        ]);

        $result = $agent->chat($data['message'], $data['session_id'] ?? 'default');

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
}
