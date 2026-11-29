<?php

namespace App\Http\Controllers;

use App\Models\AssistantMemory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', 'all');

        $q = AssistantMemory::query()->orderByDesc('is_pinned')->latest('id');
        if ($category !== '' && $category !== 'all') {
            $q->where('category', $category);
        }
        if ($query !== '') {
            $like = '%'.$query.'%';
            $q->where(function ($sub) use ($like) {
                $sub->where('title', 'like', $like)->orWhere('content', 'like', $like);
            });
        }

        return response()->json([
            'ok' => true,
            'memories' => $q->limit(100)->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['nullable', 'string', 'in:general,preference,project,client,credential_note'],
            'content' => ['required', 'string', 'max:10000'],
            'is_pinned' => ['nullable', 'boolean'],
        ]);

        $memory = AssistantMemory::create([
            'title' => trim($data['title']),
            'category' => $data['category'] ?? 'general',
            'content' => trim($data['content']),
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
        ]);

        return response()->json(['ok' => true, 'memory' => $memory]);
    }

    public function update(Request $request, AssistantMemory $memory): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:160'],
            'category' => ['sometimes', 'nullable', 'string', 'in:general,preference,project,client,credential_note'],
            'content' => ['sometimes', 'required', 'string', 'max:10000'],
            'is_pinned' => ['sometimes', 'boolean'],
        ]);

        $memory->update($data);

        return response()->json(['ok' => true, 'memory' => $memory->fresh()]);
    }

    public function togglePin(AssistantMemory $memory): JsonResponse
    {
        $memory->update(['is_pinned' => ! $memory->is_pinned]);

        return response()->json(['ok' => true, 'memory' => $memory->fresh()]);
    }

    public function destroy(AssistantMemory $memory): JsonResponse
    {
        $memory->delete();

        return response()->json(['ok' => true]);
    }
}
