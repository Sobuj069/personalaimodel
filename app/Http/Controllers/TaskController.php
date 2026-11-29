<?php

namespace App\Http\Controllers;

use App\Models\AssistantNotification;
use App\Models\AssistantTask;
use App\Services\TaskRunnerService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:4000'],
            'type' => ['nullable', 'in:general,reminder,email_check,email_reply,youtube_upload,antigravity_plan'],
            'priority' => ['nullable', 'in:low,normal,high'],
            'scheduled_at' => ['nullable', 'date'],
            'requires_approval' => ['nullable', 'boolean'],
        ]);

        $scheduledAt = ! empty($data['scheduled_at']) ? Carbon::parse($data['scheduled_at']) : null;
        $requiresApproval = (bool) ($data['requires_approval'] ?? false);

        $task = AssistantTask::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'type' => $data['type'] ?? 'general',
            'priority' => $data['priority'] ?? 'normal',
            'scheduled_at' => $scheduledAt,
            'requires_approval' => $requiresApproval,
            'status' => $requiresApproval ? 'awaiting_approval' : ($scheduledAt ? 'scheduled' : 'pending'),
        ]);

        return response()->json(['ok' => true, 'task' => $task]);
    }

    public function approve(AssistantTask $task, TaskRunnerService $runner): JsonResponse
    {
        $task->update([
            'requires_approval' => false,
            'approved_at' => now(),
            'status' => 'pending',
        ]);

        // Execute immediately if no future schedule
        if (! $task->scheduled_at || $task->scheduled_at->isPast()) {
            $ok = $runner->executeTask($task->fresh());

            return response()->json([
                'ok' => $ok,
                'task' => $task->fresh(),
                'message' => $ok ? 'Approved & executed successfully.' : 'Approved, but execution encountered an error (see log).',
            ]);
        }

        $task->update(['status' => 'scheduled']);

        return response()->json([
            'ok' => true,
            'task' => $task->fresh(),
            'message' => 'Approved & scheduled for '.$task->scheduled_at->toDateTimeString(),
        ]);
    }

    public function reject(AssistantTask $task): JsonResponse
    {
        $task->update([
            'status' => 'cancelled',
            'result_log' => 'Rejected by owner.',
        ]);

        return response()->json(['ok' => true, 'task' => $task->fresh()]);
    }

    public function runNow(AssistantTask $task, TaskRunnerService $runner): JsonResponse
    {
        $task->update(['requires_approval' => false, 'approved_at' => now()]);
        $ok = $runner->executeTask($task->fresh());

        return response()->json(['ok' => $ok, 'task' => $task->fresh()]);
    }

    public function runDue(TaskRunnerService $runner): JsonResponse
    {
        $summary = $runner->runDueTasks();

        return response()->json(['ok' => true, 'summary' => $summary]);
    }

    public function destroy(AssistantTask $task): JsonResponse
    {
        $task->delete();

        return response()->json(['ok' => true]);
    }

    public function markNotificationsRead(): JsonResponse
    {
        AssistantNotification::where('is_read', false)->update(['is_read' => true]);

        return response()->json(['ok' => true]);
    }
}
