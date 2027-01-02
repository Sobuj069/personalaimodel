<?php

namespace App\Services;

use App\Models\BrainChunk;
use App\Models\BrainSource;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class BrainKnowledgeService
{
    private const CHUNK_SIZE = 900;

    private const CHUNK_OVERLAP = 150;

    /**
     * Common English/Banglish/Bangla filler words excluded from scoring.
     *
     * @var array<int, string>
     */
    private const STOPWORDS = [
        'the', 'is', 'are', 'was', 'were', 'be', 'been', 'being', 'a', 'an', 'and', 'or', 'but',
        'in', 'on', 'at', 'to', 'for', 'of', 'with', 'by', 'from', 'as', 'into', 'about', 'what',
        'which', 'who', 'whom', 'how', 'when', 'where', 'why', 'can', 'could', 'will', 'would',
        'should', 'do', 'does', 'did', 'have', 'has', 'had', 'me', 'my', 'mine', 'you', 'your',
        'this', 'that', 'these', 'those', 'it', 'its', 'tell', 'give', 'show', 'find', 'search',
        'ami', 'amar', 'amake', 'amaky', 'tmi', 'tumi', 'tomar', 'amar', 'er', 'ar', 'oi', 'ae',
        'ei', 'ki', 'kono', 'bolo', 'bol', 'daw', 'dao', 'de', 'koro', 'kor', 'hobe', 'ache',
        'asy', 'theke', 'theky', 'niye', 'niya', 'jodi', 'ta', 'ti', 'tae', 'shomporke', 'kotha',
        'আমার', 'আমি', 'তুমি', 'তোমার', 'কী', 'কি', 'কে', 'কোথায়', 'কেন', 'কিভাবে', 'কবে', 'এবং',
        'বা', 'কিন্তু', 'একটা', 'একটি', 'এই', 'সেই', 'ওই', 'থেকে', 'নিয়ে', 'দিয়ে', 'করে', 'করো',
        'বলো', 'বলে', 'দাও', 'হবে', 'হয়', 'আছে', 'ছিল', 'না', 'নাই', 'নেই', 'তার', 'তাদের',
    ];

    public function ingestText(
        string $title,
        string $rawContent,
        string $category = 'general',
        string $sourceType = 'text',
        ?string $originRef = null,
    ): BrainSource {
        $cleanTitle = trim($title);
        $cleanContent = $this->cleanUtf8($rawContent);

        if ($cleanTitle === '') {
            $cleanTitle = 'Untitled Knowledge '.now()->format('Y-m-d H:i');
        }
        if (mb_strlen($cleanContent) < 5) {
            throw new RuntimeException('Content is too short. Add meaningful text or data to store in Brain.');
        }

        if (! in_array($category, BrainSource::CATEGORIES, true)) {
            $category = 'general';
        }
        if (! in_array($sourceType, ['text', 'file', 'url'], true)) {
            $sourceType = 'text';
        }

        $chunks = $this->chunkText($cleanContent);

        return DB::transaction(function () use ($cleanTitle, $category, $sourceType, $originRef, $cleanContent, $chunks): BrainSource {
            $source = BrainSource::create([
                'title' => mb_substr($cleanTitle, 0, 200),
                'category' => $category,
                'source_type' => $sourceType,
                'origin_ref' => $originRef ? mb_substr($originRef, 0, 500) : null,
                'raw_content' => $cleanContent,
                'char_count' => mb_strlen($cleanContent),
                'chunk_count' => count($chunks),
            ]);

            $now = now();
            $rows = [];
            foreach ($chunks as $idx => $chunkText) {
                $tokens = $this->tokenize($cleanTitle.' '.$chunkText);
                $rows[] = [
                    'brain_source_id' => $source->id,
                    'chunk_index' => $idx,
                    'content' => $chunkText,
                    'keywords' => mb_substr(implode(' ', array_slice(array_unique($tokens), 0, 120)), 0, 2000),
                    'char_count' => mb_strlen($chunkText),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 100) as $batch) {
                BrainChunk::insert($batch);
            }

            return $source;
        });
    }

    public function ingestFile(UploadedFile $file, ?string $title = null, string $category = 'document'): BrainSource
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $origName = $file->getClientOriginalName();
        $path = $file->getRealPath();

        if (! $path || ! is_file($path)) {
            throw new RuntimeException('Uploaded file could not be read.');
        }

        $extracted = match ($ext) {
            'pdf' => $this->extractTextFromPdf($path),
            'txt', 'md', 'csv', 'json', 'log', 'sql', 'xml', 'html', 'htm', 'php', 'js', 'ts', 'py', 'css', 'yaml', 'yml', 'ini' => (string) file_get_contents($path),
            default => throw new RuntimeException("Unsupported file type .{$ext}. Upload TXT, MD, CSV, JSON, PDF, LOG, SQL, HTML, or code files."),
        };

        if (in_array($ext, ['html', 'htm'], true)) {
            $extracted = $this->htmlToReadableText($extracted);
        }

        $clean = $this->cleanUtf8($extracted);
        if (mb_strlen($clean) < 5) {
            throw new RuntimeException('Could not extract readable text from this file (scanned image PDFs need OCR first).');
        }

        $finalTitle = trim((string) $title);
        if ($finalTitle === '') {
            $finalTitle = pathinfo($origName, PATHINFO_FILENAME) ?: $origName;
        }

        return $this->ingestText($finalTitle, $clean, $category, 'file', $origName);
    }

    public function ingestUrl(string $url, ?string $title = null, string $category = 'web'): BrainSource
    {
        $url = trim($url);
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException('Enter a valid public http:// or https:// URL.');
        }

        // Block internal/private hosts to prevent SSRF
        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true) || str_ends_with($host, '.local')) {
            throw new RuntimeException('Private/local URLs cannot be imported into Brain.');
        }
        $ip = gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new RuntimeException('URL resolves to a private or reserved IP address.');
        }

        $response = Http::timeout(15)
            ->withHeaders(['User-Agent' => 'QUBIT-Brain-Importer/1.0'])
            ->get($url);

        if (! $response->successful()) {
            throw new RuntimeException("Could not fetch URL (HTTP {$response->status()}).");
        }

        $body = $response->body();
        $pageTitle = trim((string) $title);
        if ($pageTitle === '' && preg_match('/<title[^>]*>(.*?)<\/title>/is', $body, $m)) {
            $pageTitle = html_entity_decode(trim(strip_tags($m[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        if ($pageTitle === '') {
            $pageTitle = $host;
        }

        $readable = $this->htmlToReadableText($body);
        if (mb_strlen($readable) < 20) {
            throw new RuntimeException('Webpage returned very little readable text.');
        }

        return $this->ingestText($pageTitle, $readable, $category, 'url', $url);
    }

    /**
     * Search stored Brain chunks using weighted multi-term + exact-phrase + title matching.
     *
     * @return array<int, array<string, mixed>>
     */
    public function search(string $query, int $limit = 5, float $minScore = 1.2): array
    {
        $query = trim($this->cleanUtf8($query));
        if ($query === '' || ! BrainSource::exists()) {
            return [];
        }

        $tokens = array_values(array_unique($this->tokenize($query)));
        if (empty($tokens)) {
            return [];
        }

        $queryLower = mb_strtolower($query);

        // Pre-filter candidate chunks in SQL for speed even on large brains
        $candidates = BrainChunk::with('source:id,title,category,source_type,origin_ref')
            ->where(function ($q) use ($tokens) {
                foreach (array_slice($tokens, 0, 8) as $tok) {
                    $q->orWhere('content', 'like', '%'.$tok.'%')
                        ->orWhere('keywords', 'like', '%'.$tok.'%');
                }
            })
            ->limit(250)
            ->get();

        // Fallback: check source titles if no chunk matched directly
        if ($candidates->isEmpty()) {
            $titleSources = BrainSource::query()
                ->where(function ($q) use ($tokens) {
                    foreach (array_slice($tokens, 0, 5) as $tok) {
                        $q->orWhere('title', 'like', '%'.$tok.'%');
                    }
                })
                ->pluck('id');

            if ($titleSources->isNotEmpty()) {
                $candidates = BrainChunk::with('source:id,title,category,source_type,origin_ref')
                    ->whereIn('brain_source_id', $titleSources)
                    ->where('chunk_index', '<=', 2)
                    ->limit(30)
                    ->get();
            }
        }

        if ($candidates->isEmpty()) {
            return [];
        }

        $scored = [];
        foreach ($candidates as $chunk) {
            $source = $chunk->source;
            if (! $source) {
                continue;
            }

            $contentLower = mb_strtolower($chunk->content);
            $titleLower = mb_strtolower($source->title);
            $score = 0.0;
            $matchedTerms = 0;

            if (mb_strlen($queryLower) >= 5 && str_contains($contentLower, $queryLower)) {
                $score += 6.0;
            }
            if (mb_strlen($queryLower) >= 4 && str_contains($titleLower, $queryLower)) {
                $score += 4.5;
            }

            foreach ($tokens as $tok) {
                $inContent = substr_count($contentLower, $tok);
                $inTitle = str_contains($titleLower, $tok);

                if ($inContent > 0 || $inTitle) {
                    $matchedTerms++;
                    // Length bonus gives slightly more weight to specific rare words
                    $weight = min(2.2, 0.8 + (mb_strlen($tok) / 8.0));
                    $score += min(4, $inContent) * $weight;
                    if ($inTitle) {
                        $score += 2.2 * $weight;
                    }
                }
            }

            // Bonus when multiple query terms appear together in the same chunk
            if ($matchedTerms > 1) {
                $score += ($matchedTerms / count($tokens)) * 3.5;
            }

            if ($score >= $minScore) {
                $scored[] = [
                    'source_id' => $source->id,
                    'source_title' => $source->title,
                    'category' => $source->category,
                    'source_type' => $source->source_type,
                    'origin_ref' => $source->origin_ref,
                    'chunk_index' => $chunk->chunk_index,
                    'score' => round($score, 2),
                    'matched_terms' => $matchedTerms,
                    'content' => $chunk->content,
                ];
            }
        }

        usort($scored, fn (array $a, array $b) => $b['score'] <=> $a['score']);
        $top = array_slice($scored, 0, max(1, $limit));

        if (! empty($top)) {
            $ids = array_values(array_unique(array_column($top, 'source_id')));
            BrainSource::whereIn('id', $ids)->update(['last_queried_at' => now()]);
        }

        return $top;
    }

    /**
     * Format matched Brain excerpts cleanly for LLM prompt injection.
     *
     * @param  array<int, array<string, mixed>>  $matches
     */
    public function formatContextForPrompt(array $matches): string
    {
        if (empty($matches)) {
            return '';
        }

        $blocks = [];
        foreach ($matches as $i => $m) {
            $n = $i + 1;
            $excerpt = mb_substr(trim((string) $m['content']), 0, 1200);
            $ref = ! empty($m['origin_ref']) ? " ({$m['origin_ref']})" : '';
            $blocks[] = "[Brain Source #{$n}: {$m['source_title']}{$ref} | category: {$m['category']} | score: {$m['score']}]\n{$excerpt}";
        }

        return implode("\n\n---\n\n", $blocks);
    }

    /**
     * @return array<int, string>
     */
    public function chunkText(string $text): array
    {
        $text = preg_replace("/\r\n?/", "\n", trim($text)) ?? trim($text);
        $len = mb_strlen($text);
        if ($len <= self::CHUNK_SIZE) {
            return [$text];
        }

        $chunks = [];
        $pos = 0;

        while ($pos < $len) {
            $end = min($len, $pos + self::CHUNK_SIZE);
            if ($end < $len) {
                $slice = mb_substr($text, $pos, self::CHUNK_SIZE);
                $breakPos = max(
                    (int) mb_strrpos($slice, "\n\n"),
                    (int) mb_strrpos($slice, "\n"),
                    (int) mb_strrpos($slice, '।'),
                    (int) mb_strrpos($slice, '. '),
                );
                if ($breakPos >= (int) (self::CHUNK_SIZE * 0.45)) {
                    $end = $pos + $breakPos + 1;
                }
            }

            $chunk = trim(mb_substr($text, $pos, $end - $pos));
            if ($chunk !== '') {
                $chunks[] = $chunk;
            }

            if ($end >= $len) {
                break;
            }

            $pos = max($pos + 1, $end - self::CHUNK_OVERLAP);
        }

        return $chunks ?: [$text];
    }

    /**
     * @return array<int, string>
     */
    public function tokenize(string $text): array
    {
        $lower = mb_strtolower($text);
        // Keep Unicode letters (Bangla + English), numbers, and common separators
        $cleaned = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $lower) ?? $lower;
        $parts = preg_split('/\s+/u', trim($cleaned)) ?: [];

        $tokens = [];
        foreach ($parts as $p) {
            if (mb_strlen($p) < 2) {
                continue;
            }
            if (in_array($p, self::STOPWORDS, true)) {
                continue;
            }
            $tokens[] = $p;
        }

        return $tokens;
    }

    private function htmlToReadableText(string $html): string
    {
        $clean = preg_replace('#<(script|style|noscript|svg|head|nav|footer)[^>]*>.*?</\1>#is', ' ', $html) ?? $html;
        $clean = preg_replace('#<(br|p|div|li|tr|h[1-6]|td|th)[^>]*>#i', "\n", $clean) ?? $clean;
        $text = strip_tags($clean);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    private function extractTextFromPdf(string $path): string
    {
        // Try pdftotext CLI when installed on server
        if (function_exists('shell_exec')) {
            $cmd = 'pdftotext '.escapeshellarg($path).' - 2>&1';
            $out = @shell_exec($cmd);
            if (is_string($out) && strlen(trim($out)) > 30 && ! str_contains($out, 'not recognized') && ! str_contains($out, 'not found')) {
                return $out;
            }
        }

        // Pure-PHP fallback parser for standard PDF text streams
        $raw = (string) file_get_contents($path);
        $texts = [];

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $streams)) {
            foreach ($streams[1] as $stream) {
                $decoded = @gzuncompress($stream);
                $data = $decoded !== false ? $decoded : $stream;
                if (preg_match_all('/\(([^()]*)\)\s*Tj/s', $data, $tj)) {
                    $texts[] = implode(' ', $tj[1]);
                }
                if (preg_match_all('/\[(.*?)\]\s*TJ/s', $data, $tjArr)) {
                    foreach ($tjArr[1] as $inner) {
                        if (preg_match_all('/\(([^()]*)\)/s', $inner, $parts)) {
                            $texts[] = implode('', $parts[1]);
                        }
                    }
                }
            }
        }

        $joined = implode("\n", $texts);
        $joined = str_replace(['\\(', '\\)', '\\\\', '\\n', '\\r'], ['(', ')', '\\', "\n", ''], $joined);

        return trim($joined);
    }

    private function cleanUtf8(string $input): string
    {
        if (! mb_check_encoding($input, 'UTF-8')) {
            $input = mb_convert_encoding($input, 'UTF-8', 'UTF-8, ISO-8859-1, Windows-1252');
        }
        $input = iconv('UTF-8', 'UTF-8//IGNORE', $input) ?: $input;

        return trim(preg_replace('/\x00/', '', $input) ?? $input);
    }
}
