<?php

namespace App\Services;

use App\Models\AssistantSetting;
use App\Models\YoutubeUpload;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class FacebookIntegrationService
{
    private const GRAPH_VERSION = 'v21.0';

    public function getPageId(): ?string
    {
        $id = AssistantSetting::getValue('facebook_page_id', config('services.facebook.page_id'));

        return $id ? trim((string) $id) : null;
    }

    public function getPageAccessToken(): ?string
    {
        $token = AssistantSetting::getValue('facebook_page_access_token', config('services.facebook.page_access_token'));
        $token = $token ? trim((string) $token) : null;
        if (! $token) {
            return null;
        }

        // Auto-upgrade if a User Access Token was pasted instead of a Page Access Token
        $pageId = $this->getPageId();
        $checkedHash = AssistantSetting::getValue('facebook_token_checked_hash');
        $curHash = hash('sha256', $pageId.'|'.$token);
        if ($pageId && $checkedHash !== $curHash) {
            try {
                $r = Http::withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(6)
                    ->timeout(10)
                    ->get('https://graph.facebook.com/'.self::GRAPH_VERSION."/{$pageId}", [
                        'fields' => 'id,access_token',
                        'access_token' => $token,
                    ]);
                $derivedPageToken = $r->successful() ? trim((string) ($r->json('access_token') ?? '')) : '';
                if ($derivedPageToken !== '' && $derivedPageToken !== $token) {
                    $token = $derivedPageToken;
                    AssistantSetting::setValue('facebook_page_access_token', $token, true);
                    $curHash = hash('sha256', $pageId.'|'.$token);
                }
                AssistantSetting::setValue('facebook_token_checked_hash', $curHash);
            } catch (\Throwable) {
            }
        }

        return $token;
    }

    public function isConfigured(): bool
    {
        return ! empty($this->getPageId()) && ! empty($this->getPageAccessToken());
    }

    /**
     * Verify Page ID and Page Access Token against Facebook Graph API.
     *
     * @return array<string, mixed>
     */
    public function testConnection(): array
    {
        $pageId = $this->getPageId();
        $token = $this->getPageAccessToken();

        if (! $pageId || ! $token) {
            return ['ok' => false, 'error' => 'Facebook Page ID & Page Access Token are required in System Config.'];
        }

        try {
            $resp = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->connectTimeout(8)
                ->timeout(15)
                ->get('https://graph.facebook.com/'.self::GRAPH_VERSION."/{$pageId}", [
                    'fields' => 'id,name,followers_count',
                    'access_token' => $token,
                ]);

            if (! $resp->successful()) {
                $err = $resp->json('error.message') ?? 'Failed to verify Facebook Page token.';

                return ['ok' => false, 'error' => $err];
            }

            $data = $resp->json() ?? [];

            return [
                'ok' => true,
                'page_id' => $data['id'] ?? $pageId,
                'page_name' => $data['name'] ?? 'Facebook Page',
                'followers_count' => $data['followers_count'] ?? null,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Upload a video (with caption and optional custom thumbnail) to the configured Facebook Page.
     *
     * @return array<string, mixed>
     */
    public function uploadVideoToPage(YoutubeUpload $upload): array
    {
        $pageId = $this->getPageId();
        $token = $this->getPageAccessToken();

        if (! $pageId || ! $token) {
            $err = 'Facebook Page not connected. Add Page ID & Page Access Token in System Config.';
            $upload->update(['facebook_status' => 'failed', 'facebook_error_message' => $err]);

            return ['ok' => false, 'error' => $err];
        }

        $localFile = null;
        if ($upload->video_path && Storage::disk('local')->exists($upload->video_path)) {
            $localFile = Storage::disk('local')->path($upload->video_path);
        }

        if (! $localFile || ! file_exists($localFile)) {
            $err = 'Local video file not found for Facebook upload.';
            $upload->update(['facebook_status' => 'failed', 'facebook_error_message' => $err]);

            return ['ok' => false, 'error' => $err];
        }

        $upload->update(['facebook_status' => 'uploading', 'facebook_error_message' => null]);

        $videoHandle = null;
        $thumbHandle = null;

        try {
            $caption = trim((string) ($upload->facebook_caption ?: $upload->description ?: $upload->title));
            $videoHandle = fopen($localFile, 'rb');

            $req = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->connectTimeout(15)
                ->timeout(300)
                ->attach('source', $videoHandle, basename($localFile));

            $hasThumb = $upload->thumbnail_path && Storage::disk('local')->exists($upload->thumbnail_path);
            if ($hasThumb) {
                $thumbPath = Storage::disk('local')->path($upload->thumbnail_path);
                if (file_exists($thumbPath)) {
                    $thumbHandle = fopen($thumbPath, 'rb');
                    $req = $req->attach('thumb', $thumbHandle, basename($thumbPath));
                }
            }

            $fields = [
                'access_token' => $token,
                'title' => mb_substr($upload->title, 0, 250),
                'description' => $caption,
            ];

            if ($upload->scheduled_at && $upload->scheduled_at->isFuture() && $upload->scheduled_at->diffInMinutes(now()) >= 12) {
                $fields['published'] = 'false';
                $fields['scheduled_publish_time'] = (string) $upload->scheduled_at->timestamp;
            }

            $resp = $req->post('https://graph-video.facebook.com/'.self::GRAPH_VERSION."/{$pageId}/videos", $fields);

            if (! $resp->successful()) {
                $err = $resp->json('error.message') ?? 'Facebook video upload failed.';
                $upload->update(['facebook_status' => 'failed', 'facebook_error_message' => $err]);

                return ['ok' => false, 'error' => $err];
            }

            $fbVideoId = (string) ($resp->json('id') ?? '');
            $url = $fbVideoId !== '' ? "https://www.facebook.com/{$pageId}/videos/{$fbVideoId}" : "https://www.facebook.com/{$pageId}";

            $upload->update([
                'facebook_status' => 'uploaded',
                'facebook_video_id' => $fbVideoId,
                'facebook_error_message' => null,
            ]);

            return [
                'ok' => true,
                'facebook_video_id' => $fbVideoId,
                'url' => $url,
                'thumbnail_attached' => $hasThumb && $thumbHandle !== null,
            ];
        } catch (\Throwable $e) {
            $upload->update(['facebook_status' => 'failed', 'facebook_error_message' => $e->getMessage()]);

            return ['ok' => false, 'error' => $e->getMessage()];
        } finally {
            if (is_resource($videoHandle)) {
                fclose($videoHandle);
            }
            if (is_resource($thumbHandle)) {
                fclose($thumbHandle);
            }
        }
    }

    /**
     * Fetch Facebook Page summary plus per-video and per-post views, reactions, likes, comments & shares.
     *
     * @return array<string, mixed>
     */
    public function getPageAnalytics(int $limit = 15): array
    {
        $pageId = $this->getPageId();
        $token = $this->getPageAccessToken();

        if (! $pageId || ! $token) {
            return ['ok' => false, 'error' => 'Facebook Page not configured.'];
        }

        $limit = max(1, min(30, $limit));
        $base = 'https://graph.facebook.com/'.self::GRAPH_VERSION;

        try {
            $responses = Http::pool(fn ($pool) => [
                $pool->as('page')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(8)
                    ->timeout(15)
                    ->get("{$base}/{$pageId}", [
                        'fields' => 'id,name,followers_count,fan_count,picture{url}',
                        'access_token' => $token,
                    ]),
                $pool->as('videos')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(8)
                    ->timeout(15)
                    ->get("{$base}/{$pageId}/videos", [
                        'fields' => 'id,title,description,created_time,length,views,likes.limit(0).summary(true),comments.limit(0).summary(true),picture,permalink_url',
                        'limit' => $limit,
                        'access_token' => $token,
                    ]),
                $pool->as('posts')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(8)
                    ->timeout(15)
                    ->get("{$base}/{$pageId}/published_posts", [
                        'fields' => 'id,message,created_time,full_picture,permalink_url,reactions.limit(0).summary(true),comments.limit(0).summary(true),shares',
                        'limit' => $limit,
                        'access_token' => $token,
                    ]),
            ]);

            $pageResp = $responses['page'] ?? null;
            if (! $pageResp || $pageResp instanceof \Throwable || ! $pageResp->successful()) {
                $err = ($pageResp && ! ($pageResp instanceof \Throwable))
                    ? ($pageResp->json('error.message') ?? 'Failed to fetch Facebook Page info.')
                    : 'Facebook connection timeout.';

                return ['ok' => false, 'error' => $err];
            }

            $pageData = $pageResp->json() ?? [];
            $warnings = [];

            $videos = [];
            $vidResp = $responses['videos'] ?? null;
            if ($vidResp && ! ($vidResp instanceof \Throwable) && $vidResp->successful()) {
                foreach ($vidResp->json('data', []) as $v) {
                    $perm = $v['permalink_url'] ?? '';
                    $url = str_starts_with($perm, 'http') ? $perm : ($perm !== '' ? 'https://www.facebook.com'.$perm : "https://www.facebook.com/watch/?v={$v['id']}");
                    $videos[] = [
                        'id' => (string) ($v['id'] ?? ''),
                        'title' => trim((string) ($v['title'] ?? '')),
                        'caption' => mb_substr(trim((string) ($v['description'] ?? '')), 0, 140),
                        'thumbnail' => $v['picture'] ?? null,
                        'created_at' => $v['created_time'] ?? null,
                        'duration_seconds' => isset($v['length']) ? (int) round((float) $v['length']) : null,
                        'views' => (int) ($v['views'] ?? 0),
                        'likes' => (int) ($v['likes']['summary']['total_count'] ?? 0),
                        'comments' => (int) ($v['comments']['summary']['total_count'] ?? 0),
                        'url' => $url,
                    ];
                }
            } elseif ($vidResp && ! ($vidResp instanceof \Throwable)) {
                $warnings[] = 'Videos: '.($vidResp->json('error.message') ?? 'permission missing');
            }

            $posts = [];
            $postResp = $responses['posts'] ?? null;
            if ($postResp && ! ($postResp instanceof \Throwable) && $postResp->successful()) {
                foreach ($postResp->json('data', []) as $p) {
                    $posts[] = [
                        'id' => (string) ($p['id'] ?? ''),
                        'message' => mb_substr(trim((string) ($p['message'] ?? '')), 0, 160),
                        'thumbnail' => $p['full_picture'] ?? null,
                        'created_at' => $p['created_time'] ?? null,
                        'reactions' => (int) ($p['reactions']['summary']['total_count'] ?? 0),
                        'comments' => (int) ($p['comments']['summary']['total_count'] ?? 0),
                        'shares' => (int) ($p['shares']['count'] ?? 0),
                        'url' => $p['permalink_url'] ?? "https://www.facebook.com/{$pageId}",
                    ];
                }
            } elseif ($postResp && ! ($postResp instanceof \Throwable)) {
                $warnings[] = 'Posts: '.($postResp->json('error.message') ?? 'permission missing');
            }

            return [
                'ok' => true,
                'page' => [
                    'id' => $pageData['id'] ?? $pageId,
                    'name' => $pageData['name'] ?? 'Facebook Page',
                    'avatar' => $pageData['picture']['data']['url'] ?? null,
                    'followers' => (int) ($pageData['followers_count'] ?? 0),
                    'likes' => (int) ($pageData['fan_count'] ?? 0),
                ],
                'videos' => $videos,
                'posts' => $posts,
                'warnings' => $warnings,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Fetch deep Facebook video insights: unique reach, avg watch seconds, total watch time,
     * second-by-second retention curve, drop-off point, and reaction type breakdown.
     *
     * @return array<string, mixed>
     */
    public function getVideoDeepInsights(string $videoId): array
    {
        $token = $this->getPageAccessToken();
        if (! $token) {
            return ['ok' => false, 'error' => 'Facebook Page not configured.'];
        }

        $base = 'https://graph.facebook.com/'.self::GRAPH_VERSION;

        try {
            $metaResp = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->timeout(15)
                ->get("{$base}/{$videoId}", [
                    'fields' => 'id,title,description,length,views,created_time,permalink_url,likes.limit(0).summary(true),comments.limit(0).summary(true)',
                    'access_token' => $token,
                ]);
            $meta = $metaResp->successful() ? ($metaResp->json() ?? []) : [];
            $durationSec = isset($meta['length']) ? (int) round((float) $meta['length']) : null;

            $reelMetrics = [
                'fb_reels_total_plays',
                'fb_reels_replay_count',
                'blue_reels_play_count',
                'post_video_avg_time_watched',
                'post_video_view_time',
                'post_video_retention_graph',
                'post_video_likes_by_reaction_type',
                'post_video_followers',
                'post_video_social_actions',
            ];
            $videoMetrics = [
                'total_video_views',
                'total_video_avg_time_watched',
                'total_video_view_total_time',
                'total_video_10s_views',
                'total_video_complete_views',
                'total_video_retention_graph',
                'total_video_reactions_by_type_total',
            ];
            $allCandidates = array_merge($reelMetrics, $videoMetrics);

            // Query Reel metrics & standard Video metrics separately in parallel so a Reel never fails because of a Video-only metric (and vice versa)
            $batchResps = Http::pool(fn ($pool) => [
                $pool->as('reel')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(20)
                    ->get("{$base}/{$videoId}/video_insights", [
                        'metric' => implode(',', $reelMetrics),
                        'access_token' => $token,
                    ]),
                $pool->as('video')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->timeout(20)
                    ->get("{$base}/{$videoId}/video_insights", [
                        'metric' => implode(',', $videoMetrics),
                        'access_token' => $token,
                    ]),
            ]);

            $warnings = [];
            $metrics = [];
            $permMissing = false;
            $retryIndividual = [];

            foreach (['reel' => $reelMetrics, 'video' => $videoMetrics] as $group => $list) {
                $r = $batchResps[$group] ?? null;
                if ($r && ! ($r instanceof \Throwable) && $r->successful()) {
                    foreach ($r->json('data', []) as $row) {
                        $metrics[$row['name'] ?? ''] = $row['values'][0]['value'] ?? null;
                    }
                } elseif ($r && ! ($r instanceof \Throwable)) {
                    $status = $r->status();
                    $errMsg = (string) ($r->json('error.message') ?? '');
                    $errLower = strtolower($errMsg);
                    if ($status === 403 || str_contains($errLower, 'read_insights') || str_contains($errMsg, '#200') || str_contains($errMsg, '#10')) {
                        $permMissing = true;
                    } else {
                        $retryIndividual = array_merge($retryIndividual, $list);
                    }
                }
            }

            if (! empty($retryIndividual)) {
                $poolResps = Http::pool(fn ($pool) => collect($retryIndividual)->mapWithKeys(fn ($m) => [
                    $m => $pool->as($m)
                        ->withOptions(['force_ip_resolve' => 'v4'])
                        ->timeout(12)
                        ->get("{$base}/{$videoId}/video_insights", [
                            'metric' => $m,
                            'access_token' => $token,
                        ]),
                ])->all());
                foreach ($poolResps as $mName => $mResp) {
                    if ($mResp && ! ($mResp instanceof \Throwable) && $mResp->successful()) {
                        foreach ($mResp->json('data', []) as $row) {
                            $metrics[$row['name'] ?? $mName] = $row['values'][0]['value'] ?? null;
                        }
                    } elseif ($mResp && ! ($mResp instanceof \Throwable)) {
                        $errMsg = (string) ($mResp->json('error.message') ?? '');
                        if ($mResp->status() === 403 || str_contains(strtolower($errMsg), 'read_insights')) {
                            $permMissing = true;
                        }
                    }
                }
            }

            if (empty($metrics) && $permMissing) {
                $warnings[] = 'Add "read_insights" permission to your Meta Page Token (Extend -> me/accounts) to unlock Watch Time, Retention Drop-Off Curve, Replays & Reactions Breakdown!';
            }

            // Build normalized retention curve from Meta's Reel OR Video retention graph
            $curve = [];
            $rawGraph = $metrics['post_video_retention_graph'] ?? $metrics['total_video_retention_graph'] ?? null;
            if (is_array($rawGraph) && ! empty($rawGraph)) {
                $points = [];
                $keys = array_keys($rawGraph);
                $maxKey = max(1, (int) max($keys));
                foreach ($rawGraph as $k => $val) {
                    $idx = (int) $k;
                    $retain = round(((float) $val) * 100, 1);
                    $pct = round(($idx / $maxKey) * 100, 1);
                    $points[] = [
                        'pct' => $pct,
                        'seconds' => $durationSec ? round(($idx / $maxKey) * $durationSec, 1) : (float) $idx,
                        'retain' => min(120, max(0, $retain)),
                    ];
                }
                // Downsample if > 40 buckets for super crisp chart rendering
                $step = max(1, (int) ceil(count($points) / 40));
                for ($i = 0; $i < count($points); $i += $step) {
                    $curve[] = $points[$i];
                }
            }

            $avgWatchMs = $metrics['post_video_avg_time_watched'] ?? $metrics['total_video_avg_time_watched'] ?? null;
            $totalWatchMs = $metrics['post_video_view_time'] ?? $metrics['total_video_view_total_time'] ?? null;
            $views = (int) ($metrics['fb_reels_total_plays'] ?? $metrics['total_video_views'] ?? $meta['views'] ?? 0);
            $reach = (int) ($metrics['blue_reels_play_count'] ?? 0);
            $replays = (int) ($metrics['fb_reels_replay_count'] ?? 0);
            $complete = (int) ($metrics['total_video_complete_views'] ?? 0);
            $completionRate = ($views > 0 && $complete > 0) ? round(($complete / $views) * 100, 1) : null;

            // Compute avg watch seconds from totalWatchMs / views if Meta omitted the direct avg field
            $avgWatchSec = null;
            if ($avgWatchMs !== null && is_numeric($avgWatchMs) && (float) $avgWatchMs > 0) {
                $avgWatchSec = round(((float) $avgWatchMs) / 1000, 1);
            } elseif ($totalWatchMs !== null && is_numeric($totalWatchMs) && (float) $totalWatchMs > 0 && $views > 0) {
                $avgWatchSec = round(((float) $totalWatchMs) / 1000 / $views, 1);
            }

            $reactionsBreakdown = $metrics['post_video_likes_by_reaction_type']
                ?? $metrics['total_video_reactions_by_type_total']
                ?? null;
            if (! is_array($reactionsBreakdown) || empty($reactionsBreakdown)) {
                $reactionsBreakdown = null;
            }

            $socialActions = is_array($metrics['post_video_social_actions'] ?? null)
                ? $metrics['post_video_social_actions']
                : [];
            $followersGained = isset($metrics['post_video_followers']) && is_numeric($metrics['post_video_followers'])
                ? (int) $metrics['post_video_followers']
                : null;

            return [
                'ok' => true,
                'platform' => 'facebook',
                'media_id' => $videoId,
                'title' => trim((string) ($meta['title'] ?? '')) ?: mb_substr((string) ($meta['description'] ?? 'Facebook Video'), 0, 90),
                'duration_seconds' => $durationSec,
                'views' => $views,
                'reach' => $reach,
                'replays' => $replays,
                'views_10s' => (int) ($metrics['total_video_10s_views'] ?? 0),
                'complete_views' => $complete,
                'followers_gained' => $followersGained,
                'social_actions' => $socialActions,
                'avg_watch_seconds' => $avgWatchSec,
                'total_watch_seconds' => $totalWatchMs !== null ? (int) round(((float) $totalWatchMs) / 1000) : null,
                'completion_rate' => $completionRate,
                'likes' => (int) ($meta['likes']['summary']['total_count'] ?? 0),
                'comments' => (int) ($meta['comments']['summary']['total_count'] ?? 0),
                'metrics_keys' => array_keys($metrics),
                'daily' => [],
                'retention_curve' => $curve,
                'drop_off' => SocialAnalyticsStoreService::detectDropOff($curve, $durationSec),
                'reactions_breakdown' => $reactionsBreakdown,
                'warnings' => $warnings,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Fetch Meta Professional / Creator Dashboard metrics (28-day Reach, Video Views, Watch Time, Engagement & Follows).
     * Gracefully falls back to computed totals from live Reels/Videos when `read_insights` permission is missing.
     *
     * @return array<string, mixed>
     */
    public function getCreatorDashboard(int $days = 28): array
    {
        $pageId = $this->getPageId();
        $token = $this->getPageAccessToken();

        if (! $pageId || ! $token) {
            return ['ok' => false, 'error' => 'Facebook Page not configured.'];
        }

        $days = max(7, min(90, $days));
        $since = now()->subDays($days)->timestamp;
        $until = now()->timestamp;
        $base = 'https://graph.facebook.com/'.self::GRAPH_VERSION;

        $metricNames = [
            'page_total_media_view_unique',
            'page_media_view',
            'page_post_engagements',
            'page_video_views',
            'page_video_view_time',
            'page_daily_follows',
            'page_views_total',
        ];

        try {
            $responses = Http::pool(function ($pool) use ($base, $pageId, $since, $until, $token, $metricNames) {
                $reqs = [
                    $pool->as('page')
                        ->withOptions(['force_ip_resolve' => 'v4'])
                        ->timeout(15)
                        ->get("{$base}/{$pageId}", [
                            'fields' => 'id,name,followers_count,fan_count',
                            'access_token' => $token,
                        ]),
                    $pool->as('videos')
                        ->withOptions(['force_ip_resolve' => 'v4'])
                        ->timeout(15)
                        ->get("{$base}/{$pageId}/videos", [
                            'fields' => 'id,views,length,created_time,likes.limit(0).summary(true),comments.limit(0).summary(true)',
                            'limit' => 50,
                            'access_token' => $token,
                        ]),
                ];

                // Query each Page Insights metric individually so one deprecated metric never breaks the entire dashboard
                foreach ($metricNames as $metric) {
                    $reqs[] = $pool->as("ins_{$metric}")
                        ->withOptions(['force_ip_resolve' => 'v4'])
                        ->timeout(15)
                        ->get("{$base}/{$pageId}/insights", [
                            'metric' => $metric,
                            'period' => 'day',
                            'since' => $since,
                            'until' => $until,
                            'access_token' => $token,
                        ]);
                }

                return $reqs;
            });

            $pageResp = $responses['page'] ?? null;
            $pageData = ($pageResp && ! ($pageResp instanceof \Throwable) && $pageResp->successful())
                ? ($pageResp->json() ?? [])
                : [];

            // Compute guaranteed real totals directly from uploaded Page Videos / Reels
            $vidResp = $responses['videos'] ?? null;
            $vidItems = ($vidResp && ! ($vidResp instanceof \Throwable) && $vidResp->successful())
                ? ($vidResp->json('data', []))
                : [];

            $cutoff = now()->subDays($days);
            $recentVids = collect($vidItems)->filter(fn ($v) => ! empty($v['created_time']) && \Carbon\Carbon::parse($v['created_time'])->greaterThanOrEqualTo($cutoff));
            $allViews = (int) collect($vidItems)->sum(fn ($v) => (int) ($v['views'] ?? 0));
            $allLikes = (int) collect($vidItems)->sum(fn ($v) => (int) ($v['likes']['summary']['total_count'] ?? 0));
            $allComments = (int) collect($vidItems)->sum(fn ($v) => (int) ($v['comments']['summary']['total_count'] ?? 0));
            $recentViews = (int) $recentVids->sum(fn ($v) => (int) ($v['views'] ?? 0));
            $recentLikes = (int) $recentVids->sum(fn ($v) => (int) ($v['likes']['summary']['total_count'] ?? 0));
            $recentComments = (int) $recentVids->sum(fn ($v) => (int) ($v['comments']['summary']['total_count'] ?? 0));
            $avgViews = count($vidItems) > 0 ? (int) round($allViews / count($vidItems)) : 0;

            $warnings = [];
            $needsInsightsPerm = false;
            $insMap = [];
            $daily = [];
            $permError = null;
            $metricErrors = [];
            $metricsStatus = [];

            foreach ($metricNames as $metric) {
                $r = $responses["ins_{$metric}"] ?? null;
                if ($r && ! ($r instanceof \Throwable) && $r->successful()) {
                    $rows = $r->json('data', []);
                    $metricsStatus[$metric] = ['status' => $r->status(), 'rows' => count($rows)];
                    foreach ($rows as $row) {
                        $name = $row['name'] ?? $metric;
                        $vals = $row['values'] ?? [];
                        $sum = 0;
                        foreach ($vals as $entry) {
                            $val = is_numeric($entry['value'] ?? null) ? (float) $entry['value'] : 0;
                            $sum += $val;
                            $dateKey = substr((string) ($entry['end_time'] ?? ''), 0, 10);
                            if ($dateKey !== '') {
                                $daily[$dateKey][$name] = $val;
                            }
                        }
                        $insMap[$name] = $sum;
                    }
                } elseif ($r && ! ($r instanceof \Throwable)) {
                    $status = $r->status();
                    $errMsg = (string) ($r->json('error.message') ?? '');
                    $errCode = $r->json('error.code');
                    $metricsStatus[$metric] = ['status' => $status, 'code' => $errCode, 'error' => $errMsg];
                    $errLower = strtolower($errMsg);
                    if ($status === 403 || str_contains($errLower, 'read_insights') || str_contains($errMsg, '#200') || str_contains($errMsg, '#10')) {
                        $needsInsightsPerm = true;
                        $permError = $permError ?: $errMsg;
                    } elseif ($errMsg !== '') {
                        $metricErrors[] = "{$metric}: {$errMsg}";
                    }
                } else {
                    $metricsStatus[$metric] = ['status' => 0, 'error' => $r instanceof \Throwable ? $r->getMessage() : 'timeout'];
                }
            }

            if (empty($insMap)) {
                if ($needsInsightsPerm) {
                    $warnings[] = 'Add "read_insights" permission to your Meta Page Token (Extend -> me/accounts) for exact Reach, Watch Hours & Net Follows. Showing real computed totals from your uploaded Reels/Videos right now!';
                } elseif (! empty($metricErrors)) {
                    $warnings[] = 'Meta Insights API returned no active metrics. Showing real computed totals from your uploaded Reels/Videos right now! ('.$metricErrors[0].')';
                } else {
                    $warnings[] = 'Meta returned empty Page Insights (data: []) — verify the saved Page Token has "read_insights" permission and try generating a fresh extended Page Token.';
                }
            }

            $reachVal = $insMap['page_total_media_view_unique'] ?? null;
            $videoViewsVal = $insMap['page_video_views'] ?? ($insMap['page_media_view'] ?? null);
            $watchHours = isset($insMap['page_video_view_time'])
                ? round(((float) $insMap['page_video_view_time']) / 3600000, 2) // ms -> hours
                : null;

            $dailyList = collect($daily)->sortKeys()->map(fn ($m, $date) => [
                'date' => $date,
                'reach' => (int) ($m['page_total_media_view_unique'] ?? 0),
                'video_views' => (int) ($m['page_video_views'] ?? $m['page_media_view'] ?? 0),
                'engagement' => (int) ($m['page_post_engagements'] ?? 0),
                'follows' => (int) ($m['page_daily_follows'] ?? 0),
                'page_views' => (int) ($m['page_views_total'] ?? 0),
            ])->values()->all();

            return [
                'ok' => true,
                'days' => $days,
                'needs_insights_permission' => $needsInsightsPerm && empty($insMap),
                'page_name' => $pageData['name'] ?? 'Deshi Buzz BD',
                'followers' => (int) ($pageData['followers_count'] ?? 0),
                'page_likes' => (int) ($pageData['fan_count'] ?? 0),
                'period' => [
                    'reach' => $reachVal !== null ? (int) $reachVal : null,
                    'media_views' => isset($insMap['page_media_view']) ? (int) $insMap['page_media_view'] : null,
                    'video_views' => $videoViewsVal !== null ? (int) $videoViewsVal : $recentViews,
                    'watch_hours' => $watchHours,
                    'engagement' => isset($insMap['page_post_engagements']) ? (int) $insMap['page_post_engagements'] : ($recentLikes + $recentComments),
                    'new_follows' => isset($insMap['page_daily_follows']) ? (int) $insMap['page_daily_follows'] : null,
                    'page_views' => isset($insMap['page_views_total']) ? (int) $insMap['page_views_total'] : null,
                    'recent_video_count' => $recentVids->count(),
                ],
                'computed_totals' => [
                    'videos_analyzed' => count($vidItems),
                    'total_views' => $allViews,
                    'total_likes' => $allLikes,
                    'total_comments' => $allComments,
                    'avg_views_per_video' => $avgViews,
                    'engagement_rate' => $allViews > 0 ? round((($allLikes + $allComments) / $allViews) * 100, 2) : 0,
                ],
                'metrics_loaded' => array_keys($insMap),
                'metrics_status' => $metricsStatus,
                'daily' => $dailyList,
                'warnings' => $warnings,
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }
}
