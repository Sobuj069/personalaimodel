<?php

namespace App\Services;

use App\Models\AssistantMemory;
use App\Models\AssistantSetting;
use App\Models\AssistantTask;
use App\Models\DevTaskItem;
use App\Models\EmailItem;
use App\Models\YoutubeUpload;

class BriefingService
{
    public function __construct(
        private GoogleIntegrationService $google,
        private DevTaskService $devTasks,
        private TelegramService $telegram,
    ) {}

    /**
     * Gather live data across DevTasks, Calendar, Gmail, Tasks, and YouTube to build today's briefing.
     *
     * @return array<string, mixed>
     */
    public function build(bool $refreshExternal = true): array
    {
        $rawOwner = trim((string) AssistantSetting::getValue('owner_name', 'সবুজ'));
        $ownerName = ($rawOwner === '' || in_array(strtolower($rawOwner), ['boss', 'owner'], true)) ? 'সবুজ' : $rawOwner;
        $todayLabel = now()->format('l, d M Y (h:i A)');

        if ($refreshExternal && $this->devTasks->isConfigured()) {
            try {
                $this->devTasks->syncTasks(['pending', 'in_progress', 'on_hold', 'under_review'], false);
            } catch (\Throwable) {
                // Keep existing local snapshot if portal is temporarily unreachable
            }
        }

        if ($refreshExternal && $this->google->isConnected()) {
            try {
                $this->google->syncGmailInbox(10);
            } catch (\Throwable) {
                // Keep existing local email items
            }
        }

        $calendarEvents = [];
        $calendarNote = null;
        if ($this->google->isConnected()) {
            $calRes = $this->google->listCalendarEvents(2, 10);
            if ($calRes['ok']) {
                $calendarEvents = $calRes['events'] ?? [];
            } else {
                $calendarNote = $calRes['error'] ?? null;
            }
        }

        $activeDevTasks = DevTaskItem::query()
            ->whereIn('status', ['pending', 'in_progress', 'on_hold', 'under_review'])
            ->orderByDesc('external_id')
            ->limit(10)
            ->get();

        $pendingTasks = AssistantTask::query()
            ->whereIn('status', ['pending', 'scheduled', 'awaiting_approval'])
            ->orderBy('scheduled_at')
            ->limit(10)
            ->get();

        $unreadEmails = EmailItem::query()
            ->whereIn('status', ['unread', 'summarized', 'draft_ready'])
            ->orderByDesc('received_at')
            ->limit(8)
            ->get();

        $youtubeQueue = YoutubeUpload::query()
            ->whereIn('status', ['draft', 'scheduled'])
            ->orderBy('scheduled_at')
            ->limit(5)
            ->get();

        $pinnedMemoriesCount = AssistantMemory::where('is_pinned', true)->count();

        $lines = [];
        $lines[] = "Assalamu Alaikum {$ownerName}! Ajker Q.U.B.I.T. Daily Briefing ({$todayLabel}):";
        $lines[] = '';

        // 1. Calendar
        if (! empty($calendarEvents)) {
            $lines[] = '📅 Calendar (Next 48h):';
            foreach ($calendarEvents as $ev) {
                $loc = ! empty($ev['location']) ? " @ {$ev['location']}" : '';
                $lines[] = "• {$ev['summary']} — {$ev['start_formatted']}{$loc}";
            }
            $lines[] = '';
        } elseif ($calendarNote) {
            $lines[] = "📅 Calendar: {$calendarNote}";
            $lines[] = '';
        }

        // 2. DevTasks
        $lines[] = "⌘ Active DevTasks ({$activeDevTasks->count()}):";
        if ($activeDevTasks->isEmpty()) {
            $lines[] = '• Kono active DevTask nei.';
        } else {
            foreach ($activeDevTasks->take(6) as $dt) {
                $dl = $dt->deadline_relative ?: $dt->deadline_text ?: 'No deadline';
                $client = $dt->client_name ? " [{$dt->client_name}]" : '';
                $lines[] = "• #{$dt->external_id} {$dt->title}{$client} — {$dt->status} ({$dl})";
            }
        }
        $lines[] = '';

        // 3. Unread Emails
        $lines[] = "✉ Unread Emails ({$unreadEmails->count()}):";
        if ($unreadEmails->isEmpty()) {
            $lines[] = '• Inbox clear, notun unread email nei.';
        } else {
            foreach ($unreadEmails->take(5) as $mail) {
                $sender = $mail->from_name ?: $mail->from_email;
                $lines[] = "• {$sender}: {$mail->subject}";
            }
        }
        $lines[] = '';

        // 4. Tasks & Approvals
        $awaitingCount = $pendingTasks->where('status', 'awaiting_approval')->count();
        $lines[] = "⚡ Tasks & Reminders ({$pendingTasks->count()}, Approval waiting: {$awaitingCount}):";
        if ($pendingTasks->isEmpty()) {
            $lines[] = '• Kono pending task/reminder nei.';
        } else {
            foreach ($pendingTasks->take(5) as $task) {
                $when = $task->scheduled_at ? $task->scheduled_at->format('d M h:i A') : $task->status;
                $lines[] = "• {$task->title} ({$when})";
            }
        }

        if ($youtubeQueue->isNotEmpty()) {
            $lines[] = '';
            $lines[] = "▶ YouTube Queue ({$youtubeQueue->count()}):";
            foreach ($youtubeQueue as $yt) {
                $when = $yt->scheduled_at ? $yt->scheduled_at->format('d M h:i A') : $yt->status;
                $lines[] = "• {$yt->title} ({$when})";
            }
        }

        $text = trim(implode("\n", $lines));

        return [
            'ok' => true,
            'generated_at' => now()->toIso8601String(),
            'summary_text' => $text,
            'counts' => [
                'calendar_events' => count($calendarEvents),
                'active_devtasks' => $activeDevTasks->count(),
                'unread_emails' => $unreadEmails->count(),
                'pending_tasks' => $pendingTasks->count(),
                'awaiting_approval' => $awaitingCount,
                'youtube_queue' => $youtubeQueue->count(),
                'pinned_memories' => $pinnedMemoriesCount,
            ],
            'calendar_events' => $calendarEvents,
        ];
    }

    /**
     * Build and send today's Daily Briefing via Telegram + Dashboard notification.
     *
     * @return array<string, mixed>
     */
    public function sendBriefing(bool $refreshExternal = true): array
    {
        $briefing = $this->build($refreshExternal);
        $notification = $this->telegram->notify(
            'Q.U.B.I.T. Daily Morning Briefing',
            $briefing['summary_text'],
            'info'
        );

        AssistantSetting::setValue('briefing_last_sent_date', now()->toDateString());

        return [
            'ok' => true,
            'notification_id' => $notification->id,
            'telegram_sent' => $this->telegram->isConfigured(),
            'briefing' => $briefing,
        ];
    }
}
