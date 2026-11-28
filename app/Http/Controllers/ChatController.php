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
}
