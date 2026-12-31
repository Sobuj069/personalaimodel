<?php

namespace App\Services;

use App\Models\AssistantSetting;
use App\Models\AssistantTask;
use App\Models\EmailItem;
use App\Models\YoutubeUpload;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class TaskRunnerService
{
    public function __construct(
        private GoogleIntegrationService $google,
        private FacebookIntegrationService $facebook,
        private TelegramService $telegram,
        private DevTaskService $devTasks,
    ) {}

    public function runDueTasks(): array
    {
        $summary = [
            'tasks_processed' => 0,
            'tasks_completed' => 0,
            'tasks_failed' => 0,
            'youtube_processed' => 0,
        ];

        $dueTasks = AssistantTask::query()
            ->whereIn('status', ['pending', 'scheduled'])
            ->where('type', '!=', 'antigravity_plan')
            ->where('requires_approval', false)
            ->where(function ($q) {
                $q->whereNull('scheduled_at')
                    ->orWhere('scheduled_at', '<=', now());
            })
            ->orderBy('scheduled_at')
            ->limit(20)
            ->get();

        foreach ($dueTasks as $task) {
            $summary['tasks_processed']++;
            $ok = $this->executeTask($task);
            if ($ok) {
                $summary['tasks_completed']++;
            } else {
                $summary['tasks_failed']++;
            }
        }

        // Also execute standalone scheduled YouTube & Facebook uploads
        $dueUploads = YoutubeUpload::query()
            ->where(function ($q): void {
                $q->where('status', 'scheduled')->orWhere('facebook_status', 'scheduled');
            })
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->limit(5)
            ->get();

        foreach ($dueUploads as $upload) {
            $summary['youtube_processed']++;
            $platforms = $upload->targetPlatforms();

            if (in_array('youtube', $platforms, true) && $upload->status === 'scheduled') {
                $res = $this->google->uploadVideoToYouTube($upload);
                if ($res['ok']) {
                    $this->telegram->notify(
                        'YouTube Video Uploaded',
                        "\"{$upload->title}\" uploaded successfully: ".($res['url'] ?? $res['youtube_video_id']),
                        'success'
                    );
                } else {
                    $this->telegram->notify(
                        'YouTube Upload Failed',
                        "\"{$upload->title}\" failed: ".($res['error'] ?? 'Unknown error'),
                        'warning'
                    );
                }
            }

            if (in_array('facebook', $platforms, true) && $upload->facebook_status === 'scheduled') {
                $fbRes = $this->facebook->uploadVideoToPage($upload);
                if ($fbRes['ok']) {
                    $this->telegram->notify(
                        'Facebook Video Uploaded',
                        "\"{$upload->title}\" uploaded to Facebook: ".($fbRes['url'] ?? $fbRes['facebook_video_id']),
                        'success'
                    );
                } else {
                    $this->telegram->notify(
                        'Facebook Upload Failed',
                        "\"{$upload->title}\" failed: ".($fbRes['error'] ?? 'Unknown error'),
                        'warning'
                    );
                }
            }
        }

        // Auto-sync DevTask portal every 15 minutes and notify Telegram on new assigned tasks
        if ($this->devTasks->isConfigured() && ! Cache::has('devtask_auto_sync_lock')) {
            Cache::put('devtask_auto_sync_lock', true, now()->addMinutes(15));
            $dtRes = $this->devTasks->syncTasks(['pending', 'in_progress', 'on_hold', 'under_review'], true);
            $summary['devtask_synced'] = $dtRes['synced_count'] ?? 0;
            $summary['devtask_new'] = $dtRes['new_count'] ?? 0;
        }

        // Auto-snapshot YouTube & Facebook analytics once per day for permanent historical research
        $todaySnap = now()->toDateString();
        if (AssistantSetting::getValue('social_snapshot_last_date', '') !== $todaySnap) {
            try {
                app(SocialAnalyticsStoreService::class)->recordDailySnapshot(25);
                AssistantSetting::setValue('social_snapshot_last_date', $todaySnap);
                $summary['social_snapshot_saved'] = true;
            } catch (\Throwable $e) {
                Log::warning('Daily social analytics snapshot failed', ['error' => $e->getMessage()]);
            }
        }

        // Daily Morning Briefing auto-dispatch
        $summary['briefing_sent'] = false;
        if (AssistantSetting::getValue('briefing_enabled', '0') === '1') {
            $targetTime = (string) AssistantSetting::getValue('briefing_time', '09:00');
            $today = now()->toDateString();
            $lastSent = (string) AssistantSetting::getValue('briefing_last_sent_date', '');
            if ($lastSent !== $today && now()->format('H:i') >= $targetTime) {
                try {
                    app(BriefingService::class)->sendBriefing(true);
                    $summary['briefing_sent'] = true;
                } catch (\Throwable $e) {
                    Log::warning('Auto daily briefing failed', ['error' => $e->getMessage()]);
                }
            }
        }

        // Upcoming Google Calendar meeting reminders (polled every 5 minutes)
        $summary['calendar_reminded'] = 0;
        if ($this->google->isConnected() && ! Cache::has('calendar_reminder_poll_lock')) {
            Cache::put('calendar_reminder_poll_lock', true, now()->addMinutes(5));
            try {
                $cal = $this->google->listCalendarEvents(1, 15);
                if (! empty($cal['ok']) && ! empty($cal['events'])) {
                    foreach ($cal['events'] as $event) {
                        if (! empty($event['all_day']) || empty($event['start']) || empty($event['id'])) {
                            continue;
                        }
                        $start = Carbon::parse($event['start']);
                        $minutesUntil = now()->diffInMinutes($start, false);
                        $cacheKey = 'calendar_reminded_'.$event['id'];
                        if ($minutesUntil >= 0 && $minutesUntil <= 20 && ! Cache::has($cacheKey)) {
                            Cache::put($cacheKey, true, now()->addHours(12));
                            $loc = ! empty($event['location']) ? "\nLocation: {$event['location']}" : '';
                            $this->telegram->notify(
                                "Upcoming Meeting in {$minutesUntil} min: {$event['summary']}",
                                "Starts at {$event['start_formatted']}{$loc}",
                                'action_required'
                            );
                            $summary['calendar_reminded']++;
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Calendar reminder check failed', ['error' => $e->getMessage()]);
            }
        }

        return $summary;
    }

    public function executeTask(AssistantTask $task): bool
    {
        if ($task->requires_approval && ! $task->approved_at) {
            $task->update(['status' => 'awaiting_approval']);

            return false;
        }

        $task->update(['status' => 'running']);

        try {
            $payload = $task->payload ?? [];
            $log = '';

            switch ($task->type) {
                case 'email_check':
                    $res = $this->google->syncGmailInbox((int) ($payload['limit'] ?? 10));
                    if (! $res['ok']) {
                        throw new \RuntimeException($res['error'] ?? 'Email sync failed');
                    }
                    $log = "Synced {$res['synced']} new unread email(s) out of {$res['total_unread']} unread.";
                    if ($res['synced'] > 0) {
                        $this->telegram->notify('New Emails Synced', $log, 'info', $task->id);
                    }
                    break;

                case 'email_reply':
                    $emailId = $payload['email_id'] ?? null;
                    $replyBody = $payload['reply_body'] ?? '';
                    $email = $emailId ? EmailItem::find($emailId) : null;
                    if (! $email || trim($replyBody) === '') {
                        throw new \RuntimeException('Email item or reply content missing.');
                    }
                    $res = $this->google->sendEmailReply($email, $replyBody);
                    if (! $res['ok']) {
                        throw new \RuntimeException($res['error'] ?? 'Reply send failed');
                    }
                    $log = ! empty($res['simulated'])
                        ? "Simulated reply sent to {$email->from_email}."
                        : "Reply sent to {$email->from_email} (Message ID: ".($res['message_id'] ?? 'ok').').';
                    $this->telegram->notify('Email Reply Sent', $log, 'success', $task->id);
                    break;

                case 'youtube_upload':
                    $uploadId = $payload['youtube_upload_id'] ?? null;
                    $upload = $uploadId ? YoutubeUpload::find($uploadId) : null;
                    if (! $upload) {
                        throw new \RuntimeException('Linked YouTube upload record not found.');
                    }
                    $res = $this->google->uploadVideoToYouTube($upload);
                    if (! $res['ok']) {
                        throw new \RuntimeException($res['error'] ?? 'YouTube upload failed');
                    }
                    $log = 'Uploaded to YouTube: '.($res['url'] ?? $res['youtube_video_id']);
                    $this->telegram->notify('YouTube Video Uploaded', "\"{$upload->title}\" -> {$log}", 'success', $task->id);
                    break;

                case 'reminder':
                default:
                    $msg = $task->description ?: $task->title;
                    $this->telegram->notify("Task Reminder: {$task->title}", $msg, 'info', $task->id);
                    $log = "Executed & notified owner: {$msg}";
                    break;
            }

            $task->update([
                'status' => 'completed',
                'executed_at' => now(),
                'result_log' => $log,
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::error('Assistant task failed', ['task_id' => $task->id, 'error' => $e->getMessage()]);
            $task->update([
                'status' => 'failed',
                'executed_at' => now(),
                'result_log' => $e->getMessage(),
            ]);
            $this->telegram->notify("Task Failed: {$task->title}", $e->getMessage(), 'warning', $task->id);

            return false;
        }
    }
}
