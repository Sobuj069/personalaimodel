<?php

namespace App\Services;

use App\Models\AssistantSetting;
use App\Models\DevTaskItem;
use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Support\Facades\Log;

class DevTaskService
{
    public const VALID_STATUSES = [
        'pending' => 'Pending',
        'in_progress' => 'In Progress',
        'on_hold' => 'On Hold',
        'under_review' => 'Under Review',
        'completed' => 'Completed',
    ];

    public function __construct(
        private TelegramService $telegram,
    ) {}

    public function getUrl(): string
    {
        return rtrim((string) AssistantSetting::getValue('devtask_url', config('services.devtask.url', 'https://devtask.fastit.com.bd')), '/');
    }

    public function getEmail(): ?string
    {
        return AssistantSetting::getValue('devtask_email', config('services.devtask.email'));
    }

    public function getPassword(): ?string
    {
        return AssistantSetting::getValue('devtask_password', config('services.devtask.password'));
    }

    public function isConfigured(): bool
    {
        return ! empty($this->getUrl()) && ! empty($this->getEmail()) && ! empty($this->getPassword());
    }

    private function createAuthenticatedClient(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'error' => 'DevTask credentials are not configured. Set them in System Config or .env.'];
        }

        $jar = new CookieJar();
        $client = new Client([
            'base_uri' => $this->getUrl(),
            'cookies' => $jar,
            'http_errors' => false,
            'timeout' => 25,
            'connect_timeout' => 10,
            'force_ip_resolve' => 'v4',
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) QubitAI/1.0',
                'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            ],
        ]);

        try {
            $loginPage = $client->get('/login');
            $html = (string) $loginPage->getBody();

            if ($loginPage->getStatusCode() >= 400) {
                return ['ok' => false, 'error' => 'DevTask portal returned HTTP '.$loginPage->getStatusCode()];
            }

            if (preg_match('/captcha|turnstile|recaptcha|hcaptcha|cf-challenge/i', $html)) {
                return ['ok' => false, 'error' => 'DevTask login page requires a CAPTCHA verification.'];
            }

            preg_match('/name="_token"[^>]*value="([^"]+)"/i', $html, $tm);
            $csrf = $tm[1] ?? '';

            $res = $client->post('/login', [
                'form_params' => [
                    '_token' => $csrf,
                    'email' => $this->getEmail(),
                    'password' => $this->getPassword(),
                ],
                'allow_redirects' => ['track_redirects' => true],
            ]);

            $history = $res->getHeader('X-Guzzle-Redirect-History');
            $lastUrl = end($history) ?: '';
            $body = (string) $res->getBody();

            if (str_contains($lastUrl, '/login') || str_contains($body, 'name="password"') && str_contains($body, 'Sign In')) {
                return ['ok' => false, 'error' => 'DevTask login failed. Check your DevTask email & password.'];
            }

            return ['ok' => true, 'client' => $client];
        } catch (\Throwable $e) {
            Log::warning('DevTask auth failed', ['error' => $e->getMessage()]);

            return ['ok' => false, 'error' => 'DevTask connection error: '.$e->getMessage()];
        }
    }

    /**
     * Sync tasks across requested status tabs from devtask.fastit.com.bd and alert on new/urgent tasks.
     */
    public function syncTasks(array $statuses = ['pending', 'in_progress', 'on_hold', 'under_review'], bool $sendAlerts = false): array
    {
        $auth = $this->createAuthenticatedClient();
        if (! $auth['ok']) {
            return $auth;
        }

        /** @var Client $client */
        $client = $auth['client'];
        $tabCounts = [];
        $syncedIds = [];
        $newTasks = [];
        $hadExisting = DevTaskItem::count() > 0;

        try {
            foreach ($statuses as $statusKey) {
                $resp = $client->get('/tasks', ['query' => ['status' => $statusKey]]);
                $html = (string) $resp->getBody();

                if (empty($tabCounts)) {
                    $tabCounts = $this->parseTabCounts($html);
                }

                $rows = $this->parseTaskRows($html, $statusKey);
                foreach ($rows as $row) {
                    $syncedIds[] = $row['external_id'];
                    $existing = DevTaskItem::where('external_id', $row['external_id'])->first();

                    $item = DevTaskItem::updateOrCreate(
                        ['external_id' => $row['external_id']],
                        array_merge($row, [
                            'last_synced_at' => now(),
                            'notified_new' => $existing ? $existing->notified_new : ! $hadExisting,
                        ])
                    );

                    if (! $existing && $hadExisting) {
                        $newTasks[] = $item;
                    }
                }
            }

            if (! empty($tabCounts)) {
                AssistantSetting::setValue('devtask_tab_counts', json_encode($tabCounts));
            }
            AssistantSetting::setValue('devtask_last_sync', now()->toIso8601String());

            // Send Telegram notifications for newly assigned tasks during scheduled/auto sync
            if ($sendAlerts && ! empty($newTasks)) {
                foreach ($newTasks as $nt) {
                    $this->telegram->notify(
                        "New DevTask Assigned (#{$nt->external_id})",
                        "{$nt->title}\nClient: ".($nt->client_name ?: 'N/A')."\nPriority: ".($nt->priority ?: 'Normal')."\nDeadline: ".($nt->deadline_text ?: 'N/A').' ('.($nt->deadline_relative ?: '').')',
                        'action_required'
                    );
                    $nt->update(['notified_new' => true]);
                }
            }

            return [
                'ok' => true,
                'synced_count' => count(array_unique($syncedIds)),
                'new_count' => count($newTasks),
                'tab_counts' => $tabCounts,
            ];
        } catch (\Throwable $e) {
            Log::warning('DevTask sync error', ['error' => $e->getMessage()]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Fetch full task scope, problem details, client info, and discussion comments for a specific task ID.
     */
    public function fetchTaskDetail(int $externalId): array
    {
        $auth = $this->createAuthenticatedClient();
        if (! $auth['ok']) {
            return $auth;
        }

        /** @var Client $client */
        $client = $auth['client'];

        try {
            $resp = $client->get("/tasks/{$externalId}");
            if ($resp->getStatusCode() >= 400) {
                return ['ok' => false, 'error' => "Task #{$externalId} not found (HTTP {$resp->getStatusCode()})."];
            }

            $html = (string) $resp->getBody();
            $parsed = $this->parseTaskDetailHtml($html, $externalId);

            $item = DevTaskItem::updateOrCreate(
                ['external_id' => $externalId],
                array_filter([
                    'title' => $parsed['title'] ?: "Task #{$externalId}",
                    'status' => $parsed['status'] ?: 'pending',
                    'priority' => $parsed['priority'],
                    'client_name' => $parsed['client_name'],
                    'client_url' => $parsed['client_url'],
                    'description' => $parsed['description'],
                    'comments' => $parsed['comments'],
                    'portal_url' => $this->getUrl()."/tasks/{$externalId}",
                    'last_synced_at' => now(),
                ], fn ($v) => $v !== null)
            );

            return [
                'ok' => true,
                'task' => $item->fresh()->toArray(),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Update a task's status on devtask.fastit.com.bd via PATCH /tasks/{id}/status (+ optional progress comment).
     */
    public function updateTaskStatus(int $externalId, string $status, ?string $comment = null): array
    {
        $normalized = strtolower(trim(str_replace([' ', '-'], '_', $status)));
        $aliases = [
            'done' => 'completed',
            'complete' => 'completed',
            'finish' => 'completed',
            'finished' => 'completed',
            'review' => 'under_review',
            'hold' => 'on_hold',
            'progress' => 'in_progress',
            'working' => 'in_progress',
            'start' => 'in_progress',
        ];
        $normalized = $aliases[$normalized] ?? $normalized;

        if (! array_key_exists($normalized, self::VALID_STATUSES)) {
            return [
                'ok' => false,
                'error' => 'Invalid status. Valid values: '.implode(', ', array_keys(self::VALID_STATUSES)),
            ];
        }

        $auth = $this->createAuthenticatedClient();
        if (! $auth['ok']) {
            return $auth;
        }

        /** @var Client $client */
        $client = $auth['client'];

        try {
            $detailResp = $client->get("/tasks/{$externalId}");
            if ($detailResp->getStatusCode() >= 400) {
                return ['ok' => false, 'error' => "Task #{$externalId} not found on portal."];
            }

            $detailHtml = (string) $detailResp->getBody();
            preg_match('/<form[^>]+action="[^"]*\/tasks\/'.$externalId.'\/status"[^>]*>.*?name="_token"[^>]*value="([^"]+)"/is', $detailHtml, $tm);
            if (empty($tm[1])) {
                preg_match('/name="_token"[^>]*value="([^"]+)"/i', $detailHtml, $tm);
            }
            $csrf = $tm[1] ?? '';

            if ($csrf === '') {
                return ['ok' => false, 'error' => 'Could not extract CSRF token for status update.'];
            }

            $postResp = $client->post("/tasks/{$externalId}/status", [
                'form_params' => [
                    '_token' => $csrf,
                    '_method' => 'PATCH',
                    'status' => $normalized,
                ],
                'headers' => [
                    'Referer' => $this->getUrl()."/tasks/{$externalId}",
                ],
            ]);

            if ($postResp->getStatusCode() >= 400) {
                return ['ok' => false, 'error' => "Status update rejected (HTTP {$postResp->getStatusCode()})."];
            }

            $commentPosted = false;
            if ($comment !== null && trim($comment) !== '') {
                $postHtml = (string) $postResp->getBody();
                preg_match('/name="_token"[^>]*value="([^"]+)"/i', $postHtml, $cmTok);
                $commentToken = $cmTok[1] ?? $csrf;

                $cResp = $client->post("/tasks/{$externalId}/comments", [
                    'form_params' => [
                        '_token' => $commentToken,
                        'comment' => trim($comment),
                    ],
                    'headers' => [
                        'Referer' => $this->getUrl()."/tasks/{$externalId}",
                    ],
                ]);
                $commentPosted = $cResp->getStatusCode() < 400;
            }

            // Re-fetch detail to verify & sync local cache
            $verified = $this->fetchTaskDetail($externalId);
            $item = DevTaskItem::where('external_id', $externalId)->first();
            if ($item) {
                $item->update(['status' => $normalized, 'last_synced_at' => now()]);
            }

            $label = self::VALID_STATUSES[$normalized];
            $title = $item?->title ?? "Task #{$externalId}";

            $this->telegram->notify(
                "DevTask #{$externalId} Updated",
                "\"{$title}\" status changed to: {$label}".($commentPosted ? "\nComment posted: ".trim((string) $comment) : ''),
                'success'
            );

            return [
                'ok' => true,
                'external_id' => $externalId,
                'status' => $normalized,
                'status_label' => $label,
                'comment_posted' => $commentPosted,
                'task' => $verified['task'] ?? $item?->toArray(),
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function postComment(int $externalId, string $comment): array
    {
        $auth = $this->createAuthenticatedClient();
        if (! $auth['ok']) {
            return $auth;
        }

        /** @var Client $client */
        $client = $auth['client'];

        try {
            $detailResp = $client->get("/tasks/{$externalId}");
            if ($detailResp->getStatusCode() >= 400) {
                return ['ok' => false, 'error' => "Task #{$externalId} not found."];
            }

            preg_match('/name="_token"[^>]*value="([^"]+)"/i', (string) $detailResp->getBody(), $tm);
            $csrf = $tm[1] ?? '';

            $resp = $client->post("/tasks/{$externalId}/comments", [
                'form_params' => [
                    '_token' => $csrf,
                    'comment' => trim($comment),
                ],
                'headers' => [
                    'Referer' => $this->getUrl()."/tasks/{$externalId}",
                ],
            ]);

            if ($resp->getStatusCode() >= 400) {
                return ['ok' => false, 'error' => "Comment failed (HTTP {$resp->getStatusCode()})."];
            }

            $this->fetchTaskDetail($externalId);

            return ['ok' => true, 'external_id' => $externalId, 'message' => "Comment posted on Task #{$externalId}."];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function parseTabCounts(string $html): array
    {
        $counts = [];
        if (preg_match_all('/status-tab-btn\s+tab-([a-z_]+)[^>]*>.*?<span class="tab-count">\s*(\d+)\s*<\/span>/is', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $counts[$m[1]] = (int) $m[2];
            }
        }

        return $counts;
    }

    private function parseTaskRows(string $html, string $fallbackStatus): array
    {
        $tasks = [];
        if (! preg_match_all('/<tr[^>]+id="task-row-(\d+)"[^>]*>(.*?)<\/tr>/is', $html, $matches, PREG_SET_ORDER)) {
            return [];
        }

        foreach ($matches as $m) {
            $id = (int) $m[1];
            $rowHtml = $m[2];

            // Extract individual <td> cells
            preg_match_all('/<td[^>]*>(.*?)<\/td>/is', $rowHtml, $tdMatches);
            $tds = $tdMatches[1] ?? [];

            // Title & URL from TD 0
            $title = '';
            $portalUrl = $this->getUrl()."/tasks/{$id}";
            if (preg_match('/<a[^>]+href="([^"]*\/tasks\/'.$id.'[^"]*)"[^>]*>(.*?)<\/a>/is', $tds[0] ?? '', $tm)) {
                $portalUrl = $tm[1];
                $title = $this->cleanText($tm[2]);
            }

            // Client name & website URL from TD 1
            $clientName = null;
            $clientUrl = null;
            if (preg_match('/<a[^>]+href="[^"]*\/clients\/\d+"[^>]*>(.*?)<\/a>/is', $tds[1] ?? '', $cm)) {
                $clientName = $this->cleanText($cm[1]);
            }
            if (preg_match('/<a[^>]+href="(https?:\/\/(?!devtask\.fastit\.com\.bd)[^"]+)"[^>]*>/is', $tds[1] ?? '', $um)) {
                $clientUrl = $um[1];
            }

            // Type (TD 2), Priority (TD 3), Status (TD 4), Deadline (TD 5), Assignee (TD 6)
            $type = isset($tds[2]) ? $this->cleanText($tds[2]) : null;
            $priority = isset($tds[3]) ? $this->cleanText($tds[3]) : null;

            $status = $fallbackStatus;
            if (isset($tds[4]) && preg_match('/status-(pending|in_progress|on_hold|under_review|completed)/i', $tds[4], $sm)) {
                $status = strtolower($sm[1]);
            }

            $deadlineText = null;
            $deadlineRel = null;
            if (isset($tds[5])) {
                preg_match_all('/<div[^>]*>(.*?)<\/div>/is', $tds[5], $dm);
                $deadlineText = isset($dm[1][0]) ? $this->cleanText($dm[1][0]) : $this->cleanText($tds[5]);
                $deadlineRel = isset($dm[1][1]) ? $this->cleanText($dm[1][1]) : null;
            }

            $assignee = isset($tds[6]) ? $this->cleanText($tds[6]) : null;

            $tasks[] = [
                'external_id' => $id,
                'title' => $title ?: "Task #{$id}",
                'client_name' => $clientName,
                'client_url' => $clientUrl,
                'task_type' => $type,
                'priority' => $priority,
                'status' => $status,
                'deadline_text' => $deadlineText,
                'deadline_relative' => $deadlineRel,
                'assignee' => $assignee,
                'portal_url' => $portalUrl,
            ];
        }

        return $tasks;
    }

    private function parseTaskDetailHtml(string $html, int $externalId): array
    {
        $title = null;
        if (preg_match('/<title>(.*?)<\/title>/is', $html, $t)) {
            $title = trim(preg_replace('/\s*[—\-–]\s*FAST IT.*$/i', '', $this->cleanText($t[1])));
        }

        // Detect active status button (has outline / scale) or badge
        $status = null;
        if (preg_match('/name="status"\s+value="(pending|in_progress|on_hold|under_review|completed)"[^>]*outline:/is', $html, $sm)) {
            $status = strtolower($sm[1]);
        } elseif (preg_match('/#TASK-'.$externalId.'.*?status-(pending|in_progress|on_hold|under_review|completed)/is', $html, $sm2)) {
            $status = strtolower($sm2[1]);
        }

        $priority = null;
        if (preg_match('/(Low|Medium|High|Urgent|Critical)\s+Priority/i', $html, $pm)) {
            $priority = ucfirst(strtolower($pm[1]));
        }

        $clientName = null;
        if (preg_match('/<a[^>]+href="[^"]*\/clients\/\d+"[^>]*>(.*?)<\/a>/is', $html, $cm)) {
            $c = $this->cleanText($cm[1]);
            if ($c !== '' && ! str_contains(strtolower($c), 'view client')) {
                $clientName = $c;
            }
        }

        $clientUrl = null;
        if (preg_match('/Customer &amp; System Information.*?href="(https?:\/\/(?!devtask\.fastit\.com\.bd)[^"]+)"/is', $html, $um)) {
            $clientUrl = $um[1];
        }

        // Extract Description & Task Scope cleanly
        $description = null;
        $stripped = preg_replace('/<(script|style)[^>]*>.*?<\/\1>/is', '', $html);
        if (preg_match('/Description\s*(?:&amp;|&)\s*Task\s*Scope(.*?)Discussion\s*(?:&amp;|&)\s*Notes/is', $stripped, $dm)) {
            $description = $this->cleanMultiline($dm[1]);
        }

        // Extract Discussion comments if present
        $comments = [];
        if (preg_match('/Discussion\s*(?:&amp;|&)\s*Notes\s*\((\d+)\)(.*?)<form[^>]+action="[^"]*\/comments"/is', $stripped, $csec)) {
            $count = (int) $csec[1];
            if ($count > 0) {
                $commentText = $this->cleanMultiline($csec[2]);
                if ($commentText !== '') {
                    $comments[] = $commentText;
                }
            }
        }

        return [
            'title' => $title,
            'status' => $status,
            'priority' => $priority,
            'client_name' => $clientName,
            'client_url' => $clientUrl,
            'description' => $description,
            'comments' => $comments,
        ];
    }

    private function cleanText(string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private function cleanMultiline(string $html): string
    {
        $withBreaks = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6])[^>]*>/i', "\n", $html);
        $text = html_entity_decode(strip_tags((string) $withBreaks), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $lines = array_values(array_filter(array_map('trim', explode("\n", $text)), fn ($l) => $l !== ''));

        return implode("\n", $lines);
    }
}
