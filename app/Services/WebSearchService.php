<?php

namespace App\Services;

use App\Models\AssistantSetting;
use Carbon\Carbon;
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

        $tz = (string) config('app.timezone', 'Asia/Dhaka');
        $now = now()->timezone($tz);
        $todayFull = $now->format('l, d F Y (Y-m-d), h:i A P T');

        // Normalize Banglish/Bangla filler words, typos & abbreviations into clean English search terms
        $normalizedQuery = $this->normalizeSearchQuery($query);

        // Clean canonical query specifically for Wikipedia Infobox lookup:
        // Strip filler words, and only strip standalone years when asking about an incumbent/office/weather/price
        $isOfficeOrStatusLookup = (bool) preg_match('/\b(prime minister|president|chief adviser|ceo|captain|coach|mayor|governor|minister|chairman|leader|weather|price|rate|capital)\b/i', $normalizedQuery)
            && ! preg_match('/\b(election|world cup|olympics|budget|summit|conference|tournament|cup|league|award|war|crisis|film|movie|release)\b/i', $normalizedQuery);

        $wikiStripPattern = $isOfficeOrStatusLookup
            ? '/\b(current|now|today|latest|who|what|when|where|is|are|was|the|of|in|for|2020|2021|2022|2023|2024|2025|2026|2027|2028|news)\b/i'
            : '/\b(current|now|today|latest|who|what|when|where|is|are|was|the|of|in|for|news)\b/i';

        $wikiQuery = trim((string) preg_replace($wikiStripPattern, '', $normalizedQuery));
        $wikiQuery = trim((string) preg_replace('/\s+/', ' ', $wikiQuery)) ?: $normalizedQuery;

        $hasBanglaScript = (bool) preg_match('/[\x{0980}-\x{09FF}]/u', $query);
        $isWeather = (bool) preg_match('/\b(weather|abohawa|temperature|tapmatra|rain|brishti)\b/i', $normalizedQuery);
        $geminiKey = AssistantSetting::getValue('gemini_api_key', config('services.gemini.api_key'));
        $useGoogleGrounding = ! empty($geminiKey) && ! Cache::has('google_grounding_cooldown');

        $responses = Http::pool(function ($pool) use ($query, $normalizedQuery, $wikiQuery, $hasBanglaScript, $isWeather, $useGoogleGrounding, $geminiKey, $todayFull) {
            $reqs = [
                // 1. Wikipedia Search -> Full Intro + Raw Section-0 Infobox + Revision Timestamp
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
                        'rvprop' => 'content|timestamp',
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
                                'text' => "Today's exact live date and time is {$todayFull}. Provide concise, verified, up-to-date factual search findings (preserving exact calendar dates, years, timestamps, and names — never guess or extrapolate dates) for: {$normalizedQuery}",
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
                        'snippet' => mb_substr($combined, 0, 1200),
                        'retrieved_at' => $now->toIso8601String(),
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
                    'snippet' => "As of {$now->format('Y-m-d h:i A T')}: Temperature: {$cur['temp_C']}°C (Feels like {$cur['FeelsLikeC']}°C), Condition: {$desc}, Humidity: {$cur['humidity']}%, Wind: {$cur['windspeedKmph']} km/h.",
                    'observed_at' => $now->toIso8601String(),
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
                    $wikiTsRaw = (string) ($page['revisions'][0]['timestamp'] ?? '');
                    $wikiUpdated = null;
                    if ($wikiTsRaw !== '') {
                        try {
                            $wikiUpdated = Carbon::parse($wikiTsRaw)->setTimezone($tz)->format('Y-m-d H:i P');
                        } catch (\Throwable) {
                            $wikiUpdated = $wikiTsRaw;
                        }
                    }

                    $infoboxFacts = $this->extractInfoboxFacts($rawWiki);

                    $snippetParts = [];
                    if ($infoboxFacts !== '') {
                        $snippetParts[] = "CURRENT LIVE FACTS: {$infoboxFacts}";
                    }
                    if ($extract !== '') {
                        $snippetParts[] = mb_substr($extract, 0, 520);
                    }
                    if ($wikiUpdated !== null) {
                        $snippetParts[] = "Wikipedia Page Updated: {$wikiUpdated}";
                    }

                    if ($title !== '' && ! empty($snippetParts)) {
                        $item = [
                            'source' => 'Wikipedia (Live Updated)',
                            'title' => $title,
                            'snippet' => implode(' | ', $snippetParts),
                            'url' => 'https://en.wikipedia.org/wiki/'.rawurlencode(str_replace(' ', '_', $title)),
                        ];
                        if ($wikiUpdated !== null) {
                            $item['updated_at'] = $wikiUpdated;
                        }
                        $results[] = $item;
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
                        $ts = 0;
                        $publishedIso = null;
                        $publishedDate = null;
                        $publishedHuman = null;

                        if ($pub !== '') {
                            try {
                                $dt = Carbon::parse($pub)->setTimezone($tz);
                                $ts = $dt->getTimestamp();
                                $publishedIso = $dt->toIso8601String();
                                $publishedDate = $dt->format('Y-m-d');
                                $publishedHuman = $dt->format('d M Y, h:i A T');
                            } catch (\Throwable) {
                                $ts = strtotime($pub) ?: 0;
                            }
                        }

                        if ($title !== '' && ! isset($newsItems[$title])) {
                            $snippet = $publishedDate
                                ? "Published: {$publishedDate} ({$publishedHuman} — {$pub})"
                                : ($pub !== '' ? "Published: {$pub}" : 'Latest Google News (date unavailable)');

                            $entry = [
                                'source' => 'Google News (Latest)',
                                'title' => $title,
                                'snippet' => $snippet,
                                'url' => trim((string) $item->link),
                                '_ts' => $ts,
                            ];
                            if ($publishedIso !== null) {
                                $entry['published_at'] = $publishedIso;
                                $entry['published_date'] = $publishedDate;
                            }
                            $newsItems[$title] = $entry;
                        }
                    }
                }
            }
        }
        usort($newsItems, function ($a, $b) {
            // Valid timestamps always rank ahead of undated items; newest first
            if ($a['_ts'] === 0 && $b['_ts'] > 0) {
                return 1;
            }
            if ($b['_ts'] === 0 && $a['_ts'] > 0) {
                return -1;
            }

            return $b['_ts'] <=> $a['_ts'];
        });
        foreach (array_slice($newsItems, 0, 5) as $ni) {
            unset($ni['_ts']);
            $results[] = $ni;
        }

        return [
            'ok' => true,
            'searched_at' => $now->format('Y-m-d H:i:s P'),
            'current_date' => $now->toDateString(),
            'current_day' => $now->format('l'),
            'current_time' => $now->format('h:i A T'),
            'timezone' => $tz,
            'query' => $query,
            'normalized_query' => $normalizedQuery,
            'result_count' => count($results),
            'results' => array_slice($results, 0, max($limit, 8)),
        ];
    }

    /**
     * Extract key up-to-date structured facts (incumbent, current leaders, dates, office, CEO, capital)
     * from a Wikipedia page's top Infobox wikitext, preserving Wikipedia date templates accurately.
     */
    private function extractInfoboxFacts(string $wikitext): string
    {
        if ($wikitext === '') {
            return '';
        }

        $pattern = '/^\|\s*(incumbent|incumbent1|incumbentsince|office|office1|term_start|term_start1|term_end|term_end1|assumed_office|predecessor|successor|leader_title1|leader_name1|leader_title2|leader_name2|leader_title3|leader_name3|prime_minister|chief_adviser|president|chairman|ceo|founder|founded|established|capital|currency|population_estimate|captain|coach|date|release_date|released|start_date|end_date|election_date|next_election|as_of|updated|status|born|died)\s*=\s*(.+)$/im';
        if (! preg_match_all($pattern, $wikitext, $matches, PREG_SET_ORDER)) {
            return '';
        }

        $facts = [];
        foreach (array_slice($matches, 0, 14) as $m) {
            $key = trim($m[1]);
            $val = $this->cleanInfoboxValue($m[2]);
            if ($val !== '' && mb_strlen($val) < 180) {
                $facts[] = "{$key}: {$val}";
            }
        }

        return implode('; ', $facts);
    }

    /**
     * Clean a Wikipedia Infobox field value while accurately formatting date and list templates.
     */
    private function cleanInfoboxValue(string $val): string
    {
        // Strip HTML comments and <ref> tags first
        $val = (string) preg_replace('/<!--.*?-->/s', '', $val);
        $val = (string) preg_replace('/<ref[^>]*>.*?<\/ref>/is', '', $val);
        $val = (string) preg_replace('/<ref[^>]*\/>/is', '', $val);

        // Preserve Wikipedia date templates BEFORE generic template cleanup!
        // Examples: {{start date and age|2026|02|17}}, {{Start date|2026|2|17|df=yes}}, {{birth date and age|1965|11|20}}
        $val = (string) preg_replace_callback(
            '/\{\{\s*(?:start|end|birth|death|release|film)?\s*date(?:\s+and\s+age)?\s*\|\s*(\d{4})(?:\s*\|\s*(\d{1,2}))?(?:\s*\|\s*(\d{1,2}))?[^}]*\}\}/i',
            function (array $dm): string {
                $year = $dm[1];
                $month = isset($dm[2]) && $dm[2] !== '' ? str_pad($dm[2], 2, '0', STR_PAD_LEFT) : null;
                $day = isset($dm[3]) && $dm[3] !== '' ? str_pad($dm[3], 2, '0', STR_PAD_LEFT) : null;

                if ($month !== null && $day !== null) {
                    return "{$year}-{$month}-{$day}";
                }
                if ($month !== null) {
                    return "{$year}-{$month}";
                }

                return $year;
            },
            $val
        );

        // {{as of|2026|11|30}} / {{as of|2026|11}} / {{as of|2026}}
        $val = (string) preg_replace_callback(
            '/\{\{\s*as\s+of\s*\|\s*(\d{4})(?:\s*\|\s*(\d{1,2}))?(?:\s*\|\s*(\d{1,2}))?[^}]*\}\}/i',
            function (array $dm): string {
                $parts = [$dm[1]];
                if (! empty($dm[2])) {
                    $parts[] = str_pad($dm[2], 2, '0', STR_PAD_LEFT);
                }
                if (! empty($dm[3])) {
                    $parts[] = str_pad($dm[3], 2, '0', STR_PAD_LEFT);
                }

                return 'as of '.implode('-', $parts);
            },
            $val
        );

        // Preserve simple wrapper templates like {{nowrap|...}}, {{small|...}}, {{ubl|a|b}}, {{plainlist|...}}
        $val = (string) preg_replace_callback(
            '/\{\{\s*(?:nowrap|small|big|ubl|unbulleted list|plainlist|flatlist|hlist)\s*\|([^{}]+)\}\}/i',
            fn (array $wm) => str_replace('|', ', ', $wm[1]),
            $val
        );

        // Unwrap [[Link|Label]] -> Label and [[Link]] -> Link
        $val = (string) preg_replace('/\[\[(?:[^|\]]+\|)?([^\]]+)\]\]/', '$1', $val);

        // Strip remaining generic templates safely (ignoring key=value options like df=yes)
        $val = (string) preg_replace_callback(
            '/\{\{([^{}]+)\}\}/',
            function (array $tm): string {
                $parts = array_values(array_filter(
                    array_map('trim', explode('|', $tm[1])),
                    fn (string $p) => $p !== '' && ! str_contains($p, '=')
                ));
                if (count($parts) <= 1) {
                    return '';
                }
                array_shift($parts);

                return implode(', ', $parts);
            },
            $val
        );

        return trim((string) preg_replace('/\s+/', ' ', strip_tags($val)), " \t\n\r\0\x0B|,");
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
