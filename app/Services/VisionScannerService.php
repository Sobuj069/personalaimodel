<?php

namespace App\Services;

use App\Models\AssistantSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class VisionScannerService
{
    public function __construct(
        private WebSearchService $webSearch,
    ) {}

    /**
     * Analyze an uploaded or camera-captured image using Groq Llama 4 Vision (primary)
     * with automatic failover to Gemini Vision, then enrich with live Web/Wikipedia search.
     */
    public function scan(string $imageBytes, string $mimeType, string $mode = 'auto', string $userPrompt = ''): array
    {
        $groqKey = AssistantSetting::getValue('groq_api_key', config('services.groq.api_key'));
        $geminiKey = AssistantSetting::getValue('gemini_api_key', config('services.gemini.api_key'));

        if (empty($groqKey) && empty($geminiKey)) {
            return [
                'ok' => false,
                'error' => 'Vision scanner requires a Groq Turbo Key or Gemini Neural Key in System Config.',
            ];
        }

        $b64 = base64_encode($imageBytes);
        $instruction = $this->buildScannerPrompt($mode, $userPrompt);

        $rawResult = null;
        $usedEngine = null;
        $errors = [];

        if (! empty($groqKey)) {
            $groqRes = $this->callGroqVision($groqKey, $b64, $mimeType, $instruction);
            if ($groqRes['ok']) {
                $rawResult = $groqRes['text'];
                $usedEngine = $groqRes['engine'];
            } else {
                $errors[] = 'Groq Vision: '.$groqRes['error'];
            }
        }

        if ($rawResult === null && ! empty($geminiKey)) {
            $gemRes = $this->callGeminiVision($geminiKey, $b64, $mimeType, $instruction);
            if ($gemRes['ok']) {
                $rawResult = $gemRes['text'];
                $usedEngine = $gemRes['engine'];
            } else {
                $errors[] = 'Gemini Vision: '.$gemRes['error'];
            }
        }

        if ($rawResult === null) {
            return [
                'ok' => false,
                'error' => implode(' | ', $errors) ?: 'Vision analysis failed. Please retry.',
            ];
        }

        $parsed = $this->parseJsonReply($rawResult);

        // Enrich with live Wikipedia + Google News search when applicable
        $webResults = [];
        $searchQuery = trim((string) ($parsed['search_query'] ?? ''));
        if ($searchQuery !== '' && ! in_array($parsed['category'] ?? '', ['private_person', 'visiting_card'], true)) {
            try {
                $search = $this->webSearch->search($searchQuery, 5);
                if (! empty($search['ok']) && ! empty($search['results'])) {
                    $webResults = array_slice($search['results'], 0, 5);
                }
            } catch (\Throwable $e) {
                Log::warning('VisionScanner live web search failed', ['error' => $e->getMessage()]);
            }
        }

        return [
            'ok' => true,
            'engine' => $usedEngine,
            'subject' => $parsed['subject'],
            'category' => $parsed['category'],
            'summary_bn' => $parsed['summary_bn'],
            'details' => $parsed['details'],
            'contact' => $parsed['contact'],
            'search_query' => $searchQuery,
            'web_results' => $webResults,
        ];
    }

    private function buildScannerPrompt(string $mode, string $userPrompt): string
    {
        $rawOwner = trim((string) AssistantSetting::getValue('owner_name', 'সবুজ'));
        $ownerName = ($rawOwner === '' || in_array(strtolower($rawOwner), ['boss', 'owner'], true)) ? 'সবুজ' : $rawOwner;
        $tz = (string) config('app.timezone', 'Asia/Dhaka');
        $nowFull = now()->timezone($tz)->format('l, d F Y, h:i A (Y-m-d, P').", {$tz})";
        $modeHint = match ($mode) {
            'card' => 'The user is scanning a VISITING CARD / BUSINESS CARD or document. Extract every visible contact detail (name, title, company, phone, email, website) accurately into the `contact` object.',
            'landmark' => 'Focus on identifying the landmark, building, location, or historical site and give a clean canonical English `search_query` for Wikipedia/Google.',
            'object' => 'Focus on identifying the product, gadget, brand, model, book, vehicle, plant, or object and provide a clean English `search_query` to fetch live specs/prices.',
            default => 'Auto-detect what is in the image: product/gadget, landmark, code/error screenshot, visiting/business card, food/plant, book, or well-known public landmark/figure.',
        };

        $extra = trim($userPrompt) !== '' ? "\nUser's specific question: {$userPrompt}" : '';

        return <<<PROMPT
You are Q.U.B.I.T. Vision Intelligence assisting {$ownerName}.
LIVE SYSTEM CLOCK: {$nowFull}.
{$modeHint}{$extra}

ANTI-HALLUCINATION RULE: Only report text, names, numbers, and dates that are clearly visible in the image (or use empty string if uncertain). Never invent or guess unseen dates, prices, or identities.
PRIVACY RULE: Never guess or invent the identity or social media profile of an ordinary private individual. If the image only shows an unrecognized private person, set `category` to "private_person", `search_query` to "", and politely explain in natural spoken Bangla that for privacy you don't identify private people from the internet, and suggest enrolling them in the Personal Face ID Vault if they have consent.

Return ONLY valid JSON (no markdown code fences) with this exact schema:
{
  "subject": "Short English title of the main subject",
  "category": "product|gadget|landmark|visiting_card|document|code|food|plant|public_figure|private_person|scene",
  "search_query": "Clean canonical English search query for Wikipedia/Google (or empty string if not searchable)",
  "summary_bn": "Relaxed, natural Dhaka/Savar/Khulna everyday spoken Bangla for {$ownerName} (2-3 short casual sentences, friendly 'তুমি/তোমার', NEVER stiff shuddho/bookish Bangla, NEVER 'বস/আপনি', don't spam his name every time)",
  "details": ["Short bullet fact 1 in Bangla or English", "Short bullet fact 2", "Short bullet fact 3"],
  "contact": {"name": "", "title": "", "company": "", "phone": "", "email": "", "website": ""}
}
PROMPT;
    }

    private function callGroqVision(string $apiKey, string $b64, string $mimeType, string $prompt): array
    {
        $models = [
            'meta-llama/llama-4-scout-17b-16e-instruct',
            'meta-llama/llama-4-maverick-17b-128e-instruct',
        ];
        $lastErr = 'Groq vision unavailable';

        foreach ($models as $model) {
            try {
                $resp = Http::withHeaders([
                    'Authorization' => 'Bearer '.$apiKey,
                    'Content-Type' => 'application/json',
                ])
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(6)
                    ->timeout(25)
                    ->post('https://api.groq.com/openai/v1/chat/completions', [
                        'model' => $model,
                        'temperature' => 0.3,
                        'max_tokens' => 800,
                        'messages' => [
                            [
                                'role' => 'user',
                                'content' => [
                                    ['type' => 'text', 'text' => $prompt],
                                    [
                                        'type' => 'image_url',
                                        'image_url' => ['url' => "data:{$mimeType};base64,{$b64}"],
                                    ],
                                ],
                            ],
                        ],
                    ]);

                if ($resp->successful()) {
                    $text = trim((string) ($resp->json('choices.0.message.content') ?? ''));
                    if ($text !== '') {
                        return ['ok' => true, 'text' => $text, 'engine' => 'QUBIT-VISION-TURBO'];
                    }
                }
                $lastErr = $resp->json('error.message') ?: ('HTTP '.$resp->status());
            } catch (\Throwable $e) {
                $lastErr = $e->getMessage();
            }
        }

        return ['ok' => false, 'error' => $lastErr];
    }

    private function callGeminiVision(string $apiKey, string $b64, string $mimeType, string $prompt): array
    {
        $models = ['gemini-3.5-flash-lite', 'gemini-3.6-flash'];
        $lastErr = 'Gemini vision unavailable';

        foreach ($models as $model) {
            try {
                $resp = Http::withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(6)
                    ->timeout(25)
                    ->post('https://generativelanguage.googleapis.com/v1beta/interactions', [
                        'model' => $model,
                        'store' => false,
                        'input' => [[
                            'type' => 'user_input',
                            'content' => [
                                ['type' => 'text', 'text' => $prompt],
                                ['type' => 'image', 'data' => $b64, 'mime_type' => $mimeType],
                            ],
                        ]],
                    ]);

                if ($resp->successful()) {
                    $parts = [];
                    foreach ($resp->json('outputs') ?? [] as $out) {
                        if (($out['type'] ?? '') === 'text' && ! empty($out['text'])) {
                            $parts[] = $out['text'];
                        }
                    }
                    foreach ($resp->json('steps') ?? [] as $step) {
                        if (($step['type'] ?? '') === 'model_output') {
                            foreach ($step['content'] ?? [] as $p) {
                                if (($p['type'] ?? '') === 'text' && ! empty($p['text'])) {
                                    $parts[] = $p['text'];
                                }
                            }
                        }
                    }
                    $text = trim(implode("\n", $parts));
                    if ($text !== '') {
                        return ['ok' => true, 'text' => $text, 'engine' => 'QUBIT-VISION-NEURAL'];
                    }
                }
                $lastErr = $resp->json('error.message') ?: ('HTTP '.$resp->status());
            } catch (\Throwable $e) {
                $lastErr = $e->getMessage();
            }
        }

        return ['ok' => false, 'error' => $lastErr];
    }

    private function parseJsonReply(string $raw): array
    {
        $clean = trim($raw);
        if (preg_match('/```(?:json)?\s*(\{.*?\})\s*```/is', $clean, $m)) {
            $clean = $m[1];
        } elseif (preg_match('/(\{.*\})/s', $clean, $m)) {
            $clean = $m[1];
        }

        $decoded = json_decode($clean, true);
        if (! is_array($decoded)) {
            return [
                'subject' => 'Visual Scan Result',
                'category' => 'scene',
                'search_query' => '',
                'summary_bn' => trim($raw),
                'details' => [],
                'contact' => null,
            ];
        }

        $contact = is_array($decoded['contact'] ?? null) ? array_filter($decoded['contact'], fn ($v) => trim((string) $v) !== '') : [];

        return [
            'subject' => trim((string) ($decoded['subject'] ?? 'Visual Scan Result')),
            'category' => trim((string) ($decoded['category'] ?? 'scene')),
            'search_query' => trim((string) ($decoded['search_query'] ?? '')),
            'summary_bn' => trim((string) ($decoded['summary_bn'] ?? '')),
            'details' => array_values(array_filter(is_array($decoded['details'] ?? null) ? $decoded['details'] : [])),
            'contact' => ! empty($contact) ? $contact : null,
        ];
    }
}
