<?php

namespace App\Services;

use App\Models\SocialMetricSnapshot;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SocialAnalyticsStoreService
{
    public function __construct(
        private GoogleIntegrationService $google,
        private FacebookIntegrationService $facebook,
    ) {}

    /**
     * Take a permanent daily snapshot of YouTube + Facebook channel & video metrics.
     *
     * @return array<string, mixed>
     */
    public function recordDailySnapshot(int $limit = 25): array
    {
        $today = now()->toDateString();
        $saved = ['youtube' => 0, 'facebook' => 0];
        $errors = [];

        $yt = $this->google->getYouTubeAnalytics($limit);
        if (! empty($yt['ok'])) {
            $ch = $yt['channel'] ?? [];
            if (! empty($ch['id'])) {
                SocialMetricSnapshot::updateOrCreate(
                    [
                        'platform' => 'youtube',
                        'record_type' => 'channel',
                        'media_id' => (string) $ch['id'],
                        'recorded_date' => $today,
                    ],
                    [
                        'title' => mb_substr((string) ($ch['title'] ?? ''), 0, 290),
                        'views' => (int) ($ch['total_views'] ?? 0),
                        'subscribers' => (int) ($ch['subscribers'] ?? 0),
                        'raw_json' => $ch,
                    ]
                );
                $saved['youtube']++;
            }

            foreach ($yt['videos'] ?? [] as $v) {
                if (empty($v['id'])) {
                    continue;
                }
                SocialMetricSnapshot::updateOrCreate(
                    [
                        'platform' => 'youtube',
                        'record_type' => 'video',
                        'media_id' => (string) $v['id'],
                        'recorded_date' => $today,
                    ],
                    [
                        'title' => mb_substr((string) ($v['title'] ?? ''), 0, 290),
                        'url' => $v['url'] ?? null,
                        'published_at' => ! empty($v['published_at']) ? Carbon::parse($v['published_at']) : null,
                        'views' => (int) ($v['views'] ?? 0),
                        'likes' => (int) ($v['likes'] ?? 0),
                        'reactions' => (int) ($v['likes'] ?? 0),
                        'comments' => (int) ($v['comments'] ?? 0),
                        'duration_seconds' => $v['duration_seconds'] ?? null,
                        'raw_json' => $v,
                    ]
                );
                $saved['youtube']++;
            }
        } else {
            $errors[] = 'YouTube: '.($yt['error'] ?? 'not connected');
        }

        $fb = $this->facebook->getPageAnalytics($limit);
        if (! empty($fb['ok'])) {
            $pg = $fb['page'] ?? [];
            if (! empty($pg['id'])) {
                SocialMetricSnapshot::updateOrCreate(
                    [
                        'platform' => 'facebook',
                        'record_type' => 'channel',
                        'media_id' => (string) $pg['id'],
                        'recorded_date' => $today,
                    ],
                    [
                        'title' => mb_substr((string) ($pg['name'] ?? ''), 0, 290),
                        'subscribers' => (int) ($pg['followers'] ?? 0),
                        'likes' => (int) ($pg['likes'] ?? 0),
                        'raw_json' => $pg,
                    ]
                );
                $saved['facebook']++;
            }

            foreach ($fb['videos'] ?? [] as $v) {
                if (empty($v['id'])) {
                    continue;
                }
                SocialMetricSnapshot::updateOrCreate(
                    [
                        'platform' => 'facebook',
                        'record_type' => 'video',
                        'media_id' => (string) $v['id'],
                        'recorded_date' => $today,
                    ],
                    [
                        'title' => mb_substr((string) ($v['title'] ?: $v['caption'] ?? 'Facebook Video'), 0, 290),
                        'url' => $v['url'] ?? null,
                        'published_at' => ! empty($v['created_at']) ? Carbon::parse($v['created_at']) : null,
                        'views' => (int) ($v['views'] ?? 0),
                        'likes' => (int) ($v['likes'] ?? 0),
                        'reactions' => (int) ($v['likes'] ?? 0),
                        'comments' => (int) ($v['comments'] ?? 0),
                        'duration_seconds' => $v['duration_seconds'] ?? null,
                        'raw_json' => $v,
                    ]
                );
                $saved['facebook']++;
            }

            foreach ($fb['posts'] ?? [] as $p) {
                if (empty($p['id'])) {
                    continue;
                }
                SocialMetricSnapshot::updateOrCreate(
                    [
                        'platform' => 'facebook',
                        'record_type' => 'post',
                        'media_id' => (string) $p['id'],
                        'recorded_date' => $today,
                    ],
                    [
                        'title' => mb_substr((string) ($p['message'] ?? 'Facebook Post'), 0, 290),
                        'url' => $p['url'] ?? null,
                        'published_at' => ! empty($p['created_at']) ? Carbon::parse($p['created_at']) : null,
                        'reactions' => (int) ($p['reactions'] ?? 0),
                        'likes' => (int) ($p['reactions'] ?? 0),
                        'comments' => (int) ($p['comments'] ?? 0),
                        'shares' => (int) ($p['shares'] ?? 0),
                        'raw_json' => $p,
                    ]
                );
                $saved['facebook']++;
            }
        } else {
            $errors[] = 'Facebook: '.($fb['error'] ?? 'not connected');
        }

        return [
            'ok' => true,
            'recorded_date' => $today,
            'saved' => $saved,
            'total_records' => SocialMetricSnapshot::count(),
            'errors' => $errors,
        ];
    }

    /**
     * Save deep retention & watch-time analytics for a specific video into today's snapshot.
     *
     * @param  array<string, mixed>  $deep
     */
    public function persistDeepMetrics(string $platform, string $mediaId, array $deep): void
    {
        if (empty($deep['ok'])) {
            return;
        }

        SocialMetricSnapshot::updateOrCreate(
            [
                'platform' => $platform,
                'record_type' => 'video',
                'media_id' => $mediaId,
                'recorded_date' => now()->toDateString(),
            ],
            [
                'views' => (int) ($deep['views'] ?? 0),
                'reach' => (int) ($deep['reach'] ?? 0),
                'likes' => (int) ($deep['likes'] ?? 0),
                'reactions' => (int) ($deep['likes'] ?? 0),
                'comments' => (int) ($deep['comments'] ?? 0),
                'avg_watch_seconds' => $deep['avg_watch_seconds'] ?? null,
                'total_watch_seconds' => $deep['total_watch_seconds'] ?? null,
                'duration_seconds' => $deep['duration_seconds'] ?? null,
                'completion_rate' => $deep['completion_rate'] ?? null,
                'drop_off_label' => $deep['drop_off']['label'] ?? null,
                'retention_json' => $deep['retention_curve'] ?? null,
                'reactions_breakdown' => $deep['reactions_breakdown'] ?? null,
            ]
        );
    }

    /**
     * Compute the steepest audience retention drop-off window from a normalized curve.
     *
     * @param  array<int, array{pct: float, seconds: float|null, retain: float}>  $curve
     * @return array<string, mixed>|null
     */
    public static function detectDropOff(array $curve, ?int $durationSeconds = null): ?array
    {
        if (count($curve) < 3) {
            return null;
        }

        $maxDrop = 0.0;
        $from = null;
        $to = null;

        for ($i = 1; $i < count($curve); $i++) {
            $drop = $curve[$i - 1]['retain'] - $curve[$i]['retain'];
            if ($drop > $maxDrop) {
                $maxDrop = $drop;
                $from = $curve[$i - 1];
                $to = $curve[$i];
            }
        }

        if (! $from || ! $to || $maxDrop <= 0) {
            return null;
        }

        $s0 = $from['seconds'] !== null ? round($from['seconds']) : ($durationSeconds ? round($from['pct'] / 100 * $durationSeconds) : null);
        $s1 = $to['seconds'] !== null ? round($to['seconds']) : ($durationSeconds ? round($to['pct'] / 100 * $durationSeconds) : null);

        $timeRange = ($s0 !== null && $s1 !== null)
            ? sprintf('%d:%02d–%d:%02d', intdiv((int) $s0, 60), ((int) $s0) % 60, intdiv((int) $s1, 60), ((int) $s1) % 60)
            : sprintf('%.0f%%–%.0f%%', $from['pct'], $to['pct']);

        return [
            'from_pct' => $from['pct'],
            'to_pct' => $to['pct'],
            'from_seconds' => $s0,
            'to_seconds' => $s1,
            'drop_percent' => round($maxDrop, 1),
            'label' => "Biggest drop-off at {$timeRange} (-".round($maxDrop, 1).'% viewers left)',
        ];
    }

    /**
     * Build date-wise trend & full A-to-Z historical research payload.
     *
     * @return array<string, mixed>
     */
    public function getHistory(int $days = 30, ?string $platform = null, ?string $mediaId = null): array
    {
        $query = SocialMetricSnapshot::query()->orderBy('recorded_date');
        if ($days > 0) {
            $query->where('recorded_date', '>=', now()->subDays($days)->toDateString());
        }
        if ($platform && in_array($platform, ['youtube', 'facebook'], true)) {
            $query->where('platform', $platform);
        }
        if ($mediaId) {
            $query->where('media_id', $mediaId);
        }

        /** @var Collection<int, SocialMetricSnapshot> $rows */
        $rows = $query->get();

        // Aggregate date-wise views & reach across videos/channels
        $daily = $rows
            ->groupBy(fn (SocialMetricSnapshot $r) => $r->recorded_date->toDateString())
            ->map(function (Collection $dayRows, string $date): array {
                $ytVideos = $dayRows->where('platform', 'youtube')->where('record_type', 'video');
                $fbVideos = $dayRows->where('platform', 'facebook')->where('record_type', 'video');
                $ytCh = $dayRows->where('platform', 'youtube')->where('record_type', 'channel')->first();
                $fbCh = $dayRows->where('platform', 'facebook')->where('record_type', 'channel')->first();

                return [
                    'date' => $date,
                    'yt_views' => (int) ($ytCh->views ?? $ytVideos->sum('views')),
                    'yt_subscribers' => (int) ($ytCh->subscribers ?? 0),
                    'yt_likes' => (int) $ytVideos->sum('likes'),
                    'fb_views' => (int) $fbVideos->sum('views'),
                    'fb_followers' => (int) ($fbCh->subscribers ?? 0),
                    'fb_likes' => (int) $fbVideos->sum('likes'),
                    'fb_comments' => (int) $fbVideos->sum('comments'),
                    'total_views' => (int) (($ytCh->views ?? $ytVideos->sum('views')) + $fbVideos->sum('views')),
                    'total_reach' => (int) $dayRows->where('record_type', 'video')->sum('reach'),
                ];
            })
            ->values()
            ->all();

        // Latest snapshot per video for A-to-Z research table
        $latestVideos = SocialMetricSnapshot::query()
            ->whereIn('record_type', ['video', 'post'])
            ->when($platform && in_array($platform, ['youtube', 'facebook'], true), fn ($q) => $q->where('platform', $platform))
            ->orderByDesc('recorded_date')
            ->orderByDesc('views')
            ->get()
            ->unique(fn (SocialMetricSnapshot $r) => $r->platform.':'.$r->media_id)
            ->sortByDesc('views')
            ->values()
            ->map(fn (SocialMetricSnapshot $r) => [
                'platform' => $r->platform,
                'record_type' => $r->record_type,
                'media_id' => $r->media_id,
                'title' => $r->title,
                'url' => $r->url,
                'published_at' => $r->published_at?->toIso8601String(),
                'recorded_date' => $r->recorded_date->toDateString(),
                'views' => $r->views,
                'reach' => $r->reach,
                'likes' => $r->likes,
                'reactions' => $r->reactions,
                'comments' => $r->comments,
                'shares' => $r->shares,
                'avg_watch_seconds' => $r->avg_watch_seconds,
                'duration_seconds' => $r->duration_seconds,
                'completion_rate' => $r->completion_rate,
                'drop_off_label' => $r->drop_off_label,
            ])
            ->all();

        // Compute best posting day-of-week & hour (Dhaka time) from stored videos!
        $byHour = [];
        $byDay = [];
        foreach ($latestVideos as $v) {
            if (empty($v['published_at'])) {
                continue;
            }
            $dt = Carbon::parse($v['published_at'])->setTimezone(config('app.timezone', 'Asia/Dhaka'));
            $hKey = $dt->format('H:00');
            $dKey = $dt->format('l');
            $byHour[$hKey][] = $v['views'];
            $byDay[$dKey][] = $v['views'];
        }
        $avgHour = collect($byHour)->map(fn ($arr) => (int) round(array_sum($arr) / count($arr)))->sortDesc();
        $avgDay = collect($byDay)->map(fn ($arr) => (int) round(array_sum($arr) / count($arr)))->sortDesc();

        return [
            'ok' => true,
            'days' => $days,
            'total_records' => SocialMetricSnapshot::count(),
            'tracked_dates' => count($daily),
            'daily' => $daily,
            'videos' => $latestVideos,
            'insights' => [
                'best_hour' => $avgHour->keys()->first(),
                'best_hour_avg_views' => $avgHour->first() ?? 0,
                'best_day' => $avgDay->keys()->first(),
                'best_day_avg_views' => $avgDay->first() ?? 0,
                'top_video' => $latestVideos[0] ?? null,
            ],
        ];
    }
}
