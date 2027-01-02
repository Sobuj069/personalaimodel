<?php

namespace App\Http\Controllers;

use App\Models\BrainSource;
use App\Services\BrainKnowledgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BrainController extends Controller
{
    public function index(): JsonResponse
    {
        $sources = BrainSource::query()
            ->latest('id')
            ->get(['id', 'title', 'category', 'source_type', 'origin_ref', 'char_count', 'chunk_count', 'last_queried_at', 'created_at', 'updated_at']);

        $byCategory = $sources->groupBy('category')->map->count();
        $byType = $sources->groupBy('source_type')->map->count();

        return response()->json([
            'ok' => true,
            'stats' => [
                'total_sources' => $sources->count(),
                'total_chunks' => (int) $sources->sum('chunk_count'),
                'total_chars' => (int) $sources->sum('char_count'),
                'by_category' => $byCategory,
                'by_type' => $byType,
            ],
            'sources' => $sources,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function show(BrainSource $source): JsonResponse
    {
        $source->load('chunks:id,brain_source_id,chunk_index,content,char_count');

        return response()->json([
            'ok' => true,
            'source' => [
                'id' => $source->id,
                'title' => $source->title,
                'category' => $source->category,
                'source_type' => $source->source_type,
                'origin_ref' => $source->origin_ref,
                'char_count' => $source->char_count,
                'chunk_count' => $source->chunk_count,
                'last_queried_at' => $source->last_queried_at,
                'created_at' => $source->created_at,
                'chunks' => $source->chunks,
            ],
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function storeText(Request $request, BrainKnowledgeService $brain): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:40'],
            'content' => ['required', 'string', 'min:5'],
        ]);

        try {
            $source = $brain->ingestText(
                $data['title'],
                $data['content'],
                $data['category'] ?? 'general',
                'text',
            );
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'source' => $source->only(['id', 'title', 'category', 'source_type', 'char_count', 'chunk_count', 'created_at']),
            'message' => "Stored in Brain ({$source->chunk_count} searchable chunks created)!",
        ], 201);
    }

    public function storeFile(Request $request, BrainKnowledgeService $brain): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:15360'],
            'title' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:40'],
        ]);

        try {
            $source = $brain->ingestFile(
                $data['file'],
                $data['title'] ?? null,
                $data['category'] ?? 'document',
            );
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'source' => $source->only(['id', 'title', 'category', 'source_type', 'origin_ref', 'char_count', 'chunk_count', 'created_at']),
            'message' => "Indexed '{$source->title}' ({$source->chunk_count} searchable chunks)!",
        ], 201);
    }

    public function storeUrl(Request $request, BrainKnowledgeService $brain): JsonResponse
    {
        $data = $request->validate([
            'url' => ['required', 'url', 'max:500'],
            'title' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:40'],
        ]);

        try {
            $source = $brain->ingestUrl(
                $data['url'],
                $data['title'] ?? null,
                $data['category'] ?? 'web',
            );
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 422);
        }

        return response()->json([
            'ok' => true,
            'source' => $source->only(['id', 'title', 'category', 'source_type', 'origin_ref', 'char_count', 'chunk_count', 'created_at']),
            'message' => "Imported webpage '{$source->title}' ({$source->chunk_count} chunks)!",
        ], 201);
    }

    public function search(Request $request, BrainKnowledgeService $brain): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json(['ok' => true, 'query' => '', 'count' => 0, 'results' => []]);
        }

        $results = $brain->search($q, 8);

        return response()->json([
            'ok' => true,
            'query' => $q,
            'count' => count($results),
            'results' => $results,
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE);
    }

    public function destroy(BrainSource $source): JsonResponse
    {
        $title = $source->title;
        $source->delete();

        return response()->json([
            'ok' => true,
            'message' => "Removed '{$title}' and all its indexed chunks from Brain.",
        ]);
    }
}
