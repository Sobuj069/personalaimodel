<?php

namespace App\Services;

use App\Models\AssistantSetting;
use App\Models\EmailItem;
use App\Models\YoutubeUpload;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GoogleIntegrationService
{
    public const SCOPES = [
        'https://www.googleapis.com/auth/gmail.readonly',
        'https://www.googleapis.com/auth/gmail.send',
        'https://www.googleapis.com/auth/gmail.modify',
        'https://www.googleapis.com/auth/youtube',
        'https://www.googleapis.com/auth/youtube.upload',
        'https://www.googleapis.com/auth/youtube.readonly',
        'https://www.googleapis.com/auth/yt-analytics.readonly',
        'https://www.googleapis.com/auth/drive.readonly',
        'https://www.googleapis.com/auth/calendar',
        'https://www.googleapis.com/auth/calendar.events',
    ];

    public function getClientId(): ?string
    {
        return AssistantSetting::getValue('google_client_id', config('services.google.client_id'));
    }

    public function getClientSecret(): ?string
    {
        return AssistantSetting::getValue('google_client_secret', config('services.google.client_secret'));
    }

    public function getRedirectUri(): string
    {
        return config('services.google.redirect_uri') ?: url('/integrations/google/callback');
    }

    public function hasCredentials(): bool
    {
        return ! empty($this->getClientId()) && ! empty($this->getClientSecret());
    }

    public function isConnected(): bool
    {
        return ! empty(AssistantSetting::getValue('google_refresh_token'))
            || ! empty(AssistantSetting::getValue('google_access_token'));
    }

    public function getAuthUrl(): ?string
    {
        if (! $this->hasCredentials()) {
            return null;
        }

        $params = http_build_query([
            'client_id' => $this->getClientId(),
            'redirect_uri' => $this->getRedirectUri(),
            'response_type' => 'code',
            'scope' => implode(' ', self::SCOPES),
            'access_type' => 'offline',
            'prompt' => 'consent',
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.$params;
    }

    public function exchangeCodeForTokens(string $code): array
    {
        $response = Http::asForm()
            ->withOptions(['force_ip_resolve' => 'v4'])
            ->connectTimeout(8)
            ->timeout(20)
            ->post('https://oauth2.googleapis.com/token', [
                'code' => $code,
                'client_id' => $this->getClientId(),
                'client_secret' => $this->getClientSecret(),
                'redirect_uri' => $this->getRedirectUri(),
                'grant_type' => 'authorization_code',
            ]);

        $data = $response->json() ?? [];
        if (! $response->successful() || empty($data['access_token'])) {
            return ['ok' => false, 'error' => $data['error_description'] ?? $data['error'] ?? 'OAuth token exchange failed'];
        }

        $this->saveTokens($data);

        return ['ok' => true];
    }

    public function getValidAccessToken(): ?string
    {
        $accessToken = AssistantSetting::getValue('google_access_token');
        $expiresAt = AssistantSetting::getValue('google_token_expires_at');

        if ($accessToken && $expiresAt && Carbon::parse($expiresAt)->isFuture()) {
            return $accessToken;
        }

        $refreshToken = AssistantSetting::getValue('google_refresh_token');
        if (! $refreshToken || ! $this->hasCredentials()) {
            return $accessToken;
        }

        $response = Http::asForm()
            ->withOptions(['force_ip_resolve' => 'v4'])
            ->connectTimeout(8)
            ->timeout(20)
            ->post('https://oauth2.googleapis.com/token', [
                'client_id' => $this->getClientId(),
                'client_secret' => $this->getClientSecret(),
                'refresh_token' => $refreshToken,
                'grant_type' => 'refresh_token',
            ]);

        $data = $response->json() ?? [];
        if ($response->successful() && ! empty($data['access_token'])) {
            $this->saveTokens($data);

            return $data['access_token'];
        }

        Log::warning('Google token refresh failed', ['response' => $data]);

        return null;
    }

    private function saveTokens(array $data): void
    {
        AssistantSetting::setValue('google_access_token', $data['access_token'], true);
        if (! empty($data['refresh_token'])) {
            AssistantSetting::setValue('google_refresh_token', $data['refresh_token'], true);
        }
        $expiresIn = (int) ($data['expires_in'] ?? 3500);
        AssistantSetting::setValue('google_token_expires_at', now()->addSeconds(max(60, $expiresIn - 60))->toIso8601String());
    }

    public function syncGmailInbox(int $limit = 15, ?string $extraQuery = null): array
    {
        $token = $this->getValidAccessToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Google account not connected. Connect Gmail in Integrations tab.'];
        }

        $limit = max(5, min(25, $limit));

        // Fetch live unread + latest inbox (and optional keyword search) in parallel (~200ms total)
        $listResponses = Http::pool(function ($pool) use ($token, $limit, $extraQuery) {
            $reqs = [
                $pool->as('unread')
                    ->withToken($token)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(6)
                    ->timeout(15)
                    ->get('https://gmail.googleapis.com/gmail/v1/users/me/messages', [
                        'q' => 'in:inbox is:unread',
                        'maxResults' => $limit,
                    ]),
                $pool->as('recent')
                    ->withToken($token)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(6)
                    ->timeout(15)
                    ->get('https://gmail.googleapis.com/gmail/v1/users/me/messages', [
                        'q' => 'in:inbox',
                        'maxResults' => min(10, $limit),
                    ]),
            ];

            if ($extraQuery && trim($extraQuery) !== '') {
                $reqs[] = $pool->as('search')
                    ->withToken($token)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(6)
                    ->timeout(15)
                    ->get('https://gmail.googleapis.com/gmail/v1/users/me/messages', [
                        'q' => trim($extraQuery),
                        'maxResults' => 8,
                    ]);
            }

            return $reqs;
        });

        $unreadResp = $listResponses['unread'] ?? null;
        if (! $unreadResp || $unreadResp instanceof \Throwable || ! $unreadResp->successful()) {
            $err = ($unreadResp && ! ($unreadResp instanceof \Throwable))
                ? ($unreadResp->json('error.message') ?? 'Failed to fetch Gmail list')
                : 'Gmail connection timeout';

            return ['ok' => false, 'error' => $err];
        }

        $unreadMessages = $unreadResp->json('messages') ?? [];
        $liveUnreadIds = collect($unreadMessages)->pluck('id')->filter()->values()->all();

        $recentMessages = [];
        $recentResp = $listResponses['recent'] ?? null;
        if ($recentResp && ! ($recentResp instanceof \Throwable) && $recentResp->successful()) {
            $recentMessages = $recentResp->json('messages') ?? [];
        }

        $searchMessages = [];
        $searchResp = $listResponses['search'] ?? null;
        if ($searchResp && ! ($searchResp instanceof \Throwable) && $searchResp->successful()) {
            $searchMessages = $searchResp->json('messages') ?? [];
        }

        $allIds = collect(array_merge($unreadMessages, $recentMessages, $searchMessages))
            ->pluck('id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        // Reconcile existing DB items against live Gmail unread state so old read emails never show as unread
        if (! empty($liveUnreadIds)) {
            EmailItem::query()
                ->whereNotNull('gmail_message_id')
                ->whereIn('status', ['unread', 'summarized'])
                ->whereNotIn('gmail_message_id', $liveUnreadIds)
                ->update(['status' => 'read']);

            EmailItem::query()
                ->whereIn('gmail_message_id', $liveUnreadIds)
                ->where('status', 'read')
                ->update(['status' => 'unread']);
        } else {
            EmailItem::query()
                ->whereNotNull('gmail_message_id')
                ->whereIn('status', ['unread', 'summarized'])
                ->update(['status' => 'read']);
        }

        $existingIds = empty($allIds)
            ? []
            : EmailItem::whereIn('gmail_message_id', $allIds)->pluck('gmail_message_id')->all();

        $missingIds = array_values(array_diff($allIds, $existingIds));
        $synced = 0;

        // Fetch all newly arrived email details in parallel (~0.4s instead of 10s!)
        if (! empty($missingIds)) {
            $detailResponses = Http::pool(function ($pool) use ($token, $missingIds) {
                $reqs = [];
                foreach ($missingIds as $msgId) {
                    $reqs[] = $pool->as($msgId)
                        ->withToken($token)
                        ->withOptions(['force_ip_resolve' => 'v4'])
                        ->connectTimeout(6)
                        ->timeout(15)
                        ->get("https://gmail.googleapis.com/gmail/v1/users/me/messages/{$msgId}", ['format' => 'full']);
                }

                return $reqs;
            });

            foreach ($missingIds as $msgId) {
                $resp = $detailResponses[$msgId] ?? null;
                if (! $resp || $resp instanceof \Throwable || ! $resp->successful()) {
                    continue;
                }

                $detail = $resp->json();
                if (! is_array($detail)) {
                    continue;
                }

                $headers = collect($detail['payload']['headers'] ?? [])
                    ->mapWithKeys(fn ($h) => [strtolower($h['name']) => $h['value']]);

                $fromRaw = $headers->get('from', 'unknown@example.com');
                [$fromName, $fromEmail] = $this->parseFromHeader($fromRaw);
                $body = $this->extractPlainBody($detail['payload'] ?? []) ?: ($detail['snippet'] ?? '');
                $labels = $detail['labelIds'] ?? [];
                $isUnread = in_array('UNREAD', $labels, true) || in_array($msgId, $liveUnreadIds, true);

                EmailItem::updateOrCreate(
                    ['gmail_message_id' => $msgId],
                    [
                        'thread_id' => $detail['threadId'] ?? null,
                        'from_email' => $fromEmail,
                        'from_name' => $fromName,
                        'subject' => $headers->get('subject', '(No Subject)'),
                        'snippet' => $detail['snippet'] ?? '',
                        'body' => mb_substr($body, 0, 8000),
                        'status' => $isUnread ? 'unread' : 'read',
                        'received_at' => isset($detail['internalDate'])
                            ? Carbon::createFromTimestampMs((int) $detail['internalDate'])
                            : now(),
                    ]
                );
                $synced++;
            }
        }

        return [
            'ok' => true,
            'synced' => $synced,
            'total_unread' => count($liveUnreadIds),
            'live_unread_ids' => $liveUnreadIds,
            'synced_at' => now()->toIso8601String(),
        ];
    }

    public function sendEmailReply(EmailItem $email, string $replyText): array
    {
        $token = $this->getValidAccessToken();
        if (! $token) {
            // Allow local simulation mode when Google is not connected yet
            if (! $email->gmail_message_id) {
                $email->update(['ai_draft_reply' => $replyText, 'status' => 'replied']);

                return ['ok' => true, 'simulated' => true, 'message' => 'Simulated reply sent (connect Google OAuth for live Gmail sending).'];
            }

            return ['ok' => false, 'error' => 'Google account not connected.'];
        }

        $subject = str_starts_with(strtolower($email->subject), 're:') ? $email->subject : 'Re: '.$email->subject;
        $rawLines = [
            "To: {$email->from_email}",
            "Subject: {$subject}",
            'Content-Type: text/plain; charset=utf-8',
            'MIME-Version: 1.0',
            '',
            $replyText,
        ];
        $raw = rtrim(strtr(base64_encode(implode("\r\n", $rawLines)), '+/', '-_'), '=');

        $payload = ['raw' => $raw];
        if ($email->thread_id) {
            $payload['threadId'] = $email->thread_id;
        }

        $response = Http::withToken($token)
            ->withOptions(['force_ip_resolve' => 'v4'])
            ->connectTimeout(6)
            ->timeout(20)
            ->post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', $payload);

        if (! $response->successful()) {
            return ['ok' => false, 'error' => $response->json('error.message') ?? 'Gmail send failed'];
        }

        $email->update(['ai_draft_reply' => $replyText, 'status' => 'replied']);

        return ['ok' => true, 'message_id' => $response->json('id')];
    }

    public function uploadVideoToYouTube(YoutubeUpload $upload): array
    {
        $token = $this->getValidAccessToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Google account not connected. Connect YouTube in Integrations tab first.'];
        }

        $localFile = null;
        $isTempFile = false;

        if ($upload->video_source === 'google_drive' && $upload->drive_file_id) {
            $download = Http::withToken($token)->timeout(180)
                ->get("https://www.googleapis.com/drive/v3/files/{$upload->drive_file_id}", ['alt' => 'media']);

            if (! $download->successful()) {
                return ['ok' => false, 'error' => 'Failed to download video from Google Drive (check file ID & permissions).'];
            }

            $tempRel = 'youtube_temp/drive_'.$upload->id.'_'.time().'.mp4';
            Storage::disk('local')->put($tempRel, $download->body());
            $localFile = Storage::disk('local')->path($tempRel);
            $isTempFile = true;
        } elseif ($upload->video_path && Storage::disk('local')->exists($upload->video_path)) {
            $localFile = Storage::disk('local')->path($upload->video_path);
        }

        if (! $localFile || ! file_exists($localFile)) {
            return ['ok' => false, 'error' => 'Video file not found on server or Google Drive.'];
        }

        $upload->update(['status' => 'uploading', 'error_message' => null]);

        try {
            $fileSize = filesize($localFile);
            $mime = mime_content_type($localFile) ?: 'video/mp4';

            $metadata = [
                'snippet' => [
                    'title' => mb_substr($upload->title, 0, 100),
                    'description' => $upload->description ?? '',
                    'tags' => $upload->tags ?? [],
                    'categoryId' => '22',
                ],
                'status' => [
                    'privacyStatus' => $upload->privacy_status ?: 'private',
                ],
            ];

            $init = Http::withToken($token)
                ->withHeaders([
                    'X-Upload-Content-Length' => (string) $fileSize,
                    'X-Upload-Content-Type' => $mime,
                    'Content-Type' => 'application/json; charset=UTF-8',
                ])
                ->timeout(30)
                ->post('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', $metadata);

            $uploadUrl = $init->header('Location');
            if (! $init->successful() || ! $uploadUrl) {
                $err = $init->json('error.message') ?? 'Failed to initialize YouTube upload session.';
                $upload->update(['status' => 'failed', 'error_message' => $err]);

                return ['ok' => false, 'error' => $err];
            }

            $binary = file_get_contents($localFile);
            $put = Http::withToken($token)
                ->withHeaders([
                    'Content-Type' => $mime,
                    'Content-Length' => (string) $fileSize,
                ])
                ->timeout(300)
                ->withBody($binary, $mime)
                ->put($uploadUrl);

            if (! $put->successful()) {
                $err = $put->json('error.message') ?? 'YouTube video binary upload failed.';
                $upload->update(['status' => 'failed', 'error_message' => $err]);

                return ['ok' => false, 'error' => $err];
            }

            $videoId = $put->json('id');
            $upload->update([
                'status' => 'uploaded',
                'youtube_video_id' => $videoId,
                'error_message' => null,
            ]);

            $thumbResult = null;
            if ($videoId && $upload->thumbnail_path && Storage::disk('local')->exists($upload->thumbnail_path)) {
                $thumbResult = $this->setYouTubeThumbnail($videoId, Storage::disk('local')->path($upload->thumbnail_path), $token);
            }

            return [
                'ok' => true,
                'youtube_video_id' => $videoId,
                'url' => "https://youtu.be/{$videoId}",
                'thumbnail_uploaded' => $thumbResult['ok'] ?? false,
                'thumbnail_error' => ($thumbResult && ! $thumbResult['ok']) ? ($thumbResult['error'] ?? null) : null,
            ];
        } catch (\Throwable $e) {
            $upload->update(['status' => 'failed', 'error_message' => $e->getMessage()]);

            return ['ok' => false, 'error' => $e->getMessage()];
        } finally {
            if ($isTempFile && $localFile && file_exists($localFile)) {
                @unlink($localFile);
            }
        }
    }

    /**
     * Upload a custom thumbnail image (JPEG/PNG, max 2 MB) for a YouTube video.
     *
     * @return array<string, mixed>
     */
    public function setYouTubeThumbnail(string $videoId, string $localThumbPath, ?string $token = null): array
    {
        $token = $token ?: $this->getValidAccessToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Google account not connected.'];
        }

        if (! file_exists($localThumbPath)) {
            return ['ok' => false, 'error' => 'Thumbnail file not found on server.'];
        }

        try {
            $mime = mime_content_type($localThumbPath) ?: 'image/jpeg';
            $binary = file_get_contents($localThumbPath);

            $resp = Http::withToken($token)
                ->withHeaders(['Content-Type' => $mime])
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(60)
                ->withBody($binary, $mime)
                ->post('https://www.googleapis.com/upload/youtube/v3/thumbnails/set?videoId='.urlencode($videoId));

            if (! $resp->successful()) {
                $err = $resp->json('error.message') ?? 'Failed to set custom YouTube thumbnail (verify phone number on channel if needed).';
                Log::warning('YouTube thumbnail upload failed', ['video_id' => $videoId, 'error' => $err]);

                return ['ok' => false, 'error' => $err];
            }

            return ['ok' => true];
        } catch (\Throwable $e) {
            Log::warning('YouTube thumbnail exception', ['video_id' => $videoId, 'error' => $e->getMessage()]);

            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * List recent videos from the connected YouTube channel (including private/unlisted/public).
     *
     * @return array<string, mixed>
     */
    public function listYouTubeVideos(int $maxResults = 25): array
    {
        $token = $this->getValidAccessToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Google account not connected.'];
        }

        try {
            $chResp = Http::withToken($token)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(20)
                ->get('https://www.googleapis.com/youtube/v3/channels', [
                    'part' => 'id,snippet,contentDetails',
                    'mine' => 'true',
                ]);

            if (! $chResp->successful()) {
                return ['ok' => false, 'error' => $chResp->json('error.message') ?? 'Failed to fetch YouTube channel.'];
            }

            $channel = $chResp->json('items.0');
            if (! $channel) {
                return ['ok' => false, 'error' => 'No YouTube channel found on this Google account.'];
            }

            $uploadsPlaylist = $channel['contentDetails']['relatedPlaylists']['uploads'] ?? null;
            $videos = [];

            if ($uploadsPlaylist) {
                $plResp = Http::withToken($token)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(20)
                    ->get('https://www.googleapis.com/youtube/v3/playlistItems', [
                        'part' => 'snippet,contentDetails,status',
                        'playlistId' => $uploadsPlaylist,
                        'maxResults' => max(1, min(50, $maxResults)),
                    ]);

                if ($plResp->successful()) {
                    foreach ($plResp->json('items', []) as $item) {
                        $vid = $item['contentDetails']['videoId'] ?? $item['snippet']['resourceId']['videoId'] ?? '';
                        if ($vid === '') {
                            continue;
                        }
                        $videos[] = [
                            'id' => $vid,
                            'title' => $item['snippet']['title'] ?? '',
                            'published_at' => $item['snippet']['publishedAt'] ?? null,
                            'privacy_status' => $item['status']['privacyStatus'] ?? null,
                            'url' => "https://youtu.be/{$vid}",
                        ];
                    }
                }
            }

            return [
                'ok' => true,
                'channel' => [
                    'id' => $channel['id'] ?? '',
                    'title' => $channel['snippet']['title'] ?? '',
                ],
                'count' => count($videos),
                'videos' => $videos,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Delete a video from the connected YouTube channel.
     *
     * @return array<string, mixed>
     */
    public function deleteYouTubeVideo(string $videoId): array
    {
        $token = $this->getValidAccessToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Google account not connected.'];
        }

        try {
            $resp = Http::withToken($token)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(20)
                ->delete('https://www.googleapis.com/youtube/v3/videos', ['id' => $videoId]);

            if ($resp->status() === 403) {
                return [
                    'ok' => false,
                    'needs_reconnect' => true,
                    'error' => 'YouTube delete permission missing. Click RECONNECT GOOGLE in Q.U.B.I.T. once to grant full YouTube access.',
                ];
            }

            if (! $resp->successful() && $resp->status() !== 204) {
                return ['ok' => false, 'error' => $resp->json('error.message') ?? 'Failed to delete YouTube video.'];
            }

            return ['ok' => true, 'deleted_id' => $videoId];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * List upcoming Google Calendar events from the primary calendar.
     *
     * @return array<string, mixed>
     */
    public function listCalendarEvents(int $days = 7, int $maxResults = 15, ?string $query = null): array
    {
        $token = $this->getValidAccessToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Google account not connected. Connect Google in System Config first.'];
        }

        $days = max(1, min(60, $days));
        $maxResults = max(1, min(50, $maxResults));
        $params = [
            'timeMin' => now()->startOfDay()->toRfc3339String(),
            'timeMax' => now()->addDays($days)->endOfDay()->toRfc3339String(),
            'singleEvents' => 'true',
            'orderBy' => 'startTime',
            'maxResults' => $maxResults,
        ];

        if ($query !== null && trim($query) !== '') {
            $params['q'] = trim($query);
        }

        try {
            $resp = Http::withToken($token)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(15)
                ->get('https://www.googleapis.com/calendar/v3/calendars/primary/events', $params);

            if ($resp->status() === 403) {
                return [
                    'ok' => false,
                    'needs_reconnect' => true,
                    'error' => 'Google Calendar permission missing. Click "RECONNECT GOOGLE" in System Config to grant Calendar access.',
                ];
            }

            if (! $resp->successful()) {
                return ['ok' => false, 'error' => $resp->json('error.message') ?? 'Failed to fetch Google Calendar events.'];
            }

            $events = [];
            foreach ($resp->json('items', []) as $item) {
                $startRaw = $item['start']['dateTime'] ?? $item['start']['date'] ?? null;
                $endRaw = $item['end']['dateTime'] ?? $item['end']['date'] ?? null;
                $isAllDay = isset($item['start']['date']) && ! isset($item['start']['dateTime']);

                $events[] = [
                    'id' => $item['id'] ?? '',
                    'summary' => $item['summary'] ?? '(No title)',
                    'description' => $item['description'] ?? null,
                    'location' => $item['location'] ?? null,
                    'start' => $startRaw,
                    'end' => $endRaw,
                    'all_day' => $isAllDay,
                    'start_formatted' => $startRaw
                        ? Carbon::parse($startRaw)->setTimezone(config('app.timezone'))->format($isAllDay ? 'D, d M Y (All Day)' : 'D, d M Y h:i A')
                        : null,
                    'html_link' => $item['htmlLink'] ?? null,
                    'hangout_link' => $item['hangoutLink'] ?? null,
                ];
            }

            return [
                'ok' => true,
                'count' => count($events),
                'events' => $events,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Create a new event on the primary Google Calendar.
     *
     * @return array<string, mixed>
     */
    public function createCalendarEvent(
        string $summary,
        string $startIso,
        ?string $endIso = null,
        ?string $description = null,
        ?string $location = null,
    ): array {
        $token = $this->getValidAccessToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Google account not connected. Connect Google in System Config first.'];
        }

        $tz = config('app.timezone', 'Asia/Dhaka');
        $start = Carbon::parse($startIso, $tz);
        $end = $endIso ? Carbon::parse($endIso, $tz) : $start->copy()->addHour();

        if ($end->lessThanOrEqualTo($start)) {
            $end = $start->copy()->addHour();
        }

        $payload = [
            'summary' => $summary,
            'start' => [
                'dateTime' => $start->toRfc3339String(),
                'timeZone' => $tz,
            ],
            'end' => [
                'dateTime' => $end->toRfc3339String(),
                'timeZone' => $tz,
            ],
        ];

        if ($description !== null && trim($description) !== '') {
            $payload['description'] = trim($description);
        }
        if ($location !== null && trim($location) !== '') {
            $payload['location'] = trim($location);
        }

        try {
            $resp = Http::withToken($token)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(15)
                ->post('https://www.googleapis.com/calendar/v3/calendars/primary/events', $payload);

            if ($resp->status() === 403) {
                return [
                    'ok' => false,
                    'needs_reconnect' => true,
                    'error' => 'Google Calendar write permission missing. Click "RECONNECT GOOGLE" in System Config.',
                ];
            }

            if (! $resp->successful()) {
                return ['ok' => false, 'error' => $resp->json('error.message') ?? 'Failed to create Google Calendar event.'];
            }

            $item = $resp->json() ?? [];

            return [
                'ok' => true,
                'event' => [
                    'id' => $item['id'] ?? '',
                    'summary' => $item['summary'] ?? $summary,
                    'start' => $item['start']['dateTime'] ?? $start->toRfc3339String(),
                    'end' => $item['end']['dateTime'] ?? $end->toRfc3339String(),
                    'start_formatted' => $start->format('D, d M Y h:i A'),
                    'html_link' => $item['htmlLink'] ?? null,
                ],
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Delete an event from the primary Google Calendar.
     *
     * @return array<string, mixed>
     */
    public function deleteCalendarEvent(string $eventId): array
    {
        $token = $this->getValidAccessToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Google account not connected.'];
        }

        try {
            $resp = Http::withToken($token)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(15)
                ->delete('https://www.googleapis.com/calendar/v3/calendars/primary/events/'.urlencode($eventId));

            if ($resp->status() === 403) {
                return [
                    'ok' => false,
                    'needs_reconnect' => true,
                    'error' => 'Google Calendar permission missing. Click "RECONNECT GOOGLE" in System Config.',
                ];
            }

            if (! $resp->successful() && $resp->status() !== 204) {
                return ['ok' => false, 'error' => $resp->json('error.message') ?? 'Failed to delete Calendar event.'];
            }

            return ['ok' => true, 'event_id' => $eventId];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Fetch channel summary and per-video views/likes/comments from YouTube Data API v3.
     *
     * @return array<string, mixed>
     */
    public function getYouTubeAnalytics(int $maxResults = 15): array
    {
        $token = $this->getValidAccessToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Google/YouTube account not connected.'];
        }

        try {
            $chResp = Http::withToken($token)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(20)
                ->get('https://www.googleapis.com/youtube/v3/channels', [
                    'part' => 'id,snippet,statistics,contentDetails',
                    'mine' => 'true',
                ]);

            if (! $chResp->successful()) {
                return ['ok' => false, 'error' => $chResp->json('error.message') ?? 'Failed to fetch YouTube channel stats.'];
            }

            $channel = $chResp->json('items.0');
            if (! $channel) {
                return ['ok' => false, 'error' => 'No YouTube channel found on connected Google account.'];
            }

            $uploadsPlaylist = $channel['contentDetails']['relatedPlaylists']['uploads'] ?? null;
            $videoIds = [];

            if ($uploadsPlaylist) {
                $plResp = Http::withToken($token)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(20)
                    ->get('https://www.googleapis.com/youtube/v3/playlistItems', [
                        'part' => 'contentDetails',
                        'playlistId' => $uploadsPlaylist,
                        'maxResults' => max(1, min(30, $maxResults)),
                    ]);

                if ($plResp->successful()) {
                    foreach ($plResp->json('items', []) as $item) {
                        $vid = $item['contentDetails']['videoId'] ?? '';
                        if ($vid !== '') {
                            $videoIds[] = $vid;
                        }
                    }
                }
            }

            $videos = [];
            if (! empty($videoIds)) {
                $statsResp = Http::withToken($token)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(20)
                    ->get('https://www.googleapis.com/youtube/v3/videos', [
                        'part' => 'snippet,statistics,status,contentDetails',
                        'id' => implode(',', $videoIds),
                    ]);

                if ($statsResp->successful()) {
                    foreach ($statsResp->json('items', []) as $item) {
                        $vid = $item['id'] ?? '';
                        $sn = $item['snippet'] ?? [];
                        $st = $item['statistics'] ?? [];
                        $cd = $item['contentDetails'] ?? [];
                        $thumb = $sn['thumbnails']['medium']['url']
                            ?? $sn['thumbnails']['high']['url']
                            ?? $sn['thumbnails']['default']['url']
                            ?? null;

                        $videos[] = [
                            'id' => $vid,
                            'title' => $sn['title'] ?? '(Untitled)',
                            'thumbnail' => $thumb,
                            'published_at' => $sn['publishedAt'] ?? null,
                            'privacy_status' => $item['status']['privacyStatus'] ?? 'unknown',
                            'duration_seconds' => $this->parseIsoDuration($cd['duration'] ?? null),
                            'views' => (int) ($st['viewCount'] ?? 0),
                            'likes' => (int) ($st['likeCount'] ?? 0),
                            'comments' => (int) ($st['commentCount'] ?? 0),
                            'url' => "https://youtu.be/{$vid}",
                        ];
                    }
                }
            }

            $chStats = $channel['statistics'] ?? [];

            return [
                'ok' => true,
                'channel' => [
                    'id' => $channel['id'] ?? '',
                    'title' => $channel['snippet']['title'] ?? 'YouTube Channel',
                    'avatar' => $channel['snippet']['thumbnails']['default']['url'] ?? null,
                    'subscribers' => (int) ($chStats['subscriberCount'] ?? 0),
                    'total_views' => (int) ($chStats['viewCount'] ?? 0),
                    'video_count' => (int) ($chStats['videoCount'] ?? 0),
                ],
                'videos' => $videos,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Fetch deep YouTube video analytics: avg watch time (seconds), date-wise views, and audience retention curve.
     *
     * @return array<string, mixed>
     */
    public function getYouTubeDeepAnalytics(string $videoId): array
    {
        $token = $this->getValidAccessToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Google account not connected.'];
        }

        $startDate = now()->subDays(90)->toDateString();
        $endDate = now()->toDateString();

        try {
            $vidResp = Http::withToken($token)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(15)
                ->get('https://www.googleapis.com/youtube/v3/videos', [
                    'part' => 'snippet,statistics,contentDetails',
                    'id' => $videoId,
                ]);
            $vidItem = $vidResp->json('items.0');
            $durationSec = $this->parseIsoDuration($vidItem['contentDetails']['duration'] ?? null);

            $baseAnalytics = 'https://youtubeanalytics.googleapis.com/v2/reports';
            $responses = Http::pool(fn ($pool) => [
                $pool->as('summary')
                    ->withToken($token)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(20)
                    ->get($baseAnalytics, [
                        'ids' => 'channel==MINE',
                        'startDate' => $startDate,
                        'endDate' => $endDate,
                        'metrics' => 'views,estimatedMinutesWatched,averageViewDuration,averageViewPercentage,likes,comments,shares,subscribersGained',
                        'filters' => "video=={$videoId}",
                    ]),
                $pool->as('daily')
                    ->withToken($token)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(20)
                    ->get($baseAnalytics, [
                        'ids' => 'channel==MINE',
                        'startDate' => now()->subDays(28)->toDateString(),
                        'endDate' => $endDate,
                        'dimensions' => 'day',
                        'sort' => 'day',
                        'metrics' => 'views,estimatedMinutesWatched,averageViewDuration,likes',
                        'filters' => "video=={$videoId}",
                    ]),
                $pool->as('retention')
                    ->withToken($token)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(20)
                    ->get($baseAnalytics, [
                        'ids' => 'channel==MINE',
                        'startDate' => $startDate,
                        'endDate' => $endDate,
                        'dimensions' => 'elapsedVideoTimeRatio',
                        'sort' => 'elapsedVideoTimeRatio',
                        'metrics' => 'audienceWatchRatio,relativeRetentionPerformance',
                        'filters' => "video=={$videoId}",
                    ]),
            ]);

            $warnings = [];
            $sumResp = $responses['summary'] ?? null;
            if ($sumResp && ! ($sumResp instanceof \Throwable) && $sumResp->status() === 403) {
                return [
                    'ok' => false,
                    'needs_reconnect' => true,
                    'error' => 'YouTube Analytics permission missing. Enable "YouTube Analytics API" in Google Cloud Console and click RECONNECT GOOGLE in System Config once.',
                ];
            }

            $sumRow = ($sumResp && ! ($sumResp instanceof \Throwable) && $sumResp->successful())
                ? ($sumResp->json('rows.0') ?? [])
                : [];
            if ($sumResp && ! ($sumResp instanceof \Throwable) && ! $sumResp->successful()) {
                $warnings[] = 'Summary: '.($sumResp->json('error.message') ?? 'unavailable');
            }

            $daily = [];
            $dayResp = $responses['daily'] ?? null;
            if ($dayResp && ! ($dayResp instanceof \Throwable) && $dayResp->successful()) {
                foreach ($dayResp->json('rows', []) as $row) {
                    $daily[] = [
                        'date' => $row[0] ?? '',
                        'views' => (int) ($row[1] ?? 0),
                        'watch_minutes' => round((float) ($row[2] ?? 0), 2),
                        'avg_watch_seconds' => round((float) ($row[3] ?? 0), 1),
                        'likes' => (int) ($row[4] ?? 0),
                    ];
                }
            }

            $curve = [];
            $retResp = $responses['retention'] ?? null;
            if ($retResp && ! ($retResp instanceof \Throwable) && $retResp->successful()) {
                foreach ($retResp->json('rows', []) as $row) {
                    $pct = round(((float) ($row[0] ?? 0)) * 100, 1);
                    $retain = round(((float) ($row[1] ?? 0)) * 100, 1);
                    $curve[] = [
                        'pct' => $pct,
                        'seconds' => $durationSec ? round(($pct / 100) * $durationSec, 1) : null,
                        'retain' => min(120, max(0, $retain)),
                    ];
                }
            } elseif ($retResp && ! ($retResp instanceof \Throwable) && ! $retResp->successful()) {
                $warnings[] = 'Retention curve populates once YouTube collects enough views (usually 24–48h after upload).';
            }

            $avgWatchSec = isset($sumRow[2]) ? round((float) $sumRow[2], 1) : null;
            $completionRate = isset($sumRow[3]) ? round((float) $sumRow[3], 1) : null;

            return [
                'ok' => true,
                'platform' => 'youtube',
                'media_id' => $videoId,
                'title' => $vidItem['snippet']['title'] ?? $videoId,
                'duration_seconds' => $durationSec,
                'views' => (int) ($sumRow[0] ?? $vidItem['statistics']['viewCount'] ?? 0),
                'reach' => (int) ($sumRow[0] ?? $vidItem['statistics']['viewCount'] ?? 0),
                'total_watch_seconds' => isset($sumRow[1]) ? (int) round(((float) $sumRow[1]) * 60) : null,
                'avg_watch_seconds' => $avgWatchSec,
                'completion_rate' => $completionRate,
                'likes' => (int) ($sumRow[4] ?? $vidItem['statistics']['likeCount'] ?? 0),
                'comments' => (int) ($sumRow[5] ?? $vidItem['statistics']['commentCount'] ?? 0),
                'shares' => (int) ($sumRow[6] ?? 0),
                'subscribers_gained' => (int) ($sumRow[7] ?? 0),
                'daily' => $daily,
                'retention_curve' => $curve,
                'drop_off' => SocialAnalyticsStoreService::detectDropOff($curve, $durationSec),
                'reactions_breakdown' => null,
                'warnings' => $warnings,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Fetch YouTube Studio style channel-level dashboard metrics (28-day KPIs, daily trend & traffic sources).
     *
     * @return array<string, mixed>
     */
    public function getYouTubeStudioDashboard(int $days = 28): array
    {
        $token = $this->getValidAccessToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Google/YouTube account not connected.'];
        }

        $days = max(7, min(90, $days));
        $startDate = now()->subDays($days)->toDateString();
        $endDate = now()->toDateString();
        $base = 'https://youtubeanalytics.googleapis.com/v2/reports';

        try {
            $chResp = Http::withToken($token)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(15)
                ->get('https://www.googleapis.com/youtube/v3/channels', [
                    'part' => 'id,snippet,statistics',
                    'mine' => 'true',
                ]);
            $channel = $chResp->successful() ? $chResp->json('items.0') : null;
            $chStats = $channel['statistics'] ?? [];

            $responses = Http::pool(fn ($pool) => [
                $pool->as('summary')
                    ->withToken($token)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(20)
                    ->get($base, [
                        'ids' => 'channel==MINE',
                        'startDate' => $startDate,
                        'endDate' => $endDate,
                        'metrics' => 'views,estimatedMinutesWatched,averageViewDuration,averageViewPercentage,likes,comments,shares,subscribersGained,subscribersLost',
                    ]),
                $pool->as('daily')
                    ->withToken($token)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(20)
                    ->get($base, [
                        'ids' => 'channel==MINE',
                        'startDate' => $startDate,
                        'endDate' => $endDate,
                        'dimensions' => 'day',
                        'sort' => 'day',
                        'metrics' => 'views,estimatedMinutesWatched,subscribersGained',
                    ]),
                $pool->as('traffic')
                    ->withToken($token)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(20)
                    ->get($base, [
                        'ids' => 'channel==MINE',
                        'startDate' => $startDate,
                        'endDate' => $endDate,
                        'dimensions' => 'insightTrafficSourceType',
                        'sort' => '-views',
                        'metrics' => 'views,estimatedMinutesWatched',
                    ]),
            ]);

            $sumResp = $responses['summary'] ?? null;
            $needsReconnect = false;
            $warnings = [];

            if ($sumResp && ! ($sumResp instanceof \Throwable) && $sumResp->status() === 403) {
                $needsReconnect = true;
                $warnings[] = 'Enable "YouTube Analytics API" in Google Cloud Console & click RECONNECT GOOGLE in System Config once for 28-day Watch Hours, Subs Gained & Traffic Sources.';
            } elseif ($sumResp && ! ($sumResp instanceof \Throwable) && ! $sumResp->successful()) {
                $warnings[] = 'YT Analytics: '.($sumResp->json('error.message') ?? 'unavailable');
            }

            $sumRow = ($sumResp && ! ($sumResp instanceof \Throwable) && $sumResp->successful())
                ? ($sumResp->json('rows.0') ?? [])
                : [];

            $watchMins = isset($sumRow[1]) ? (float) $sumRow[1] : null;
            $subsGained = isset($sumRow[7]) ? (int) $sumRow[7] : null;
            $subsLost = isset($sumRow[8]) ? (int) $sumRow[8] : null;

            $daily = [];
            $dayResp = $responses['daily'] ?? null;
            if ($dayResp && ! ($dayResp instanceof \Throwable) && $dayResp->successful()) {
                foreach ($dayResp->json('rows', []) as $r) {
                    $daily[] = [
                        'date' => $r[0] ?? '',
                        'views' => (int) ($r[1] ?? 0),
                        'watch_minutes' => round((float) ($r[2] ?? 0), 1),
                        'subs_gained' => (int) ($r[3] ?? 0),
                    ];
                }
            }

            $traffic = [];
            $trResp = $responses['traffic'] ?? null;
            if ($trResp && ! ($trResp instanceof \Throwable) && $trResp->successful()) {
                foreach ($trResp->json('rows', []) as $r) {
                    $traffic[] = [
                        'source' => (string) ($r[0] ?? 'OTHER'),
                        'views' => (int) ($r[1] ?? 0),
                        'watch_minutes' => round((float) ($r[2] ?? 0), 1),
                    ];
                }
            }

            return [
                'ok' => true,
                'days' => $days,
                'needs_reconnect' => $needsReconnect,
                'channel_title' => $channel['snippet']['title'] ?? 'Deshi Buzz BD',
                'lifetime' => [
                    'subscribers' => (int) ($chStats['subscriberCount'] ?? 0),
                    'total_views' => (int) ($chStats['viewCount'] ?? 0),
                    'video_count' => (int) ($chStats['videoCount'] ?? 0),
                ],
                'period' => [
                    'views' => isset($sumRow[0]) ? (int) $sumRow[0] : null,
                    'watch_hours' => $watchMins !== null ? round($watchMins / 60, 2) : null,
                    'watch_minutes' => $watchMins !== null ? round($watchMins, 1) : null,
                    'avg_view_seconds' => isset($sumRow[2]) ? round((float) $sumRow[2], 1) : null,
                    'avg_view_pct' => isset($sumRow[3]) ? round((float) $sumRow[3], 1) : null,
                    'likes' => isset($sumRow[4]) ? (int) $sumRow[4] : null,
                    'comments' => isset($sumRow[5]) ? (int) $sumRow[5] : null,
                    'shares' => isset($sumRow[6]) ? (int) $sumRow[6] : null,
                    'subs_gained' => $subsGained,
                    'subs_lost' => $subsLost,
                    'net_subs' => ($subsGained !== null && $subsLost !== null) ? ($subsGained - $subsLost) : null,
                ],
                'daily' => $daily,
                'traffic_sources' => $traffic,
                'warnings' => $warnings,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function parseIsoDuration(?string $iso): ?int
    {
        if (! $iso || ! preg_match('/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/', $iso, $m)) {
            return null;
        }

        return ((int) ($m[1] ?? 0)) * 3600 + ((int) ($m[2] ?? 0)) * 60 + ((int) ($m[3] ?? 0));
    }

    private function parseFromHeader(string $from): array
    {
        if (preg_match('/^(.*?)<(.+?)>$/', trim($from), $m)) {
            return [trim($m[1], " \"'"), trim($m[2])];
        }

        return [null, trim($from)];
    }

    private function extractPlainBody(array $payload): string
    {
        if (($payload['mimeType'] ?? '') === 'text/plain' && ! empty($payload['body']['data'])) {
            return base64_decode(strtr($payload['body']['data'], '-_', '+/')) ?: '';
        }

        foreach ($payload['parts'] ?? [] as $part) {
            $found = $this->extractPlainBody($part);
            if ($found !== '') {
                return $found;
            }
        }

        return '';
    }
}
