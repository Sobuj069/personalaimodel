<?php

namespace App\Services;

use App\Models\AssistantSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WebSearchService
{
    /**
     * Fast parallel live search combining:
     * 1. Wikipedia Live Infobox (incumbent, leader, office, dates) + Full Intro Extract (0.8s, unlimited free!)
     * 2. Official Google Search Grounding (when backup quota available, with 30-min 429 cooldown)
     * 3. Google News RSS (strictly sorted newest pubDate first)
     * 4. Live Weather (when weather is asked)
     */
    public function search(string $query, int $limit = 6): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['ok' => false, 'error' => 'Search query cannot be empty.'];
        }

        // Normalize Banglish/Bangla filler words, typos & abbreviations into clean English search terms
        $normalizedQuery = $this->normalizeSearchQuery($query);

        // Clean canonical query specifically for Wikipedia Infobox lookup (strip years/filler words)
        $wikiQuery = trim((string) preg_replace('/\b(current|now|today|latest|who|what|when|where|is|are|was|the|of|in|for|2023|2024|2025|2026|2027|news)\b/i', '', $normalizedQuery));
        $wikiQuery = trim((string) preg_replace('/\s+/', ' ', $wikiQuery)) ?: $normalizedQuery;

        $hasBanglaScript = (bool) preg_match('/[\x{0980}-\x{09FF}]/u', $query);
        $isWeather = (bool) preg_match('/\b(weather|abohawa|temperature|tapmatra|rain|brishti)\b/i', $normalizedQuery);
        $geminiKey = AssistantSetting::getValue('gemini_api_key', config('services.gemini.api_key'));
        $useGoogleGrounding = ! empty($geminiKey) && ! Cache::has('google_grounding_cooldown');

        $responses = Http::pool(function ($pool) use ($query, $normalizedQuery, $wikiQuery, $hasBanglaScript, $isWeather, $useGoogleGrounding, $geminiKey) {
            $reqs = [
                // 1. Wikipedia Search -> Full Intro + Raw Section-0 Infobox (gives live incumbent / dates / office!)
                $pool->as('wiki')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(8)
                    ->withHeaders(['User-Agent' => 'QubitPersonalAI/1.0 (https://qubitai.smcloudit.top)'])
                    ->get('https://en.wikipedia.org/w/api.php', [
                        'action' => 'query',
                        'generator' => 'search',
                        'gsrsearch' => $wikiQuery,
                        'gsrlimit' => 3,
                        'prop' => 'extracts|revisions',
                        'exintro' => 1,
                        'explaintext' => 1,
                        'exsentences' => 4,
                        'rvprop' => 'content',
                        'rvslots' => 'main',
                        'rvsection' => 0,
                        'format' => 'json',
                    ]),

                // 2. Google News RSS (latest 60 days + general, merged & sorted newest first)
                $pool->as('google_news_recent')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(8)
                    ->get('https://news.google.com/rss/search', [
                        'q' => $normalizedQuery.' when:60d',
                        'hl' => 'en',
                        'gl' => 'BD',
                        'ceid' => 'BD:en',
                    ]),

                $pool->as('google_news_all')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(8)
                    ->get('https://news.google.com/rss/search', [
                        'q' => $normalizedQuery,
                        'hl' => 'en',
                        'gl' => 'BD',
                        'ceid' => 'BD:en',
                    ]),
            ];

            // 2b. Bangla Google News RSS when the user wrote in Bangla script
            if ($hasBanglaScript) {
                $reqs[] = $pool->as('google_news_bn')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(8)
                    ->get('https://news.google.com/rss/search', [
                        'q' => $query,
                        'hl' => 'bn',
                        'gl' => 'BD',
                        'ceid' => 'BD:bn',
                    ]);
            }

            // 3. Official Google Search Grounding (auto-skips on 429 cooldown for 30 min)
            if ($useGoogleGrounding) {
                $reqs[] = $pool->as('google_grounded')
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(10)
                    ->withHeaders([
                        'x-goog-api-key' => $geminiKey,
                        'Content-Type' => 'application/json',
                    ])
                    ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                        'model' => 'gemini-3.5-flash-lite',
                        'store' => false,
                        'generation_config' => ['thinking_level' => 'minimal'],
                        'tools' => [['type' => 'google_search']],
                        'input' => [[
                            'type' => 'user_input',
                            'content' => [[
                                'type' => 'text',
                                'text' => "Provide concise, verified, up-to-date factual search findings (with exact dates/names) for: {$normalizedQuery}",
                            ]],
                        ]],
                    ]);
            }

            // 4. Live Weather
            if ($isWeather) {
                $city = 'Dhaka';
                if (preg_match('/\b(dhaka|chittagong|chattogram|sylhet|rajshahi|khulna|barisal|rangpur|mymensingh|comilla|gazipur|london|dubai|new york|tokyo|kolkata|delhi)\b/i', $normalizedQuery, $cm)) {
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

        // 0. Official Live Google Search Grounded Summary (if available)
        if (isset($responses['google_grounded']) && ! ($responses['google_grounded'] instanceof \Throwable)) {
            $gr = $responses['google_grounded'];
            if ($gr->status() === 429) {
                Cache::put('google_grounding_cooldown', true, now()->addMinutes(30));
            } elseif ($gr->successful()) {
                $gText = [];
                foreach ($gr->json('outputs') ?? [] as $out) {
                    if (($out['type'] ?? '') === 'text' && ! empty($out['text'])) {
                        $gText[] = $out['text'];
                    }
                }
                foreach ($gr->json('steps') ?? [] as $s) {
                    if (($s['type'] ?? '') === 'model_output') {
                        foreach ($s['content'] ?? [] as $p) {
                            if (($p['type'] ?? '') === 'text' && ! empty($p['text'])) {
                                $gText[] = $p['text'];
                            }
                        }
                    }
                }
                $combined = trim(implode("\n", $gText));
                if ($combined !== '') {
                    $results[] = [
                        'source' => 'Live Google Search',
                        'title' => "Google Search Summary: {$query}",
                        'snippet' => mb_substr($combined, 0, 700),
                        'url' => 'https://www.google.com/search?q='.rawurlencode($query),
                    ];
                }
            }
        }

        // 1. Live Weather card if requested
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

        // 2. Wikipedia Live Infobox Facts + Full Current Intro (ALWAYS UP-TO-DATE!)
        if (isset($responses['wiki']) && ! ($responses['wiki'] instanceof \Throwable) && $responses['wiki']->successful()) {
            $pages = $responses['wiki']->json('query.pages') ?? [];
            if (is_array($pages)) {
                usort($pages, fn ($a, $b) => ($a['index'] ?? 99) <=> ($b['index'] ?? 99));
                foreach ($pages as $page) {
                    $title = $this->cleanText((string) ($page['title'] ?? ''));
                    $extract = $this->cleanText((string) ($page['extract'] ?? ''));
                    $rawWiki = (string) ($page['revisions'][0]['slots']['main']['*'] ?? '');
                    $infoboxFacts = $this->extractInfoboxFacts($rawWiki);

                    $snippetParts = [];
                    if ($infoboxFacts !== '') {
                        $snippetParts[] = "CURRENT LIVE FACTS: {$infoboxFacts}";
                    }
                    if ($extract !== '') {
                        $snippetParts[] = mb_substr($extract, 0, 480);
                    }

                    if ($title !== '' && ! empty($snippetParts)) {
                        $results[] = [
                            'source' => 'Wikipedia (Live Updated)',
                            'title' => $title,
                            'snippet' => implode(' | ', $snippetParts),
                            'url' => 'https://en.wikipedia.org/wiki/'.rawurlencode(str_replace(' ', '_', $title)),
                        ];
                    }
                }
            }
        }

        // 3. Google News RSS — merge recent + general + Bangla and STRICTLY SORT BY NEWEST pubDate FIRST!
        $newsItems = [];
        foreach (['google_news_recent', 'google_news_all', 'google_news_bn'] as $key) {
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

        return [
            'ok' => true,
            'searched_at' => now()->toDateTimeString(),
            'query' => $query,
            'result_count' => count($results),
            'results' => array_slice($results, 0, max($limit, 8)),
        ];
    }

    /**
     * Extract key up-to-date structured facts (incumbent, current leaders, dates, office, CEO, capital)
     * from a Wikipedia page's top Infobox wikitext.
     */
    private function extractInfoboxFacts(string $wikitext): string
    {
        if ($wikitext === '') {
            return '';
        }

        $pattern = '/^\|\s*(incumbent|incumbentsince|office|office1|term_start|term_end|predecessor|successor|leader_title1|leader_name1|leader_title2|leader_name2|leader_title3|leader_name3|prime_minister|chief_adviser|president|chairman|ceo|founder|capital|currency|population_estimate|captain|coach)\s*=\s*(.+)$/im';
        if (! preg_match_all($pattern, $wikitext, $matches, PREG_SET_ORDER)) {
            return '';
        }

        $facts = [];
        foreach (array_slice($matches, 0, 10) as $m) {
            $key = trim($m[1]);
            $val = $m[2];
            // Strip refs, wiki links, templates, HTML comments
            $val = preg_replace('/<!--.*?-->/s', '', $val);
            $val = preg_replace('/<ref[^>]*>.*?<\/ref>/is', '', (string) $val);
            $val = preg_replace('/<ref[^>]*\/>/is', '', (string) $val);
            $val = preg_replace('/\[\[(?:[^|\]]+\|)?([^\]]+)\]\]/', '$1', (string) $val);
            $val = preg_replace('/\{\{[^}]*\|([^{}|]+)\}\}/', '$1', (string) $val);
            $val = preg_replace('/\{\{[^{}]*\}\}/', '', (string) $val);
            $val = trim(preg_replace('/\s+/', ' ', strip_tags((string) $val)), " \t\n\r\0\x0B|");
            if ($val !== '' && strlen($val) < 120) {
                $facts[] = "{$key}: {$val}";
            }
        }

        return implode('; ', $facts);
    }

    /**
     * Normalize Banglish/Bangla filler words, common typos, and abbreviations
     * into clean English search terms so Wikipedia & Google News return accurate live results.
     */
    public function normalizeSearchQuery(string $query): string
    {
        $q = trim($query);
        // Strip punctuation
        $q = (string) preg_replace('/[?？!।,;:]+/u', ' ', $q);

        // Translate common Bangla script keywords -> clean English search terms
        $banglaMap = [
            'বাংলাদেশের' => 'Bangladesh',
            'বাংলাদেশে' => 'Bangladesh',
            'বাংলাদেশ' => 'Bangladesh',
            'প্রধানমন্ত্রী' => 'Prime Minister',
            'রাষ্ট্রপতি' => 'President',
            'প্রধান উপদেষ্টা' => 'Chief Adviser',
            'বর্তমান' => 'current',
            'বর্তমানে' => 'current',
            'আজকের' => 'today',
            'আবহাওয়া' => 'weather',
            'আবহাওয়া' => 'weather',
            'তাপমাত্রা' => 'temperature',
            'সোনার' => 'gold',
            'সোনা' => 'gold',
            'ডলার' => 'USD',
            'টাকা' => 'BDT',
            'দাম' => 'price',
            'মূল্য' => 'price',
            'রাজধানী' => 'capital',
            'ক্রিকেট' => 'cricket',
            'অধিনায়ক' => 'captain',
            'অধিনায়ক' => 'captain',
            'খবর' => 'news',
            'ভারতের' => 'India',
            'ভারত' => 'India',
            'যুক্তরাষ্ট্রের' => 'United States',
            'আমেরিকার' => 'United States',
            'ঢাকা' => 'Dhaka',
            'সালের' => '',
            'সাল' => '',
            'কে' => '',
            'কী' => '',
            'কি' => '',
            'কত' => '',
            'কোথায়' => '',
            'কোথায়' => '',
            'কবে' => '',
            'এর' => '',
        ];
        $q = str_replace(array_keys($banglaMap), array_values($banglaMap), $q);

        // Fix common English typos & Banglish domain terms
        $replacements = [
            '/\bbd\b/i' => 'Bangladesh',
            '/\bbangldesh\b/i' => 'Bangladesh',
            '/\b(usa|us)\b/i' => 'United States',
            '/\buk\b/i' => 'United Kingdom',
            '/\b(pm|prodhan\s*montri|prodhanmontri)\b/i' => 'Prime Minister',
            '/\bprime\s*minst[ea]?r\b/i' => 'Prime Minister',
            '/\bminst[ea]?r\b/i' => 'Minister',
            '/\b(rashtropoti|presidnt|presedent)\b/i' => 'President',
            '/\b(bortoman|bortomane|ekhonkar|ekhon)\b/i' => 'current',
            '/\b(abohawa|wether|weathr)\b/i' => 'weather',
            '/\b(shona|sonar|shonar)\b/i' => 'gold',
            '/\b(dam|daam)\b/i' => 'price',
            '/\b(rajdhani)\b/i' => 'capital',
            '/\b(khobor)\b/i' => 'news',
            '/\bgoverment\b/i' => 'government',
            '/\belecton\b/i' => 'election',
        ];
        $q = (string) preg_replace(array_keys($replacements), array_values($replacements), $q);

        // Remove Banglish grammar / question filler words that break English search engines
        $q = (string) preg_replace(
            '/\b(sal|saal|sall|shaler|saler|er|ar|r|k|ke|ki|koto|kothay|kobe|kemon|keno|kno|bol|bolo|bolto|janaw|janao|dekho|koro|kor|please|plz|ta|ti|te|ajker|ajke|ajk|amar|amr|tomar|tmr)\b/i',
            '',
            $q
        );

        $q = trim((string) preg_replace('/\s+/', ' ', $q));

        return $q !== '' ? $q : trim($query);
    }

    private function cleanText(string $html): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
