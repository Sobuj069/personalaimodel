<?php

namespace App\Http\Controllers;

use App\Models\AssistantMemory;
use App\Models\KnownFace;
use App\Services\VisionScannerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VisionController extends Controller
{
    public function listFaces(): JsonResponse
    {
        $faces = KnownFace::query()
            ->orderByDesc('last_seen_at')
            ->latest('id')
            ->get();

        return response()->json([
            'ok' => true,
            'faces' => $faces,
        ]);
    }

    public function storeFace(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'relation' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'descriptor' => ['required', 'array', 'size:128'],
            'descriptor.*' => ['numeric'],
            'avatar_base64' => ['nullable', 'string', 'max:150000'],
        ]);

        $face = KnownFace::create([
            'name' => trim($data['name']),
            'relation' => isset($data['relation']) ? trim($data['relation']) : null,
            'notes' => isset($data['notes']) ? trim($data['notes']) : null,
            'descriptor' => array_map('floatval', $data['descriptor']),
            'avatar_base64' => $data['avatar_base64'] ?? null,
        ]);

        return response()->json([
            'ok' => true,
            'face' => $face,
            'message' => "{$face->name} enrolled into Q.U.B.I.T. Face ID Vault!",
        ], 201);
    }

    public function markSeen(KnownFace $face): JsonResponse
    {
        $face->update(['last_seen_at' => now()]);

        return response()->json(['ok' => true, 'face' => $face]);
    }

    public function destroyFace(KnownFace $face): JsonResponse
    {
        $name = $face->name;
        $face->delete();

        return response()->json([
            'ok' => true,
            'message' => "{$name} removed from Face ID Vault.",
        ]);
    }

    public function scan(Request $request, VisionScannerService $scanner): JsonResponse
    {
        @set_time_limit(90);

        $data = $request->validate([
            'image' => ['required_without:image_base64', 'nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp'],
            'image_base64' => ['required_without:image', 'nullable', 'string'],
            'mode' => ['nullable', 'string', 'in:auto,object,landmark,card'],
            'prompt' => ['nullable', 'string', 'max:500'],
        ]);

        $bytes = null;
        $mime = 'image/jpeg';

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $bytes = file_get_contents($file->getRealPath());
            $mime = $file->getMimeType() ?: 'image/jpeg';
        } elseif (! empty($data['image_base64'])) {
            $raw = $data['image_base64'];
            if (preg_match('/^data:(image\/[a-zA-Z0-9.+-]+);base64,(.+)$/s', $raw, $m)) {
                $mime = $m[1];
                $raw = $m[2];
            }
            $decoded = base64_decode($raw, true);
            if ($decoded !== false) {
                $bytes = $decoded;
            }
        }

        if (! is_string($bytes) || $bytes === '') {
            return response()->json(['ok' => false, 'error' => 'Invalid or empty image data.'], 422);
        }

        $res = $scanner->scan(
            $bytes,
            $mime,
            (string) ($data['mode'] ?? 'auto'),
            (string) ($data['prompt'] ?? '')
        );

        return response()->json($res, ! empty($res['ok']) ? 200 : 422);
    }

    public function saveCardToMemory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'content' => ['required', 'string', 'max:4000'],
        ]);

        $memory = AssistantMemory::create([
            'title' => trim($data['title']),
            'category' => 'contact',
            'content' => trim($data['content']),
            'is_pinned' => false,
        ]);

        return response()->json([
            'ok' => true,
            'memory' => $memory,
            'message' => 'Contact saved to Memory Vault!',
        ], 201);
    }
}
