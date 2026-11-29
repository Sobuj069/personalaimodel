<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WebSearchService
{
    /**
     * Perform a fast, parallel live web search (DuckDuckGo Web + Google News RSS + Wikipedia API)
     * with zero extra API keys required.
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
                $pool->as('web')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(8)
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                        'Accept-Language' => 'en-US,en;q=0.9,bn;q=0.8',
                    ])
                    ->get('https://html.duckduckgo.com/html/', ['q' => $query]),

                $pool->as('google_news')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(8)
                    ->get('https://news.google.com/rss/search', [
                        'q' => $query,
                        'hl' => 'en',
                        'gl' => 'BD',
                        'ceid' => 'BD:en',
                    ]),

                $pool->as('wiki')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(6)
                    ->withHeaders(['User-Agent' => 'QubitPersonalAI/1.0'])
                    ->get('https://en.wikipedia.org/w/api.php', [
                        'action' => 'query',
                        'list' => 'search',
                        'srsearch' => $query,
                        'srlimit' => 3,
                        'format' => 'json',
                    ]),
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

        // 1. Web Search Results (DuckDuckGo HTML)
        if (isset($responses['web']) && ! ($responses['web'] instanceof \Throwable) && $responses['web']->successful()) {
            $html = $responses['web']->body();
            if (preg_match_all('/<a[^>]+class="result__a"[^>]+href="([^"]+)"[^>]*>(.*?)<\/a>.*?class="result__snippet"[^>]*>(.*?)<\/a>/is', $html, $matches, PREG_SET_ORDER)) {
                foreach (array_slice($matches, 0, $limit) as $m) {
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

        // 2. Google News RSS Results (Real-time news, prices, current events)
        if (isset($responses['google_news']) && ! ($responses['google_news'] instanceof \Throwable) && $responses['google_news']->successful()) {
            $xml = @simplexml_load_string($responses['google_news']->body());
            if ($xml && isset($xml->channel->item)) {
                $count = 0;
                foreach ($xml->channel->item as $item) {
                    if ($count >= 4) {
                        break;
                    }
                    $title = $this->cleanText((string) $item->title);
                    $pub = trim((string) $item->pubDate);
                    $link = trim((string) $item->link);
                    if ($title !== '') {
                        $results[] = [
                            'source' => 'Google News',
                            'title' => $title,
                            'snippet' => $pub ? "Published: {$pub}" : 'Latest news result',
                            'url' => $link,
                        ];
                        $count++;
                    }
                }
            }
        }

        // 3. Wikipedia Facts Fallback / Supplement
        if (count($results) < $limit && isset($responses['wiki']) && ! ($responses['wiki'] instanceof \Throwable) && $responses['wiki']->successful()) {
            foreach ($responses['wiki']->json('query.search') ?? [] as $w) {
                $results[] = [
                    'source' => 'Wikipedia',
                    'title' => $this->cleanText((string) ($w['title'] ?? '')),
                    'snippet' => $this->cleanText((string) ($w['snippet'] ?? '')),
                    'url' => 'https://en.wikipedia.org/wiki/'.rawurlencode(str_replace(' ', '_', (string) ($w['title'] ?? ''))),
                ];
            }
        }

        return [
            'ok' => true,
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
