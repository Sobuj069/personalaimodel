<?php

namespace App\Http\Controllers;

use App\Models\DevTaskItem;
use App\Services\DevTaskService;
use App\Services\GeminiAgentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DevTaskController extends Controller
{
    public function sync(Request $request, DevTaskService $devTasks): JsonResponse
    {
        $includeCompleted = $request->boolean('include_completed', false);
        $statuses = ['pending', 'in_progress', 'on_hold', 'under_review'];
        if ($includeCompleted) {
            $statuses[] = 'completed';
        }

        $res = $devTasks->syncTasks($statuses, false);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function detail(int $externalId, DevTaskService $devTasks): JsonResponse
    {
        $res = $devTasks->fetchTaskDetail($externalId);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function updateStatus(int $externalId, Request $request, DevTaskService $devTasks): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'max:30'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $res = $devTasks->updateTaskStatus($externalId, $data['status'], $data['comment'] ?? null);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function comment(int $externalId, Request $request, DevTaskService $devTasks): JsonResponse
    {
        $data = $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        $res = $devTasks->postComment($externalId, $data['comment']);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function analyze(int $externalId, DevTaskService $devTasks, GeminiAgentService $gemini): JsonResponse
    {
        $detail = $devTasks->fetchTaskDetail($externalId);
        if (! $detail['ok']) {
            return response()->json($detail, 422);
        }

        $task = $detail['task'];
        $comments = is_array($task['comments'] ?? null) ? implode("\n", $task['comments']) : '';
        $prompt = <<<PROMPT
Analyze this Fast IT client development task and provide a concise, actionable step-by-step developer execution plan in Banglish (max 8 bullet points) so the developer can solve it quickly:

Task #{$task['external_id']}: {$task['title']}
Client: {$task['client_name']} ({$task['client_url']})
Type: {$task['task_type']} | Priority: {$task['priority']} | Status: {$task['status']}
Deadline: {$task['deadline_text']} ({$task['deadline_relative']})

Description & Problem Scope:
{$task['description']}

Discussion Notes:
{$comments}
PROMPT;

        $res = $gemini->generateText($prompt, 'You are Q.U.B.I.T., a senior Laravel/POS full-stack engineering assistant.');
        if (! $res['ok']) {
            return response()->json($res, 422);
        }

        $item = DevTaskItem::where('external_id', $externalId)->first();
        if ($item) {
            $item->update(['ai_solution_plan' => $res['text']]);
        }

        return response()->json([
            'ok' => true,
            'plan' => $res['text'],
            'task' => $item?->fresh(),
        ]);
    }
}
