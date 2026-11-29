<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WebSearchService
{
    /**
     * Fast parallel live search combining:
     * 1. Google News RSS (sorted newest-first with recent news boost)
     * 2. Wikipedia Live Summary API (full up-to-date intro paragraph for people/topics/leaders)
     * 3. DuckDuckGo Web Search
     * 4. Live Weather (when weather is asked)
     */
    public function search(string $query, int $limit = 6): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['ok' => false, 'error' => 'Search query cannot be empty.'];
        }

        $isWeather = (bool) preg_match('/\b(weather|abohawa|temperature|tapmatra|rain|brishti)\b/i', $query);

        $responses = Http::pool(function ($pool) use ($query, $isWeather) {
            $reqs = [
                // 1. Google News RSS (latest news & current roles/events)
                $pool->as('google_news_recent')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(8)
                    ->get('https://news.google.com/rss/search', [
                        'q' => $query.' when:60d',
                        'hl' => 'en',
                        'gl' => 'BD',
                        'ceid' => 'BD:en',
                    ]),

                $pool->as('google_news_all')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(8)
                    ->get('https://news.google.com/rss/search', [
                        'q' => $query,
                        'hl' => 'en',
                        'gl' => 'BD',
                        'ceid' => 'BD:en',
                    ]),

                // 2. Wikipedia Search + Full Current Intro Extracts (always reflects latest real-world status!)
                $pool->as('wiki')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(7)
                    ->withHeaders(['User-Agent' => 'QubitPersonalAI/1.0 (https://qubitai.smcloudit.top)'])
                    ->get('https://en.wikipedia.org/w/api.php', [
                        'action' => 'query',
                        'generator' => 'search',
                        'gsrsearch' => $query,
                        'gsrlimit' => 2,
                        'prop' => 'extracts',
                        'exintro' => 1,
                        'explaintext' => 1,
                        'exsentences' => 4,
                        'format' => 'json',
                    ]),

                // 3. DuckDuckGo Web Search
                $pool->as('web')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(8)
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                        'Accept-Language' => 'en-US,en;q=0.9,bn;q=0.8',
                    ])
                    ->get('https://html.duckduckgo.com/html/', ['q' => $query]),
            ];

            if ($isWeather) {
                $city = 'Dhaka';
                if (preg_match('/\b(dhaka|chittagong|chattogram|sylhet|rajshahi|khulna|barisal|rangpur|mymensingh|comilla|gazipur|london|dubai|new york|tokyo|kolkata|delhi)\b/i', $query, $cm)) {
                    $city = $cm[1];
                }
                $reqs[] = $pool->as('weather')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(4)
                    ->timeout(6)
                    ->get('https://wttr.in/'.rawurlencode($city), ['format' => 'j1']);
            }

            return $reqs;
        });

        $results = [];

        // 0. Live Weather card if requested
        if (isset($responses['weather']) && ! ($responses['weather'] instanceof \Throwable) && $responses['weather']->successful()) {
            $w = $responses['weather']->json();
            $cur = $w['current_condition'][0] ?? null;
            $area = $w['nearest_area'][0]['areaName'][0]['value'] ?? 'Current Location';
            if ($cur) {
                $desc = $cur['weatherDesc'][0]['value'] ?? '';
                $results[] = [
                    'source' => 'Live Weather',
                    'title' => "Live Weather in {$area}",
                    'snippet' => "Temperature: {$cur['temp_C']}°C (Feels like {$cur['FeelsLikeC']}°C), Condition: {$desc}, Humidity: {$cur['humidity']}%, Wind: {$cur['windspeedKmph']} km/h.",
                    'url' => 'https://wttr.in/'.rawurlencode($area),
                ];
            }
        }

        // 1. Live Up-To-Date Wikipedia Full Intro Summaries (sorted by search index)
        if (isset($responses['wiki']) && ! ($responses['wiki'] instanceof \Throwable) && $responses['wiki']->successful()) {
            $pages = $responses['wiki']->json('query.pages') ?? [];
            if (is_array($pages)) {
                usort($pages, fn ($a, $b) => ($a['index'] ?? 99) <=> ($b['index'] ?? 99));
                foreach ($pages as $page) {
                    $title = $this->cleanText((string) ($page['title'] ?? ''));
                    $extract = $this->cleanText((string) ($page['extract'] ?? ''));
                    if ($title !== '' && $extract !== '') {
                        $results[] = [
                            'source' => 'Wikipedia (Live Updated)',
                            'title' => $title,
                            'snippet' => mb_substr($extract, 0, 550),
                            'url' => 'https://en.wikipedia.org/wiki/'.rawurlencode(str_replace(' ', '_', $title)),
                        ];
                    }
                }
            }
        }

        // 2. Google News RSS — merge recent + general and STRICTLY SORT BY NEWEST pubDate FIRST!
        $newsItems = [];
        foreach (['google_news_recent', 'google_news_all'] as $key) {
            if (isset($responses[$key]) && ! ($responses[$key] instanceof \Throwable) && $responses[$key]->successful()) {
                $xml = @simplexml_load_string($responses[$key]->body());
                if ($xml && isset($xml->channel->item)) {
                    foreach ($xml->channel->item as $item) {
                        $title = $this->cleanText((string) $item->title);
                        $pub = trim((string) $item->pubDate);
                        $ts = $pub ? (strtotime($pub) ?: 0) : 0;
                        if ($title !== '' && ! isset($newsItems[$title])) {
                            $newsItems[$title] = [
                                'source' => 'Google News (Latest)',
                                'title' => $title,
                                'snippet' => $pub ? "Published: {$pub}" : 'Latest Google News',
                                'url' => trim((string) $item->link),
                                '_ts' => $ts,
                            ];
                        }
                    }
                }
            }
        }
        usort($newsItems, fn ($a, $b) => $b['_ts'] <=> $a['_ts']);
        foreach (array_slice($newsItems, 0, 5) as $ni) {
            unset($ni['_ts']);
            $results[] = $ni;
        }

        // 3. DuckDuckGo Web Search Results
        if (isset($responses['web']) && ! ($responses['web'] instanceof \Throwable) && $responses['web']->successful()) {
            $html = $responses['web']->body();
            if (preg_match_all('/<a[^>]+class="result__a"[^>]+href="([^"]+)"[^>]*>(.*?)<\/a>.*?class="result__snippet"[^>]*>(.*?)<\/a>/is', $html, $matches, PREG_SET_ORDER)) {
                foreach (array_slice($matches, 0, 4) as $m) {
                    $url = $this->cleanDdgUrl(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    $title = $this->cleanText($m[2]);
                    $snippet = $this->cleanText($m[3]);
                    if ($title !== '' && $snippet !== '') {
                        $results[] = [
                            'source' => 'Web',
                            'title' => $title,
                            'snippet' => $snippet,
                            'url' => $url,
                        ];
                    }
                }
            }
        }

        return [
            'ok' => true,
            'searched_at' => now()->toDateTimeString(),
            'query' => $query,
            'result_count' => count($results),
            'results' => array_slice($results, 0, max($limit, 8)),
        ];
    }

    private function cleanDdgUrl(string $url): string
    {
        if (preg_match('/uddg=([^&]+)/', $url, $m)) {
            return urldecode($m[1]);
        }

        return $url;
    }

    private function cleanText(string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
