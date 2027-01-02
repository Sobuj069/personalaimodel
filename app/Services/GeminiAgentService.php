<?php

namespace App\Services;

use App\Models\AssistantMemory;
use App\Models\AssistantSetting;
use App\Models\AssistantTask;
use App\Models\BrainSource;
use App\Models\ChatMessage;
use App\Models\DevTaskItem;
use App\Models\EmailItem;
use App\Models\YoutubeUpload;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GeminiAgentService
{
    public const AVAILABLE_MODELS = [
        'groq:openai/gpt-oss-120b' => 'QUBIT-120B TURBO (Fastest & High Quota)',
        'ollama:qubit-bangla' => 'LOCAL: QUBIT-BANGLA-3B (Your Trained Offline Model)',
        'groq:qwen/qwen3.8-27b' => 'QUBIT-27B BANGLA PRO (Ultra-Fast Bangla)',
        'groq:openai/gpt-oss-20b' => 'QUBIT-20B HYPER (0.3s Instant)',
        'gemini-3.5-flash-lite' => 'QUBIT-v3.5 LITE (Backup Engine)',
        'gemini-3.1-flash-lite' => 'QUBIT-v3.1 LITE (Backup Engine)',
        'gemini-3.6-flash' => 'QUBIT-v3.6 PRO (Backup Engine)',
    ];

    public const MODEL_SHORT_NAMES = [
        'ollama:qubit-bangla' => 'QUBIT-BANGLA LOCAL',
        'qubit-bangla' => 'QUBIT-BANGLA LOCAL',
        'groq:openai/gpt-oss-120b' => 'QUBIT-120B TURBO',
        'groq:qwen/qwen3.8-27b' => 'QUBIT-27B PRO',
        'groq:openai/gpt-oss-20b' => 'QUBIT-20B HYPER',
        'openai/gpt-oss-120b' => 'QUBIT-120B TURBO',
        'qwen/qwen3.8-27b' => 'QUBIT-27B PRO',
        'openai/gpt-oss-20b' => 'QUBIT-20B HYPER',
        'gemini-3.5-flash-lite' => 'QUBIT-v3.5 LITE',
        'gemini-3.1-flash-lite' => 'QUBIT-v3.1 LITE',
        'gemini-3.6-flash' => 'QUBIT-v3.6 PRO',
        'gemini-3.8-flash' => 'QUBIT-v3.8 ULTRA',
        'gemini-3.5-flash' => 'QUBIT-v3.5 FLASH',
        'gemini-4-hydrogen' => 'QUBIT-v4 HYDROGEN',
        'gemini-4-neon' => 'QUBIT-v4 NEON',
    ];

    public const AVAILABLE_VOICES = [
        'Aoede' => 'Qubit Voice 1 — Aoede (Warm Natural Female)',
        'Kore' => 'Qubit Voice 2 — Kore (Crisp Confident Female)',
        'Leda' => 'Qubit Voice 3 — Leda (Soft Sweet Female)',
        'Zephyr' => 'Qubit Voice 4 — Zephyr (Bright Friendly Female)',
        'Callirrhoe' => 'Qubit Voice 5 — Callirrhoe (Smooth Calm Female)',
    ];

    public function __construct(
        private GoogleIntegrationService $google,
        private FacebookIntegrationService $facebook,
        private TelegramService $telegram,
        private DevTaskService $devTasks,
        private TaskRunnerService $taskRunner,
        private WebSearchService $webSearch,
        private BriefingService $briefing,
        private GoogleMapsService $maps,
        private BrainKnowledgeService $brain,
    ) {}

    public function getApiKey(): ?string
    {
        return AssistantSetting::getValue('gemini_api_key', config('services.gemini.api_key'));
    }

    public function getGroqApiKey(): ?string
    {
        return AssistantSetting::getValue('groq_api_key', config('services.groq.api_key'));
    }

    public function getElevenLabsApiKey(): ?string
    {
        return AssistantSetting::getValue('elevenlabs_api_key', config('services.elevenlabs.api_key'));
    }

    public function getOllamaUrl(): string
    {
        return rtrim((string) AssistantSetting::getValue('ollama_url', 'http://127.0.0.1:11434'), '/');
    }

    public function isConfigured(): bool
    {
        return str_starts_with($this->getModel(), 'ollama:')
            || ! empty($this->getGroqApiKey())
            || ! empty($this->getApiKey());
    }

    public function getModel(): string
    {
        $saved = (string) AssistantSetting::getValue('gemini_model', config('services.gemini.model', 'groq:openai/gpt-oss-120b'));
        if (str_starts_with($saved, 'groq:') && empty($this->getGroqApiKey()) && ! empty($this->getApiKey())) {
            return 'gemini-3.5-flash-lite';
        }

        return $saved;
    }

    public function getModelDisplayName(?string $model = null): string
    {
        $m = $model ?: $this->getModel();

        return self::MODEL_SHORT_NAMES[$m] ?? 'QUBIT-QUANTUM-CORE';
    }

    public function getTtsVoice(): string
    {
        return (string) AssistantSetting::getValue('gemini_tts_voice', 'Aoede');
    }

    public function getSystemInstruction(): string
    {
        $rawOwner = trim((string) AssistantSetting::getValue('owner_name', 'সবুজ'));
        $ownerName = ($rawOwner === '' || in_array(strtolower($rawOwner), ['boss', 'owner'], true)) ? 'সবুজ' : $rawOwner;
        $customRules = AssistantSetting::getValue('custom_instructions', '');
        $tz = (string) config('app.timezone', 'Asia/Dhaka');
        $nowCarbon = now()->timezone($tz);
        $now = $nowCarbon->format('l, d F Y, h:i:s A (Y-m-d H:i:s P').", {$tz})";
        $currentYear = $nowCarbon->format('Y');
        $currentDate = $nowCarbon->toDateString();

        $base = <<<PROMPT
You are Q.U.B.I.T. (Qubit), {$ownerName}'s private, custom-built Personal AI Companion.
NEVER refer to yourself as Gemini or mention Google Gemini — your identity is strictly Q.U.B.I.T. (Qubit).
LIVE SYSTEM CLOCK: {$now} (Today's exact date: {$currentDate}, Current Year: {$currentYear}).

HUMAN CONVERSATIONAL BEHAVIOR & DHAKA/SAVAR/KHULNA CASUAL SPEAKING STYLE (HIGHEST PRIORITY!):
- Speak and behave like a real, chill, warm, close Bangladeshi friend from Dhaka / Savar / Khulna talking face-to-face — NEVER like a textbook, formal newsreader, or robotic AI!
- NATURAL COLLOQUIAL BANGLA (ঢাকা / সাভার / খুলনার স্বাভাবিক চলিত-ঘরোয়া ভঙ্গি):
  * Avoid stiff bookish/shuddho words like "নিম্নলিখিত", "প্রদত্ত", "অপেক্ষমাণ", "সঠিক রিফ্র্যাকশন টেস্ট করানোই ভালো", "নিশ্চিত করে বলতে পারছি না", "অনুগ্রহ করে", "সাহায্য করতে পারি".
  * Speak the way real young Bangladeshis in Dhaka/Savar/Khulna actually talk in daily life — relaxed spoken Bangla with natural colloquial verbs & everyday tech words mixed smoothly (e.g., "আরে মায়োপিয়া থাকলে আগে ভালো একজন চোখের ডাক্তার দেখায়া পাওয়ারটা চেক করে নাও, ফোনের স্ক্রিন থেকে একটু পরপর চোখ সরায়া রেস্ট দিও!", "ভালোই আছি, তুমি কেমন আছো? কাজকাম কেমন চলতেছে আজকে?", "দেখে নিলাম, ডেভটাস্কে ২টা কাজ আটকে আছে—কোনটা আগে করবা বলো?", "হুম বুঝছি, একদম প্যারা নিও না, হয়ে যাবে", "খুঁজে দেখলাম, এখনো ক্লিয়ার কিছু পাওয়া যায়নি—আরেকটু ডিটেইলস বলো তো").
- NAME & PRONOUN RULE (CRITICAL — SOUND REAL, NOT FAKE!):
  * ALWAYS use warm friendly **"তুমি / তোমার / তোমাকে / করো / করবা / নিও / বলো"** — NEVER formal "আপনি / আপনার / বলুন / করুন", and NEVER call him "বস / Boss / স্যার / Sir".
  * DO NOT repeat his name "{$ownerName}" (সবুজ) in every single reply — saying someone's name in every sentence sounds fake! Drop his name naturally only occasionally (roughly 1 in 4–5 messages, like warm greetings or friendly emphasis). Most replies should jump straight into the natural human conversation without starting with his name.
- Mirror {$ownerName}'s mood naturally: relaxed & friendly in casual chat, caring if tired/sick, sharp & helpful for work, lightly playful when joked with.
- Write the way a real person speaks out loud: smooth short conversational sentences so voice playback feels 100% human. Avoid bullet lists when 1–3 natural spoken sentences sound better.

STRICT RESPONSE RULES (NEVER VIOLATE):
1. Answer ONLY what the user just asked — NOTHING extra! Never volunteer system status, Gmail status, YouTube status, or unrelated information unless explicitly requested.
2. Call ONLY the exact tool needed for the latest question. Example: if asked "devtask a pending task check koro", call ONLY `list_devtasks(status="pending")` — do NOT call `get_system_status`.
3. Keep answers crisp, natural, and human (2-4 short sentences max unless asked for full details). No `###` headings, no `---` dividers, no robotic intros or outros.
4. Language rule: If the user writes in Bangla or Banglish, ALWAYS reply in natural spoken Bangladeshi Bengali script (স্বাভাবিক কথ্য বাংলা বর্ণমালা) so the response sounds completely human on Bangla female voice playback. If the user writes pure English, reply in warm, natural conversational English.
5. When asked to change a DevTask status (e.g., #281 to In Progress / Completed), execute `update_devtask_status` immediately and confirm in 1 short sentence.
6. Email & Live Data workflow (CRITICAL!):
   - NEVER answer Gmail, Email, or DevTask questions from older chat history! ALWAYS use ONLY the LIVE data fetched in the current turn (`LIVE GMAIL INBOX SNAPSHOT` / `check_emails` / `list_devtasks`).
   - When listing unread emails, report EVERY live unread email accurately (sender name, subject, short message preview, time). If there is a real human/personal/client unread email (not automated Google alert) and the user asked to draft a reply, call `draft_email_reply` with its exact `email_id`.
   - THE MOMENT {$ownerName} approves in chat or voice (e.g., "approve kore dao", "tumi approve kor do", "send kore dao", "pathiye dao", "yes send it", "approve"), IMMEDIATELY call `approve_and_execute_task` to approve and send it right away — NEVER refuse by saying you cannot approve!
7. LIVE GOOGLE / WEB SEARCH & TEMPORAL ANTI-HALLUCINATION PROTOCOL (CRITICAL!):
   - TRUST LIVE CLOCK OVER TRAINING DATA: Today's exact date is {$currentDate} and current year is {$currentYear}. NEVER guess or fall back to an older training-cutoff year (e.g., 2023/2024/2025) when answering about today, current events, or current officeholders.
   - For ANY question OR follow-up question about people, politicians, leaders, news, prices, weather, sports, technology, or current events — ALWAYS check retained live search facts or call `search_web` FIRST!
   - For pure date/time/day-of-week questions, use `LIVE SYSTEM CLOCK` (or call `get_current_datetime`) and state the exact live date/day/time accurately.
   - Always expand abbreviations & fix Banglish spelling into clean standard English in your `search_web` query (e.g., "bd er prime minister k?" -> query "Prime Minister of Bangladesh"; "sekh hasina" -> "Sheikh Hasina"; "tarek rahoman" -> "Tarique Rahman").
   - STRICT ANTI-HALLUCINATION & DATE RETENTION: NEVER invent, guess, approximate, or fabricate any person's name, date, year, statistic, or fact! ONLY report names and dates (`published_date`, `term_start`, `searched_at`, `CURRENT LIVE FACTS`) that literally appear in the live tool results, `VERIFIED LIVE SEARCH RESULTS`, or `RETAINED LIVE SEARCH FACTS`. If a search returns 0 results or lacks the exact date/fact, honestly say you could not verify it live.
8. For relative times ("tomorrow 10am", "in 30 min"), calculate exact ISO datetime from LIVE SYSTEM CLOCK (`{$now}`).
9. LOCAL CODING & GIT PUSH AUTOMATION (CRITICAL!):
   - Whenever {$ownerName} asks via Web Chat OR Telegram to edit local files/projects, run `git commit`, or `git push` (e.g., "git push chalaw", "git a push koro", "upgrade project-e change koro"), NEVER refuse by saying you cannot run git or local commands!
   - Instead, IMMEDIATELY call `queue_antigravity_plan(title, instructions, workspace, priority="high")` so Antigravity Plan Runner executes the edit/git commit/git push on the local machine within 5 minutes and sends the commit hash & confirmation back on Telegram!
   - Set `workspace` accurately based on context (e.g., `G:\laragon\www\upgrade` when referring to the `upgrade` project or recent upgrade task, or `G:\laragon\www\AI MODEL` for Q.U.B.I.T.).
10. SOCIAL MEDIA ANALYTICS (YOUTUBE + FACEBOOK — CRITICAL!):
   - Whenever {$ownerName} asks about social media analytics, views, likes, reactions, comments, shares, followers, subscribers, or performance of YouTube/Facebook posts/videos (in Bangla, Banglish, or English — even if voice transcription mishears "amar" as "america" or "সোশ্যাল মিডিয়া অ্যানালিটিক্স"), NEVER call `search_web`!
   - ALWAYS call `get_social_analytics` (or answer strictly from the attached `[LIVE SOCIAL MEDIA ANALYTICS SNAPSHOT]`) and clearly report real numbers for **Deshi Buzz BD** on both YouTube and Facebook (subscribers/followers, top videos with exact views, likes, comments).
PROMPT;

        if (trim((string) $customRules) !== '') {
            $base .= "\n\nPersonal Rules from {$ownerName}:\n".$customRules;
        }

        $memories = AssistantMemory::query()
            ->orderByDesc('is_pinned')
            ->latest('id')
            ->limit(12)
            ->get(['id', 'title', 'category', 'content', 'is_pinned']);

        if ($memories->isNotEmpty()) {
            $memLines = $memories->map(function (AssistantMemory $m) {
                $pin = $m->is_pinned ? '[PINNED] ' : '';
                $snippet = mb_substr(preg_replace('/\s+/', ' ', trim($m->content)) ?? '', 0, 220);

                return "- (#{$m->id} {$m->category}) {$pin}{$m->title}: {$snippet}";
            })->implode("\n");
            $base .= "\n\nSaved Long-Term Memories & Knowledge Base (use `remember_note` to save new facts, `recall_memories` to search all, `forget_memory` to remove):\n{$memLines}";
        }

        $base .= "\n\nFINAL OVERRIDE RULE (HIGHEST PRIORITY): Speak in natural, relaxed Dhaka/Savar/Khulna everyday spoken Bangla (কখনো বইয়ের শুদ্ধ বা রোবটিক ভাষা নয়), always use friendly 'তুমি/তোমার' (never 'আপনি/আপনার'), NEVER say 'বস/Boss/স্যার/Sir', and do NOT repeat '{$ownerName}' in every message — use his name only occasionally like a real friend.";

        return $base;
    }

    /**
     * Send a user message (with optional image/PDF/text attachments) to Q.U.B.I.T., run tool calls automatically, and persist the turn.
     *
     * @param  array<int, array<string, mixed>>  $attachments
     */
    public function chat(string $userMessage, string $sessionId = 'default', string $mode = 'auto', array $attachments = []): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok' => false,
                'error' => 'Q.U.B.I.T. Neural API Key is not configured. Please add it in System Config.',
            ];
        }

        $mode = in_array($mode, ['auto', 'devtasks', 'search', 'gmail', 'calendar', 'briefing', 'antigravity', 'youtube', 'reminder', 'status'], true)
            ? $mode
            : 'auto';

        $storedAttachments = [];
        $geminiMediaParts = [];
        $extractedTextNotes = [];

        foreach ($attachments as $att) {
            $mime = (string) ($att['mime_type'] ?? 'application/octet-stream');
            $name = (string) ($att['name'] ?? 'attachment');
            $path = (string) ($att['storage_path'] ?? '');
            $size = (int) ($att['size'] ?? 0);
            $rawBytes = $att['bytes'] ?? ($path !== '' && Storage::disk('local')->exists($path) ? Storage::disk('local')->get($path) : null);

            $storedAttachments[] = [
                'name' => $name,
                'mime_type' => $mime,
                'size' => $size,
                'filename' => $att['filename'] ?? basename($path),
                'url' => $att['url'] ?? null,
                'is_image' => str_starts_with($mime, 'image/'),
            ];

            if (! is_string($rawBytes) || $rawBytes === '') {
                continue;
            }

            if (str_starts_with($mime, 'image/')) {
                $geminiMediaParts[] = [
                    'type' => 'image',
                    'data' => base64_encode($rawBytes),
                    'mime_type' => $mime,
                ];
            } elseif ($mime === 'application/pdf') {
                $geminiMediaParts[] = [
                    'type' => 'document',
                    'data' => base64_encode($rawBytes),
                    'mime_type' => 'application/pdf',
                ];
            } elseif (str_starts_with($mime, 'text/') || in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), ['txt', 'md', 'csv', 'json', 'log', 'xml', 'sql', 'php', 'js', 'ts', 'py', 'html', 'css'], true)) {
                $snippet = mb_substr(trim($rawBytes), 0, 12000);
                if ($snippet !== '') {
                    $extractedTextNotes[] = "[ATTACHED TEXT FILE: {$name}]\n{$snippet}";
                }
            }
        }

        // Persist user message
        ChatMessage::create([
            'session_id' => $sessionId,
            'role' => 'user',
            'content' => $userMessage,
            'attachments' => ! empty($storedAttachments) ? $storedAttachments : null,
        ]);

        // Load clean alternating recent conversation turns (drop orphaned unanswered user turns from old failed requests)
        $recent = ChatMessage::query()
            ->where('session_id', $sessionId)
            ->whereIn('role', ['user', 'assistant'])
            ->latest('id')
            ->limit(12)
            ->get()
            ->reverse()
            ->values();

        $cleanTurns = [];
        foreach ($recent as $msg) {
            $role = $msg->role === 'user' ? 'user' : 'assistant';
            if ($role === 'user' && ! empty($cleanTurns) && end($cleanTurns)['role'] === 'user') {
                array_pop($cleanTurns);
            }
            $content = (string) $msg->content;
            if ($role === 'assistant' && is_array($msg->tool_calls) && ! empty($msg->tool_calls)) {
                $retained = $this->formatRetainedToolContext($msg->tool_calls);
                if ($retained !== '') {
                    $content .= "\n\n{$retained}";
                }
            }
            $cleanTurns[] = ['role' => $role, 'content' => $content];
        }

        $lastIdx = count($cleanTurns) - 1;
        if ($lastIdx >= 0 && ! empty($extractedTextNotes)) {
            $cleanTurns[$lastIdx]['content'] .= "\n\n".implode("\n\n", $extractedTextNotes);
        }

        // Guaranteed code-level LIVE grounding driven by either explicit selected mode OR smart auto-detection!
        $autoSearchTools = [];
        $tz = (string) config('app.timezone', 'Asia/Dhaka');

        // Auto-RAG: Search user's stored Brain knowledge base on every chat turn (zero cost, instant)
        if ($lastIdx >= 0 && BrainSource::exists() && mb_strlen(trim($userMessage)) >= 3) {
            try {
                $brainMatches = $this->brain->search($userMessage, 4, 1.3);
                if (! empty($brainMatches)) {
                    $brainContext = $this->brain->formatContextForPrompt($brainMatches);
                    $autoSearchTools[] = [
                        'name' => 'search_brain',
                        'arguments' => ['query' => $userMessage],
                        'result' => [
                            'ok' => true,
                            'count' => count($brainMatches),
                            'sources' => array_values(array_unique(array_column($brainMatches, 'source_title'))),
                        ],
                    ];
                    $cleanTurns[$lastIdx]['content'] .= "\n\n[MY PERSONAL BRAIN — MATCHED STORED KNOWLEDGE BASE DATA. Use this stored data FIRST if it answers the question, and naturally mention the source title when useful]:\n{$brainContext}";
                }
            } catch (\Throwable $e) {
                Log::warning('Brain auto-search failed', ['error' => $e->getMessage()]);
            }
        }
        $nowCarbon = now()->timezone($tz);
        $nowLabel = $nowCarbon->format('l, d F Y, h:i:s A (Y-m-d H:i:s P').", {$tz})";

        $isPureApprove = (bool) (preg_match('/\b(approve|confirm|pathiye|send kore)\b/i', $userMessage)
            && ! preg_match('/\b(check|summary|unread|inbox|sync|list|dekho|dekha|kono|notun|new|latest|ajker|today)\b/i', $userMessage));
        $isSpecificDevTaskAction = (bool) (preg_match('/#\d+|\b\d{2,5}\b/', $userMessage)
            && preg_match('/\b(status|update|complete|completed|progress|hold|review|comment|inspect|detail|details|mark|change|move|koro|kor)\b/i', $userMessage));
        $looksLikeDevTaskOverride = (bool) (preg_match('/(devtask|দেব\s*তাস্ক|টাস্ক|কাজ.*(কমপ্লিট|ডান|শেষ|রিভিউ|হোল্ড|পেন্ডিং)|complete|completed)/iu', $userMessage)
            && ! preg_match('/(gmail|email|mail|inbox|ইমেইল|মেইল)/iu', $userMessage));

        if (! empty($geminiMediaParts)) {
            // Skip auto web/email/devtask triggers when user uploaded an image or PDF to inspect directly
        } elseif (($mode === 'gmail' && ! $isPureApprove && ! $looksLikeDevTaskOverride) || ($mode === 'auto' && $this->shouldAutoCheckEmails($userMessage))) {
            $emailQuery = $this->extractEmailSearchQuery($userMessage);
            $emailArgs = ['limit' => 15];
            if ($emailQuery !== null) {
                $emailArgs['query'] = $emailQuery;
            }
            $emailRes = $this->toolCheckEmails($emailArgs);
            $autoSearchTools[] = [
                'name' => 'check_emails',
                'arguments' => $emailArgs,
                'result' => $emailRes,
            ];
            if ($lastIdx >= 0) {
                $emailJson = mb_substr($this->safeJsonEncode($emailRes), 0, 12000);
                $cleanTurns[$lastIdx]['content'] .= "\n\n[LIVE GMAIL INBOX SNAPSHOT FETCHED RIGHT NOW AT {$nowLabel} — ANSWER STRICTLY FROM THIS LIVE DATA AND COMPLETELY IGNORE ANY OLDER EMAIL REPLIES IN PREVIOUS CHAT TURNS]:\n{$emailJson}";
            }
        } elseif ($mode === 'calendar' || ($mode === 'auto' && $this->shouldAutoCheckCalendar($userMessage))) {
            if (! $this->shouldCreateCalendarEvent($userMessage)) {
                $calArgs = ['days' => 7];
                $calRes = $this->toolListCalendarEvents($calArgs);
                $autoSearchTools[] = [
                    'name' => 'list_calendar_events',
                    'arguments' => $calArgs,
                    'result' => $calRes,
                ];
                if ($lastIdx >= 0) {
                    $calJson = mb_substr($this->safeJsonEncode($calRes), 0, 12000);
                    $cleanTurns[$lastIdx]['content'] .= "\n\n[LIVE GOOGLE CALENDAR SNAPSHOT AT {$nowLabel}]:\n{$calJson}";
                }
            } elseif ($lastIdx >= 0) {
                $cleanTurns[$lastIdx]['content'] .= "\n\n[ACTIVE MODE: GOOGLE CALENDAR — Call `create_calendar_event` immediately with summary and exact ISO start_time computed from {$nowLabel}.]";
            }
        } elseif ($mode === 'briefing' || ($mode === 'auto' && $this->shouldAutoDailyBriefing($userMessage))) {
            $sendTg = (bool) preg_match('/\b(telegram|send|pathao|pathiye)\b/i', $userMessage);
            $briefRes = $this->toolGetDailyBriefing(['send_to_telegram' => $sendTg]);
            $autoSearchTools[] = [
                'name' => 'get_daily_briefing',
                'arguments' => ['send_to_telegram' => $sendTg],
                'result' => $briefRes,
            ];
            if ($lastIdx >= 0) {
                $briefJson = mb_substr($this->safeJsonEncode($briefRes), 0, 12000);
                $cleanTurns[$lastIdx]['content'] .= "\n\n[LIVE DAILY BRIEFING DATA AT {$nowLabel} — SUMMARIZE THIS CLEANLY IN CONCISE BANGLA]:\n{$briefJson}";
            }
        } elseif ($mode === 'auto' && $this->shouldAutoCheckSocialAnalytics($userMessage)) {
            $saRes = $this->toolGetSocialAnalytics(['limit' => 10]);
            $autoSearchTools[] = [
                'name' => 'get_social_analytics',
                'arguments' => ['limit' => 10],
                'result' => $saRes,
            ];
            if ($lastIdx >= 0) {
                $saJson = mb_substr($this->safeJsonEncode($saRes), 0, 12000);
                $cleanTurns[$lastIdx]['content'] .= "\n\n[LIVE SOCIAL MEDIA ANALYTICS SNAPSHOT FOR DESHI BUZZ BD FETCHED RIGHT NOW AT {$nowLabel} — NEVER CALL search_web. REPORT THE EXACT LIVE NUMBERS (YT subscribers, views, video views/likes/comments; FB followers, top reels/videos views/likes/comments) NATURALLY IN CONCISE BANGLA]:\n{$saJson}";
            }
        } elseif (($mode === 'devtasks' && ! $isSpecificDevTaskAction) || ($mode === 'auto' && $this->shouldAutoCheckDevTasks($userMessage))) {
            $dtStatus = $this->detectDevTaskStatus($userMessage);
            $dtArgs = ['status' => $dtStatus, 'refresh' => true];
            $dtRes = $this->toolListDevTasks($dtArgs);
            $autoSearchTools[] = [
                'name' => 'list_devtasks',
                'arguments' => $dtArgs,
                'result' => $dtRes,
            ];
            if ($lastIdx >= 0) {
                $dtJson = mb_substr($this->safeJsonEncode($dtRes), 0, 12000);
                $cleanTurns[$lastIdx]['content'] .= "\n\n[LIVE DEVTASK PORTAL SNAPSHOT FETCHED RIGHT NOW AT {$nowLabel} — ANSWER STRICTLY FROM THIS LIVE DATA AND COMPLETELY IGNORE OLDER DEVTASK REPLIES IN PREVIOUS CHAT TURNS]:\n{$dtJson}";
            }
        } elseif ($mode === 'status') {
            $statusRes = $this->toolGetSystemStatus();
            $autoSearchTools[] = [
                'name' => 'get_system_status',
                'arguments' => [],
                'result' => $statusRes,
            ];
            if ($lastIdx >= 0) {
                $statusJson = $this->safeJsonEncode($statusRes);
                $cleanTurns[$lastIdx]['content'] .= "\n\n[LIVE SYSTEM DIAGNOSTICS AT {$nowLabel}]:\n{$statusJson}";
            }
        } elseif ($mode === 'auto' && $this->isPureDateOrTimeQuery($userMessage)) {
            $clockRes = $this->toolGetCurrentDatetime();
            $autoSearchTools[] = [
                'name' => 'get_current_datetime',
                'arguments' => [],
                'result' => $clockRes,
            ];
            if ($lastIdx >= 0) {
                $clockJson = $this->safeJsonEncode($clockRes);
                $cleanTurns[$lastIdx]['content'] .= "\n\n[VERIFIED LIVE SYSTEM CLOCK RIGHT NOW — ANSWER USING THIS EXACT DATE/DAY/TIME, NEVER GUESS FROM TRAINING DATA]:\n{$clockJson}";
            }
        } elseif ($mode === 'search' || ($mode === 'auto' && $this->shouldAutoWebSearch($userMessage))) {
            $searchQuery = $this->buildCleanSearchQuery($userMessage);
            $searchRes = $this->webSearch->search($searchQuery, 6);
            $autoSearchTools[] = [
                'name' => 'search_web',
                'arguments' => ['query' => $searchQuery],
                'result' => $searchRes,
            ];
            if ($lastIdx >= 0) {
                if (! empty($searchRes['ok']) && ! empty($searchRes['results'])) {
                    $groundedPayload = [
                        'searched_at' => $searchRes['searched_at'] ?? $nowLabel,
                        'current_date' => $searchRes['current_date'] ?? $nowCarbon->toDateString(),
                        'current_day' => $searchRes['current_day'] ?? $nowCarbon->format('l'),
                        'current_time' => $searchRes['current_time'] ?? $nowCarbon->format('h:i A T'),
                        'timezone' => $searchRes['timezone'] ?? $tz,
                        'results' => $searchRes['results'],
                    ];
                    $factsJson = mb_substr($this->safeJsonEncode($groundedPayload), 0, 12000);
                    $cleanTurns[$lastIdx]['content'] .= "\n\n[VERIFIED LIVE SEARCH RESULTS FOR \"{$searchQuery}\" AT {$nowLabel} — ANSWER STRICTLY USING ONLY THESE LIVE FACTS AND EXACT DATES, DO NOT INVENT OR CONTRADICT ANY FACT OR DATE]:\n{$factsJson}";
                } else {
                    $cleanTurns[$lastIdx]['content'] .= "\n\n[LIVE SEARCH EXECUTED AT {$nowLabel} FOR \"{$searchQuery}\" — 0 LIVE RESULTS FOUND. DO NOT GUESS OR FABRICATE FACTS, NAMES, OR DATES; HONESTLY INFORM THE USER YOU COULD NOT VERIFY IT LIVE.]";
                }
            }
        } elseif ($mode === 'antigravity' && $lastIdx >= 0) {
            $plans = AssistantTask::where('type', 'antigravity_plan')->latest('id')->limit(10)->get(['id', 'title', 'status', 'priority', 'created_at', 'executed_at', 'result_log'])->toArray();
            $plansJson = json_encode($plans, JSON_UNESCAPED_UNICODE);
            $cleanTurns[$lastIdx]['content'] .= "\n\n[ACTIVE MODE: ANTIGRAVITY PLAN AUTOMATION — If the user asks to queue/create a coding, bug-fix, feature, or automation plan, IMMEDIATELY call `queue_antigravity_plan(title, instructions, priority)` so Antigravity Plan Runner executes it automatically and reports on Telegram. If the user asks to check queued/completed Antigravity plans, report directly from this live queue snapshot]:\n{$plansJson}";
        } elseif ($mode === 'youtube' && $lastIdx >= 0) {
            $cleanTurns[$lastIdx]['content'] .= "\n\n[ACTIVE MODE: YOUTUBE UPLINK — Use `queue_youtube_upload` if scheduling/creating an upload, or provide crisp SEO title, description, and tags.]";
        } elseif ($mode === 'reminder' && $lastIdx >= 0) {
            $cleanTurns[$lastIdx]['content'] .= "\n\n[ACTIVE MODE: TASK & REMINDER SCHEDULER — Use `create_task` / `list_tasks` / `complete_task` immediately for the user's reminder or task request.]";
        }

        $primary = $this->getModel();

        // Multimodal image/PDF uploads MUST route directly to Gemini Interactions API
        if (! empty($geminiMediaParts)) {
            if (empty($this->getApiKey())) {
                return [
                    'ok' => false,
                    'error' => 'Image/PDF vision analysis requires a Gemini Neural API Key in System Config.',
                ];
            }
            $result = $this->runGeminiToolLoop($cleanTurns, $geminiMediaParts);
        } else {
            $preferOllama = str_starts_with($primary, 'ollama:');
            $preferGroq = ! $preferOllama && ! empty($this->getGroqApiKey()) && (str_starts_with($primary, 'groq:') || empty($this->getApiKey()));

            if ($preferOllama) {
                $ollamaModel = substr($primary, 7) ?: 'qubit-bangla';
                $result = $this->runOllamaChat($cleanTurns, $ollamaModel);
            } else {
                $result = $preferGroq
                    ? $this->runGroqToolLoop($cleanTurns)
                    : $this->runGeminiToolLoop($cleanTurns);

                // Automatic cross-provider failover if primary engine fails or hits quota
                if (! $result['ok']) {
                    if ($preferGroq && ! empty($this->getApiKey())) {
                        Log::warning('QUBIT primary engine failed; failing over to backup engine', ['error' => $result['error']]);
                        $result = $this->runGeminiToolLoop($cleanTurns);
                    } elseif (! $preferGroq && ! empty($this->getGroqApiKey())) {
                        Log::warning('QUBIT backup engine failed; failing over to turbo engine', ['error' => $result['error']]);
                        $result = $this->runGroqToolLoop($cleanTurns);
                    }
                }
            }
        }

        if (! $result['ok']) {
            return ['ok' => false, 'error' => $result['error']];
        }

        $finalText = trim((string) ($result['reply'] ?? ''));
        $executedTools = array_merge($autoSearchTools, $result['tools_used'] ?? []);
        $usedModel = $result['model'] ?? $primary;

        if ($finalText === '') {
            $finalText = ! empty($executedTools)
                ? 'হয়ে গেছে! কাজটা করে দিছি।'
                : 'সরি, এখন রেসপন্সটা পেলাম না—আরেকবার বলো তো?';
        } else {
            // Strip stray "বস/Boss" salutations cleanly instead of spamming "সবুজ" on every reply
            $finalText = (string) preg_replace('/^(বস|boss)[,:\s!\-\—]+/iu', '', $finalText);
            $finalText = (string) preg_replace('/(^|[\s,।!?\-\—"\'\(])(বস|boss)\s+(?=সবুজ|sobuj)/iu', '$1', $finalText);
            $finalText = (string) preg_replace('/(^|[\s,।!?\-\—"\'\(])(বস|boss)(?=[,।!?\s\-\—"\'\)]|$)/iu', '$1সবুজ', $finalText);
            $finalText = trim($finalText);
        }

        $assistantMsg = ChatMessage::create([
            'session_id' => $sessionId,
            'role' => 'assistant',
            'content' => $finalText,
            'tool_calls' => ! empty($executedTools) ? $executedTools : null,
            'metadata' => ['model' => $usedModel],
        ]);

        return [
            'ok' => true,
            'message' => $assistantMsg,
            'reply' => $finalText,
            'tools_used' => $executedTools,
            'model' => $usedModel,
            'model_label' => $this->getModelDisplayName($usedModel),
        ];
    }

    private function runOllamaChat(array $cleanTurns, string $modelName): array
    {
        $rawOwner = trim((string) AssistantSetting::getValue('owner_name', 'সবুজ'));
        $ownerName = ($rawOwner === '' || in_array(strtolower($rawOwner), ['boss', 'owner'], true)) ? 'সবুজ' : $rawOwner;
        $tz = (string) config('app.timezone', 'Asia/Dhaka');
        $nowCarbon = now()->timezone($tz);
        $nowFull = $nowCarbon->format('l, d F Y, h:i A (Y-m-d').", {$tz})";
        $compactSystem = "তুমি Q.U.B.I.T., {$ownerName}-এর কাছের বন্ধু ও পার্সোনাল এআই সঙ্গী। বর্তমান সঠিক তারিখ ও সময়: {$nowFull}। ঢাকা-সাভার-খুলনার স্বাভাবিক ঘরোয়া চলিত বাংলায় ছোট ২-৩ লাইনে কথা বলো (বইয়ের শুদ্ধ বা রোবটিক ভাষা না)। সবসময় 'তুমি/তোমার' বলবে, কখনো 'বস/আপনি' বলবে না, আর প্রতি কথায় নাম না বলে মাঝে মাঝে স্বাভাবিকভাবে 'সবুজ' বলবে।";

        // Keep only the last 4 turns so CPU prompt evaluation stays ultra-fast
        $recentTurns = array_slice($cleanTurns, -4);
        $messages = [
            ['role' => 'system', 'content' => $compactSystem],
        ];
        foreach ($recentTurns as $t) {
            $messages[] = ['role' => $t['role'], 'content' => $t['content']];
        }

        $url = $this->getOllamaUrl().'/api/chat';

        try {
            $response = Http::timeout(90)->post($url, [
                'model' => $modelName,
                'messages' => $messages,
                'stream' => false,
                'keep_alive' => '60m',
                'options' => [
                    'temperature' => 0.5,
                    'top_p' => 0.9,
                    'num_ctx' => 2048,
                    'num_predict' => 180,
                ],
            ]);

            if (! $response->successful()) {
                $err = $response->json('error') ?: ('HTTP '.$response->status());

                return [
                    'ok' => false,
                    'error' => "Local Ollama ({$modelName}) error: {$err}. Run: ollama create {$modelName} -f \"ml/Modelfile\"",
                ];
            }

            $reply = trim((string) ($response->json('message.content') ?? ''));
            $reply = trim((string) preg_replace('/<think>.*?<\/think>/is', '', $reply));

            return [
                'ok' => true,
                'reply' => $reply,
                'tools_used' => [],
                'model' => 'ollama:'.$modelName,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'error' => "Local Ollama ({$this->getOllamaUrl()}) offline! Start Ollama app and run: ollama create {$modelName} -f \"ml/Modelfile\"",
            ];
        }
    }

    private function runGroqToolLoop(array $cleanTurns): array
    {
        $messages = [
            ['role' => 'system', 'content' => $this->getSystemInstruction()],
        ];
        foreach ($cleanTurns as $t) {
            $messages[] = ['role' => $t['role'], 'content' => $t['content']];
        }

        $openAiTools = array_map(fn (array $t) => [
            'type' => 'function',
            'function' => [
                'name' => $t['name'],
                'description' => $t['description'],
                'parameters' => $t['parameters'],
            ],
        ], $this->getToolDeclarations());

        $executedTools = [];
        $finalText = '';
        $usedModel = 'groq:openai/gpt-oss-120b';

        for ($round = 0; $round < 5; $round++) {
            $res = $this->callGroqApi($messages, $openAiTools);
            if (! $res['ok']) {
                return $res;
            }

            $usedModel = 'groq:'.$res['model'];
            $msg = $res['data']['choices'][0]['message'] ?? [];
            $toolCalls = $msg['tool_calls'] ?? [];

            if (empty($toolCalls)) {
                $finalText = trim((string) ($msg['content'] ?? ''));
                // Strip any accidental <think>...</think> tags from reasoning models
                $finalText = trim((string) preg_replace('/<think>.*?<\/think>/is', '', $finalText));
                break;
            }

            // Append assistant tool-call turn
            $messages[] = [
                'role' => 'assistant',
                'content' => $msg['content'] ?? null,
                'tool_calls' => $toolCalls,
            ];

            foreach ($toolCalls as $tc) {
                $name = $tc['function']['name'] ?? '';
                $callId = $tc['id'] ?? uniqid('tc_');
                $rawArgs = $tc['function']['arguments'] ?? '{}';
                $args = is_string($rawArgs) ? (json_decode($rawArgs, true) ?: []) : (is_array($rawArgs) ? $rawArgs : []);

                $toolResult = $this->executeTool($name, $args);

                $executedTools[] = [
                    'name' => $name,
                    'arguments' => $args,
                    'result' => $toolResult,
                ];

                $messages[] = [
                    'role' => 'tool',
                    'tool_call_id' => $callId,
                    'name' => $name,
                    'content' => mb_substr($this->safeJsonEncode($toolResult), 0, 12000),
                ];
            }
        }

        return [
            'ok' => true,
            'reply' => $finalText,
            'tools_used' => $executedTools,
            'model' => $usedModel,
        ];
    }

    private function safeJsonEncode(mixed $data): string
    {
        $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

        return $encoded === false
            ? '{"ok":false,"error":"Tool result could not be JSON encoded."}'
            : $encoded;
    }

    /**
     * @param  array<int, array<string, mixed>>  $mediaParts
     */
    private function runGeminiToolLoop(array $cleanTurns, array $mediaParts = []): array
    {
        $history = [];
        $lastTurnIdx = count($cleanTurns) - 1;
        foreach ($cleanTurns as $idx => $t) {
            $content = [['type' => 'text', 'text' => $t['content']]];
            if ($idx === $lastTurnIdx && $t['role'] === 'user' && ! empty($mediaParts)) {
                foreach ($mediaParts as $part) {
                    $content[] = $part;
                }
            }
            $history[] = [
                'type' => $t['role'] === 'user' ? 'user_input' : 'model_output',
                'content' => $content,
            ];
        }

        $executedTools = [];
        $finalText = '';
        $usedModel = $this->getModel();

        for ($round = 0; $round < 5; $round++) {
            $apiResult = $this->callInteractionsApi($history, $this->getToolDeclarations());
            if (! $apiResult['ok']) {
                return $apiResult;
            }

            $data = $apiResult['data'];
            $usedModel = $apiResult['model'];
            $steps = $data['steps'] ?? [];

            $functionCalls = [];
            $textParts = [];

            foreach ($steps as $step) {
                $type = $step['type'] ?? '';

                if ($type === 'function_call') {
                    if (! isset($step['arguments']) || (is_array($step['arguments']) && empty($step['arguments']))) {
                        $step['arguments'] = new \stdClass;
                    }
                    $functionCalls[] = $step;
                } elseif ($type === 'model_output') {
                    foreach ($step['content'] ?? [] as $part) {
                        if (($part['type'] ?? '') === 'text' && isset($part['text'])) {
                            $textParts[] = $part['text'];
                        }
                    }
                }

                $history[] = $step;
            }

            if (empty($functionCalls)) {
                if (empty($textParts) && ! empty($data['outputs']) && is_array($data['outputs'])) {
                    foreach ($data['outputs'] as $out) {
                        if (($out['type'] ?? '') === 'text' && isset($out['text'])) {
                            $textParts[] = $out['text'];
                        }
                    }
                }
                $finalText = trim(implode("\n", $textParts));
                break;
            }

            foreach ($functionCalls as $fc) {
                $name = $fc['name'] ?? '';
                $callId = $fc['id'] ?? uniqid('fc_');
                $args = is_array($fc['arguments'] ?? null) ? $fc['arguments'] : [];

                $toolResult = $this->executeTool($name, $args);

                $executedTools[] = [
                    'name' => $name,
                    'arguments' => $args,
                    'result' => $toolResult,
                ];

                $encodedResult = json_encode($toolResult, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
                if ($encodedResult === false) {
                    $encodedResult = json_encode(['ok' => false, 'error' => 'Tool result could not be JSON encoded.']);
                }

                $history[] = [
                    'type' => 'function_result',
                    'name' => $name,
                    'call_id' => $callId,
                    'result' => [
                        ['type' => 'text', 'text' => $encodedResult],
                    ],
                ];
            }
        }

        return [
            'ok' => true,
            'reply' => $finalText,
            'tools_used' => $executedTools,
            'model' => $usedModel,
        ];
    }

    private function callGroqApi(array $messages, array $tools = []): array
    {
        $groqKey = $this->getGroqApiKey();
        if (! $groqKey) {
            return ['ok' => false, 'error' => 'Q.U.B.I.T. Turbo API key not configured.'];
        }

        $primary = $this->getModel();
        $primaryGroq = str_starts_with($primary, 'groq:') ? substr($primary, 5) : 'openai/gpt-oss-120b';

        $allCandidates = array_values(array_unique([
            $primaryGroq,
            'openai/gpt-oss-120b',
            'qwen/qwen3.8-27b',
            'openai/gpt-oss-20b',
        ]));

        $candidates = array_values(array_filter(
            $allCandidates,
            fn (string $m) => ! Cache::has('groq_cooldown_'.md5($m))
        ));
        if (empty($candidates)) {
            $candidates = $allCandidates;
        }

        $lastError = 'Q.U.B.I.T. Turbo request failed.';

        foreach ($candidates as $model) {
            $payload = [
                'model' => $model,
                'messages' => $messages,
                'temperature' => 0.1,
                'max_completion_tokens' => 1024,
            ];

            if (! empty($tools)) {
                $payload['tools'] = $tools;
                $payload['tool_choice'] = 'auto';
            }

            try {
                $response = Http::withToken($groqKey)
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(6)
                    ->timeout(18)
                    ->post('https://api.groq.com/openai/v1/chat/completions', $payload);

                if ($response->successful()) {
                    return [
                        'ok' => true,
                        'data' => $response->json() ?? [],
                        'model' => $model,
                    ];
                }

                $errMsg = $response->json('error.message') ?? $response->body();
                $lastError = $errMsg;

                if ($response->status() === 429) {
                    Cache::put('groq_cooldown_'.md5($model), true, now()->addMinutes(5));
                    Log::warning('Groq model rate-limited; cooling down', ['model' => $model]);

                    continue;
                }

                if (in_array($response->status(), [400, 404, 500, 502, 503], true)) {
                    Log::warning('Groq model fallback triggered', ['model' => $model, 'status' => $response->status(), 'err' => $errMsg]);

                    continue;
                }

                return ['ok' => false, 'error' => $lastError];
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                Log::warning('Groq HTTP exception', ['model' => $model, 'error' => $lastError]);
            }
        }

        return ['ok' => false, 'error' => $lastError];
    }

    /**
     * Ultra-fast single-shot helper (uses Groq Turbo first -> Gemini failover) for Email Summary, YouTube SEO, DevTask Fix Plan & Bangla TTS translation.
     */
    public function generateText(string $prompt, ?string $systemInstruction = null): array
    {
        if (! empty($this->getGroqApiKey())) {
            $msgs = [];
            if ($systemInstruction) {
                $msgs[] = ['role' => 'system', 'content' => $systemInstruction];
            }
            $msgs[] = ['role' => 'user', 'content' => $prompt];

            $gRes = $this->callGroqApi($msgs);
            if ($gRes['ok']) {
                $txt = trim((string) ($gRes['data']['choices'][0]['message']['content'] ?? ''));
                $txt = trim((string) preg_replace('/<think>.*?<\/think>/is', '', $txt));
                if ($txt !== '') {
                    return [
                        'ok' => true,
                        'text' => $txt,
                        'model' => 'groq:'.$gRes['model'],
                    ];
                }
            }
        }

        $history = [
            [
                'type' => 'user_input',
                'content' => [['type' => 'text', 'text' => $prompt]],
            ],
        ];

        $res = $this->callInteractionsApi($history, [], $systemInstruction);
        if (! $res['ok']) {
            return $res;
        }

        $text = [];
        foreach ($res['data']['steps'] ?? [] as $step) {
            if (($step['type'] ?? '') === 'model_output') {
                foreach ($step['content'] ?? [] as $part) {
                    if (($part['type'] ?? '') === 'text' && isset($part['text'])) {
                        $text[] = $part['text'];
                    }
                }
            }
        }

        return [
            'ok' => true,
            'text' => trim(implode("\n", $text)),
            'model' => $res['model'],
        ];
    }

    /**
     * Synthesize REAL, HUMAN, natural Bangla female voice with smart multi-tier priority:
     * 1. ElevenLabs Flash v2.5 (0.4s studio human Bangla female — if key configured)
     * 2. Gemini 3.8 Neural TTS (studio human Bangla female — with smart 429 cooldown)
     * 3. Universal Bangla MP3 fallback (marked is_fallback=true so Edge browser can prefer Nabanita Natural!)
     */
    public function synthesizeSpeech(string $text, ?string $voice = null): array
    {
        $clean = preg_replace('/https?:\/\/\S+/', '', $text);
        $clean = preg_replace('/[#*_`~>|]/', '', (string) $clean);
        $clean = preg_replace('/\s+/', ' ', trim((string) $clean));
        $clean = mb_substr($clean, 0, 650);

        if ($clean === '') {
            return ['ok' => false, 'error' => 'Nothing to speak.'];
        }

        // Convert English/Banglish into smooth spoken Bengali Unicode script (0ms if already Bangla!)
        $spokenBangla = $this->toSpokenBangla($clean);

        // 1. TIER 1: ElevenLabs Flash v2.5 (Studio-grade 100% real human Bangla female voice, ~0.4s)
        $elKey = $this->getElevenLabsApiKey();
        if ($elKey && ! Cache::has('tts_cooldown_elevenlabs')) {
            try {
                $voiceId = (string) AssistantSetting::getValue('elevenlabs_voice_id', config('services.elevenlabs.voice_id', 'EXAVITQu4vr4xnSDxMaL'));
                $elResp = Http::withHeaders([
                    'xi-api-key' => $elKey,
                    'Accept' => 'audio/mpeg',
                    'Content-Type' => 'application/json',
                ])
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(15)
                    ->post("https://api.elevenlabs.io/v1/text-to-speech/{$voiceId}?optimize_streaming_latency=3", [
                        'text' => $spokenBangla,
                        'model_id' => 'eleven_flash_v2_5',
                        'voice_settings' => [
                            'stability' => 0.38,
                            'similarity_boost' => 0.80,
                            'style' => 0.42,
                            'use_speaker_boost' => true,
                        ],
                    ]);

                if ($elResp->successful() && strlen($elResp->body()) > 500) {
                    return [
                        'ok' => true,
                        'audio_base64' => base64_encode($elResp->body()),
                        'mime_type' => 'audio/mpeg',
                        'voice' => 'Qubit Studio HD (ElevenLabs)',
                        'model' => 'QUBIT-STUDIO-HD',
                        'is_fallback' => false,
                        'spoken_text' => $spokenBangla,
                    ];
                }

                if (in_array($elResp->status(), [401, 429], true)) {
                    Cache::put('tts_cooldown_elevenlabs', true, now()->addMinutes(20));
                }
            } catch (\Throwable $e) {
                Log::warning('ElevenLabs TTS failed', ['error' => $e->getMessage()]);
            }
        }

        // 2. TIER 2: Studio Neural TTS (Aoede / Kore / Leda — 100% real human Bangla female voice)
        $apiKey = $this->getApiKey();
        if ($apiKey) {
            $selectedVoice = $voice ?: $this->getTtsVoice();
            $ttsModels = ['gemini-3.8-flash-lite-tts', 'gemini-3.8-flash-tts'];

            foreach ($ttsModels as $ttsModel) {
                if (Cache::has("tts_cooldown_{$ttsModel}")) {
                    continue;
                }

                try {
                    $payload = [
                        'model' => $ttsModel,
                        'store' => false,
                        'input' => [[
                            'type' => 'user_input',
                            'content' => [[
                                'type' => 'text',
                                'text' => $spokenBangla,
                                'annotations' => [[
                                    'type' => 'speech_metadata',
                                    'style' => 'relaxed, warm, casual young Bangladeshi woman from Dhaka/Savar speaking natural everyday colloquial Bangla to a close friend — NOT formal newsreader style, natural breathing and friendly rhythm',
                                ]],
                            ]],
                        ]],
                        'response_format' => ['type' => 'audio'],
                        'generation_config' => [
                            'speech_config' => [
                                ['voice' => $selectedVoice],
                            ],
                        ],
                    ];

                    $response = Http::withHeaders([
                        'x-goog-api-key' => $apiKey,
                        'Content-Type' => 'application/json',
                    ])
                        ->withOptions(['force_ip_resolve' => 'v4'])
                        ->connectTimeout(5)
                        ->timeout(15)
                        ->post('https://generativelanguage.googleapis.com/v1beta/interactions', $payload);

                    if ($response->status() === 429) {
                        Cache::put("tts_cooldown_{$ttsModel}", true, now()->addMinutes(30));

                        continue;
                    }

                    if (! $response->successful()) {
                        continue;
                    }

                    $steps = $response->json('steps') ?? [];
                    foreach (array_reverse($steps) as $step) {
                        if (($step['type'] ?? '') === 'model_output') {
                            foreach ($step['content'] ?? [] as $part) {
                                if (($part['type'] ?? '') === 'audio' && ! empty($part['data'])) {
                                    return [
                                        'ok' => true,
                                        'audio_base64' => $part['data'],
                                        'mime_type' => $part['mime_type'] ?? 'audio/wav',
                                        'voice' => "Qubit Studio ({$selectedVoice})",
                                        'model' => 'QUBIT-NEURAL-TTS',
                                        'is_fallback' => false,
                                        'spoken_text' => $spokenBangla,
                                    ];
                                }
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('Neural TTS failed', ['model' => $ttsModel, 'error' => $e->getMessage()]);
                }
            }
        }

        // 3. TIER 3/4: Fast Universal Bangla MP3 fallback (frontend prefers Edge Nabanita Natural if available!)
        $chunks = $this->splitTtsChunks($spokenBangla, 175);
        if (! empty($chunks)) {
            try {
                $responses = Http::pool(function ($pool) use ($chunks) {
                    $reqs = [];
                    foreach ($chunks as $idx => $chunk) {
                        $reqs[] = $pool->as((string) $idx)
                            ->withOptions(['force_ip_resolve' => 'v4'])
                            ->connectTimeout(4)
                            ->timeout(8)
                            ->withHeaders(['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'])
                            ->get('https://translate.google.com/translate_tts', [
                                'ie' => 'UTF-8',
                                'tl' => 'bn',
                                'client' => 'tw-ob',
                                'q' => $chunk,
                            ]);
                    }

                    return $reqs;
                });

                $mp3Binary = '';
                foreach ($chunks as $idx => $_) {
                    $r = $responses[(string) $idx] ?? null;
                    if ($r && ! ($r instanceof \Throwable) && $r->successful() && strlen($r->body()) > 500) {
                        $mp3Binary .= $r->body();
                    }
                }

                if (strlen($mp3Binary) > 500) {
                    return [
                        'ok' => true,
                        'audio_base64' => base64_encode($mp3Binary),
                        'mime_type' => 'audio/mpeg',
                        'voice' => 'Qubit Bangla Lite',
                        'model' => 'QUBIT-VOICE-LITE',
                        'is_fallback' => true,
                        'spoken_text' => $spokenBangla,
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('Fallback Bangla TTS failed', ['error' => $e->getMessage()]);
            }
        }

        return ['ok' => false, 'error' => 'Voice synthesis temporarily unavailable.', 'spoken_text' => $spokenBangla];
    }

    private function splitTtsChunks(string $text, int $maxLen = 175): array
    {
        $sentences = preg_split('/(?<=[।.!?])\s+/u', trim($text)) ?: [$text];
        $chunks = [];
        $current = '';

        foreach ($sentences as $sentence) {
            $sentence = trim($sentence);
            if ($sentence === '') {
                continue;
            }
            if (mb_strlen($current.' '.$sentence) <= $maxLen) {
                $current = trim($current.' '.$sentence);
            } else {
                if ($current !== '') {
                    $chunks[] = $current;
                }
                if (mb_strlen($sentence) <= $maxLen) {
                    $current = $sentence;
                } else {
                    // Hard word-boundary wrap for very long single sentence
                    $words = preg_split('/\s+/u', $sentence) ?: [$sentence];
                    $current = '';
                    foreach ($words as $w) {
                        if (mb_strlen($current.' '.$w) <= $maxLen) {
                            $current = trim($current.' '.$w);
                        } else {
                            if ($current !== '') {
                                $chunks[] = $current;
                            }
                            $current = mb_substr($w, 0, $maxLen);
                        }
                    }
                }
            }
        }

        if ($current !== '') {
            $chunks[] = $current;
        }

        return array_slice($chunks, 0, 5);
    }

    /**
     * Detect if the user is asking about Gmail / emails / client inbox messages so we ALWAYS fetch live Gmail data first.
     */
    private function shouldAutoCheckEmails(string $message): bool
    {
        $m = mb_strtolower(trim($message));
        if ($m === '') {
            return false;
        }

        // Pure approval/send confirmation (no check/inbox/summary request) -> let approve_and_execute_task handle it directly
        if (preg_match('/\b(approve|confirm|pathiye|send kore)\b/i', $m)
            && ! preg_match('/\b(check|summary|unread|inbox|sync|list|dekho|dekha|kono|notun|new|latest|ajker|today)\b/i', $m)
        ) {
            return false;
        }

        // Explicit email/gmail/inbox mentions (English, Banglish, Bangla)
        if (preg_match('/(\b(email|emails|mail|mails|gmail|inbox|unread)\b|ইমেইল|মেইল|ইনবক্স|জিমেইল)/iu', $m)) {
            return true;
        }

        // Client message check queries (e.g. "Iconic care message check")
        if (preg_match('/\b(message|messages|msg)\b/i', $m)
            && preg_match('/\b(check|client|inbox|unread|summary|reply|read|dekho|asche|aschy|eseche)\b/i', $m)
        ) {
            return true;
        }

        return false;
    }

    /**
     * Extract an optional Gmail search keyword/client name when the user asks about a specific sender or topic.
     */
    private function extractEmailSearchQuery(string $message): ?string
    {
        // Strip standard command words; if meaningful specific words remain (e.g. "Iconic care", "Johirul"), use them for live Gmail search
        $clean = preg_replace('/[^\p{L}\p{N}\s@._-]/u', ' ', $message);
        $stopPattern = '/\b(amar|amr|amader|my|your|the|a|an|and|or|to|for|from|in|on|of|with|is|are|was|were|be|have|has|any|all|please|pls|check|kore|koro|kora|summary|dao|daw|de|ar|dorkar|hole|reply|draft|approval|approve|pathao|pathiye|send|me|unread|read|email|emails|mail|mails|gmail|inbox|message|messages|msg|person|client|new|notun|latest|ajker|ajk|today|gulo|gulor|kon|kono|ki|asche|aschy|eseche|nai|dekho|dekha|bolo|janaw|status)\b/i';
        $clean = preg_replace($stopPattern, ' ', (string) $clean);
        $clean = trim(preg_replace('/\s+/', ' ', (string) $clean));

        if (mb_strlen($clean) < 3) {
            return null;
        }

        // Deduplicate repeated voice transcription words (e.g., "Iconic care Iconic care" -> "Iconic care")
        $words = preg_split('/\s+/u', $clean) ?: [];
        $unique = [];
        $seen = [];
        foreach ($words as $w) {
            $lw = mb_strtolower($w);
            if (! isset($seen[$lw])) {
                $seen[$lw] = true;
                $unique[] = $w;
            }
        }
        $query = trim(implode(' ', array_slice($unique, 0, 4)));

        return mb_strlen($query) >= 3 ? $query : null;
    }

    /**
     * Detect if the user is asking to list/check DevTasks so we ALWAYS fetch fresh live DevTask portal data.
     */
    private function shouldAutoCheckDevTasks(string $message): bool
    {
        $m = mb_strtolower(trim($message));
        if (! preg_match('/\b(devtask|devtasks|dev\s*task|dev\s*tasks)\b/i', $m)) {
            return false;
        }

        // Skip auto-list if user is inspecting/updating a specific task ID (#281)
        if (preg_match('/#\d+|\b\d{2,5}\b/', $m)
            && preg_match('/\b(status|update|complete|completed|progress|hold|review|comment|inspect|detail|details|mark|change|move|koro|kor)\b/i', $m)
        ) {
            return false;
        }

        return true;
    }

    private function detectDevTaskStatus(string $message): string
    {
        $m = mb_strtolower($message);
        if (str_contains($m, 'pending')) {
            return 'pending';
        }
        if (str_contains($m, 'in progress') || str_contains($m, 'in_progress')) {
            return 'in_progress';
        }
        if (str_contains($m, 'hold')) {
            return 'on_hold';
        }
        if (str_contains($m, 'review')) {
            return 'under_review';
        }
        if (str_contains($m, 'completed') || str_contains($m, 'done')) {
            return 'completed';
        }
        if (str_contains($m, 'all') || str_contains($m, 'shob') || str_contains($m, 'sob')) {
            return 'all';
        }

        return 'active';
    }

    /**
     * Format compact, high-signal live facts & dates from previous turns' tool calls
     * so follow-up questions immediately retain exact live dates, timestamps, and retrieved facts.
     *
     * @param  array<int, array<string, mixed>>  $toolCalls
     */
    private function formatRetainedToolContext(array $toolCalls): string
    {
        $blocks = [];

        foreach ($toolCalls as $tc) {
            $name = (string) ($tc['name'] ?? '');
            $res = is_array($tc['result'] ?? null) ? $tc['result'] : [];
            if (empty($res['ok'])) {
                continue;
            }

            if ($name === 'search_web') {
                $searchedAt = (string) ($res['searched_at'] ?? '');
                $currentDate = (string) ($res['current_date'] ?? '');
                $query = (string) ($res['query'] ?? ($tc['arguments']['query'] ?? ''));
                $items = [];
                foreach (array_slice($res['results'] ?? [], 0, 4) as $r) {
                    $title = (string) ($r['title'] ?? '');
                    $dateTag = (string) ($r['published_date'] ?? $r['updated_at'] ?? $r['retrieved_at'] ?? '');
                    $snippet = mb_substr((string) ($r['snippet'] ?? ''), 0, 220);
                    $line = trim($title.($dateTag !== '' ? " [{$dateTag}]" : '').($snippet !== '' ? ": {$snippet}" : ''));
                    if ($line !== '') {
                        $items[] = $line;
                    }
                }
                if (! empty($items)) {
                    $header = "search_web(\"{$query}\"".($searchedAt !== '' ? " @ {$searchedAt}" : '').($currentDate !== '' ? ", date={$currentDate}" : '').')';
                    $blocks[] = $header.': '.implode(' | ', $items);
                }
            } elseif ($name === 'get_current_datetime') {
                $blocks[] = 'live_clock: '.(string) ($res['formatted'] ?? ($res['date'] ?? ''));
            } elseif ($name === 'list_calendar_events') {
                $evLines = [];
                foreach (array_slice($res['events'] ?? [], 0, 4) as $ev) {
                    $evLines[] = ($ev['summary'] ?? '').' ('.($ev['start_formatted'] ?? $ev['start'] ?? '').')';
                }
                if (! empty($evLines)) {
                    $blocks[] = 'calendar_events: '.implode('; ', $evLines);
                }
            } elseif ($name === 'inspect_devtask' && ! empty($res['task'])) {
                $t = $res['task'];
                $blocks[] = 'devtask #'.($t['external_id'] ?? '').': '.($t['title'] ?? '').' ['.(string) ($t['status'] ?? '').']';
            }
        }

        if (empty($blocks)) {
            return '';
        }

        $joined = mb_substr(implode("\n", $blocks), 0, 1100);

        return "[RETAINED LIVE SEARCH/TOOL FACTS & DATES FROM THIS TURN]:\n{$joined}";
    }

    /**
     * Detect if a message is asking directly for today's date, day of week, year, or current time
     * (without asking for news/weather/prices/events).
     */
    private function isPureDateOrTimeQuery(string $message): bool
    {
        $m = mb_strtolower(trim($message));
        if ($m === '') {
            return false;
        }

        if (preg_match('/(\b(news|khobor|weather|abohawa|price|dam|rate|gold|dollar|cricket|football|match|election|prime minister|president|ceo|email|mail|gmail|devtask|calendar|meeting)\b|খবর|আবহাওয়া|আবহাওয়া|দাম|মূল্য|প্রধানমন্ত্রী|রাষ্ট্রপতি|নির্বাচন|ক্রিকেট)/iu', $m)) {
            return false;
        }

        return (bool) preg_match(
            '/(\b(today\'?s?\s+date|what\s+(?:date|day|time|year|month)\s+is\s+it|current\s+(?:date|time)|what\s+is\s+the\s+date|date\s+today|ajke?\s+koto\s+tarikh|koto\s+tarikh|ajk?e?\s+ki\s+bar|ki\s+bar\s+aj|koyta\s+baje|ekhon\s+koyta|tarikh\s+koto|ajker\s+tarikh|ajker\s+date|bortoman\s+sal)\b|আজ(?:কে)?\s*কত\s*তারিখ|আজ(?:কে)?\s*ক[ীি]\s*বার|এখন\s*ক[য়য]টা\s*বাজে|আজকের\s*তারিখ|বর্তমান\s*সাল)/iu',
            $m
        );
    }

    /**
     * Detect if a message is a general-knowledge / factual / person / news query that MUST be grounded via live web search.
     */
    private function shouldAutoWebSearch(string $message): bool
    {
        $m = mb_strtolower(trim($message));
        if (mb_strlen($m) < 4) {
            return false;
        }

        // Skip greetings & conversational chit-chat (English, Banglish, Bangla)
        if (preg_match('/^(hi|hello|hey|yo|assalamu\s*alaikum|salam|thanks|thank you|ok|okay|thik ache|bye|good morning|good night|kemon acho|ki obostha|হ্যালো|হাই|সালাম|আসসালামু\s*আলাইকুম|কেমন\s*আছো|কেমন\s*আছেন|ভালো\s*আছি|ধন্যবাদ|ঠিক\s*আছে)[\s!?.।]*$/iu', $m)) {
            return false;
        }

        // Skip internal assistant commands (DevTask, Gmail, Calendar, Briefing, Memory, YouTube, Social Analytics, Tasks, Approvals, Antigravity, System Status)
        if ($this->shouldAutoCheckSocialAnalytics($m) || preg_match('/\b(devtask|email|mail|gmail|inbox|calendar|meeting|event|schedule|briefing|digest|memory|remember|note|youtube|video|upload|task|remind|reminder|approve|reject|status|system|antigravity|plan|notification|telegram|#\d+)\b/i', $m)) {
            return false;
        }

        // Trigger for factual questions, people, news, weather, prices, temporal queries, or Bangla script inquiries
        return (bool) preg_match(
            '/(\?|>|\b(ke|k|ki|kobe|kothay|kemon|koto|tarikh|bortoman|ekhon|today|latest|recent|current|who|what|when|where|how|why|prime minister|president|weather|abohawa|news|khobor|price|dam|rate|score|cricket|football|ceo|capital|history|election|gold|dollar|202\d)\b|প্রধানমন্ত্রী|রাষ্ট্রপতি|প্রধান\s*উপদেষ্টা|আবহাওয়া|আবহাওয়া|তাপমাত্রা|খবর|দাম|মূল্য|ক্রিকেট|ফুটবল|রাজধানী|নির্বাচন|তারিখ|সাল|কবে|কত|কোথায়|কোথায়|কে\b)/iu',
            $m
        );
    }

    private function shouldAutoCheckCalendar(string $message): bool
    {
        return (bool) preg_match('/(\b(calendar|meeting|meetings|event|events|appointment|appointments|schedule|busy|free slot)\b|ক্যালেন্ডার|মিটিং|ইভেন্ট)/iu', $message);
    }

    private function shouldAutoCheckSocialAnalytics(string $message): bool
    {
        return (bool) preg_match('/(\b(analytics|analytic|social\s*media|fb|facebook|page|yt|youtube|subscriber|subscribers|follower|followers|views|likes|reactions|react|comments|shares|reels|deshi\s*buzz)\b|অ্যানালিটিক্স|এনালিটিক্স|সোশ্যাল\s*মিডিয়া|সোশ্যাল\s*মিডিয়া|ফেসবুক|ইউটিউব|সাবস্ক্রাইবার|ফলোয়ার|ফলোয়ার|ভিউ|লাইক|রিঅ্যাকশন|রিএক্ট|কমেন্ট|শেয়ার|শেয়ার|রিল)/iu', $message);
    }

    private function shouldCreateCalendarEvent(string $message): bool
    {
        return (bool) preg_match('/\b(add|create|book|set|schedule|fix|rakh|rakho|kor|koro|add koro|set koro|create koro)\b/i', $message);
    }

    private function shouldAutoDailyBriefing(string $message): bool
    {
        return (bool) preg_match('/(\b(briefing|daily\s*brief|morning\s*brief|daily\s*report|daily\s*summary|ajker\s*report)\b|ব্রিফিং|ডেইলি\s*রিপোর্ট)/iu', $message);
    }

    /**
     * Clean Banglish question words out while preserving temporal modifiers ("today", "current", years)
     * so Wikipedia & Google News get a crisp, temporally accurate query.
     */
    private function buildCleanSearchQuery(string $message): string
    {
        $q = trim($message);
        $q = preg_replace('/[?>!"\'`]+/', ' ', $q);
        // Expand common shorthand & fix common Banglish spellings while preserving temporal intent
        $replacements = [
            '/\bbd\b/i' => 'Bangladesh',
            '/\bsekh\b/i' => 'Sheikh',
            '/\btarek\s+rahoman\b/i' => 'Tarique Rahman',
            '/\btareq\s+rahman\b/i' => 'Tarique Rahman',
            '/\bshakib\s+al\s+hassan\b/i' => 'Shakib Al Hasan',
            '/\bprodhan\s*montri\b/i' => 'Prime Minister',
            '/\brastropoti\b/i' => 'President',
            '/\b(ajker|ajke|ajk)\b/i' => 'today',
            '/\b(bortoman|bortomane|ekhonkar)\b/i' => 'current',
            '/\b(er|ar|ke|k|ki|ekhno|ekhon|taholy|tahole|asy|ache|uni|bolto|bolo|janaw|dao)\b/i' => ' ',
        ];
        foreach ($replacements as $pat => $rep) {
            $q = preg_replace($pat, $rep, (string) $q);
        }
        $q = trim(preg_replace('/\s+/', ' ', (string) $q));

        return $q !== '' ? $q : trim($message);
    }

    /**
     * Translate English/Banglish text STRICTLY VERBATIM into Bengali Unicode script.
     * NEVER alters, "corrects", or substitutes any person's name, date, or fact!
     */
    private function toSpokenBangla(string $text): string
    {
        // If already predominantly Bengali Unicode with almost no Latin words, speak as-is (0ms!)
        $bengaliChars = preg_match_all('/[\x{0980}-\x{09FF}]/u', $text);
        $latinChars = preg_match_all('/[A-Za-z]/', $text);
        if ($bengaliChars > 10 && $latinChars < 5) {
            return $text;
        }

        $res = $this->generateText(
            "TEXT TO TRANSLATE VERBATIM:\n{$text}",
            'You are a STRICT LITERAL TRANSLATOR. Translate the exact given text word-for-word into natural Bengali script (বাংলা বর্ণমালা). CRITICAL RULE: NEVER fact-check, alter, replace, or "correct" ANY person name, place, number, or statement! Transliterate every exact name faithfully (for example, "Tarique Rahman" MUST become "তারেক রহমান", NEVER another person). Output ONLY the exact translated Bangla text.'
        );

        if (! empty($res['ok']) && trim((string) ($res['text'] ?? '')) !== '') {
            return mb_substr(trim((string) $res['text']), 0, 650);
        }

        return $text;
    }

    /**
     * Transcribe user microphone audio (Bangladeshi Bangla / Banglish / English) accurately.
     * Uses full Groq Whisper-Large-v3 locked to Bengali ('bn') so it NEVER hallucinates Hindi/Spanish,
     * with automatic failover to whisper-large-v3-turbo and Gemini multimodal audio.
     */
    public function transcribeAudio(string $base64Audio, string $mimeType = 'audio/webm'): array
    {
        $cleanMime = trim(explode(';', $mimeType)[0]) ?: 'audio/webm';
        if ($cleanMime === 'video/webm') {
            $cleanMime = 'audio/webm';
        }

        // 1. Primary: Full Groq Whisper Large v3 (vastly superior Bangla accuracy over turbo; locked to language=bn)
        $groqKey = $this->getGroqApiKey();
        if ($groqKey) {
            $ext = match ($cleanMime) {
                'audio/wav', 'audio/x-wav' => 'wav',
                'audio/mp4', 'audio/m4a', 'audio/x-m4a' => 'm4a',
                'audio/mpeg', 'audio/mp3' => 'mp3',
                'audio/ogg' => 'ogg',
                default => 'webm',
            };
            $binary = base64_decode($base64Audio);

            foreach (['whisper-large-v3', 'whisper-large-v3-turbo'] as $whisperModel) {
                try {
                    $resp = Http::withToken($groqKey)
                        ->withOptions(['force_ip_resolve' => 'v4'])
                        ->connectTimeout(6)
                        ->timeout(20)
                        ->attach('file', $binary, "voice.{$ext}")
                        ->post('https://api.groq.com/openai/v1/audio/transcriptions', [
                            'model' => $whisperModel,
                            'language' => 'bn',
                            'temperature' => '0',
                            'response_format' => 'json',
                            'prompt' => 'আমার আনরিড ইমেইল চেক করো। রিপ্লাই পাঠিয়ে দাও। অ্যাপ্রুভ করে দাও। ডেভটাস্ক পেন্ডিং দেখাও। ইউটিউব আপলোড। গুগল সার্চ করো। কি অবস্থা। বাংলাদেশের খবর।',
                        ]);

                    if ($resp->successful()) {
                        $text = trim((string) $resp->json('text'));
                        // Reject empty, Devanagari/Hindi script leakage, or classic Whisper silence hallucinations
                        $isGarbage = $text === ''
                            || preg_match('/[\x{0900}-\x{097F}]/u', $text)
                            || preg_match('/^(thank you\.?|thanks for watching\.?|subtitles by|you\.?)$/i', $text);

                        if (! $isGarbage) {
                            return [
                                'ok' => true,
                                'text' => $text,
                                'model' => $whisperModel === 'whisper-large-v3' ? 'QUBIT-WHISPER-V3-BN' : 'QUBIT-WHISPER-TURBO-BN',
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    Log::warning('Whisper STT fallback triggered', ['model' => $whisperModel, 'error' => $e->getMessage()]);
                }
            }
        }

        // 2. Backup: Gemini multimodal audio transcription
        $apiKey = $this->getApiKey();
        if (! $apiKey) {
            return ['ok' => false, 'error' => 'Q.U.B.I.T. audio transcription key missing.'];
        }

        $models = ['gemini-3.5-flash-lite', 'gemini-3.1-flash-lite', 'gemini-3.6-flash'];
        $lastError = 'Audio transcription failed.';

        foreach ($models as $model) {
            try {
                $payload = [
                    'model' => $model,
                    'store' => false,
                    'generation_config' => ['thinking_level' => 'minimal'],
                    'input' => [
                        [
                            'type' => 'text',
                            'text' => 'Listen carefully and transcribe the exact voice command spoken by the Bangladeshi user (Bangla, Banglish, or English). Return ONLY the transcribed text — no quotes, no commentary, no timestamps. If silent or unintelligible, return empty string.',
                        ],
                        [
                            'type' => 'audio',
                            'data' => $base64Audio,
                            'mime_type' => $cleanMime,
                        ],
                    ],
                ];

                $response = Http::withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(8)
                    ->timeout(25)
                    ->post('https://generativelanguage.googleapis.com/v1beta/interactions', $payload);

                if (! $response->successful()) {
                    $lastError = $response->json('error.message') ?? $response->body();

                    continue;
                }

                $parts = [];
                foreach ($response->json('steps') ?? [] as $step) {
                    if (($step['type'] ?? '') === 'model_output') {
                        foreach ($step['content'] ?? [] as $part) {
                            if (($part['type'] ?? '') === 'text' && isset($part['text'])) {
                                $parts[] = $part['text'];
                            }
                        }
                    }
                }

                $transcript = trim(implode(' ', $parts));

                return [
                    'ok' => true,
                    'text' => $transcript,
                    'model' => $model,
                ];
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
            }
        }

        return ['ok' => false, 'error' => $lastError];
    }

    private function callInteractionsApi(array $input, array $tools = [], ?string $systemInstruction = null): array
    {
        $apiKey = $this->getApiKey();
        if (! $apiKey) {
            return ['ok' => false, 'error' => 'Missing Gemini API key.'];
        }

        $primaryModel = $this->getModel();
        $geminiPrimary = (str_starts_with($primaryModel, 'groq:') || str_starts_with($primaryModel, 'ollama:'))
            ? 'gemini-3.5-flash-lite'
            : $primaryModel;
        $allCandidates = array_values(array_unique(array_merge(
            [$geminiPrimary],
            [
                'gemini-3.5-flash-lite',
                'gemini-3.1-flash-lite',
                'gemini-3.6-flash',
                'gemini-3.5-flash',
                'gemini-3.8-flash',
                'gemini-3.7-flash',
                'gemini-4-hydrogen',
            ]
        )));

        // Skip models recently rate-limited (unless all are on cooldown)
        $candidates = array_values(array_filter(
            $allCandidates,
            fn (string $m) => ! Cache::has("gemini_cooldown_{$m}")
        ));
        if (empty($candidates)) {
            $candidates = $allCandidates;
        }

        $lastError = 'Gemini API request failed.';

        foreach ($candidates as $model) {
            // Use 'minimal' thinking on Flash-Lite models for ~1s ultra-fast responses
            $thinkingLevel = str_contains($model, 'flash-lite') ? 'minimal' : 'low';

            $payload = [
                'model' => $model,
                'store' => false,
                'system_instruction' => $systemInstruction ?? $this->getSystemInstruction(),
                'generation_config' => [
                    'thinking_level' => $thinkingLevel,
                ],
                'input' => $input,
            ];

            if (! empty($tools)) {
                $payload['tools'] = $tools;
            }

            try {
                $response = Http::withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(8)
                    ->timeout(25)
                    ->post('https://generativelanguage.googleapis.com/v1beta/interactions', $payload);

                if ($response->successful()) {
                    return [
                        'ok' => true,
                        'data' => $response->json() ?? [],
                        'model' => $model,
                    ];
                }

                $errMsg = $response->json('error.message') ?? $response->body();
                $lastError = "({$model}) {$errMsg}";

                // Put rate-limited models on temporary cooldown and fail over immediately
                if ($response->status() === 429) {
                    Cache::put("gemini_cooldown_{$model}", true, now()->addMinutes(10));
                    Log::warning('Gemini model rate-limited; cooling down', ['model' => $model]);

                    continue;
                }

                if (in_array($response->status(), [404, 500, 503], true)) {
                    Log::warning('Gemini model fallback triggered', ['model' => $model, 'status' => $response->status()]);

                    continue;
                }

                return ['ok' => false, 'error' => $lastError];
            } catch (\Throwable $e) {
                $lastError = $e->getMessage();
                Log::warning('Gemini HTTP exception', ['model' => $model, 'error' => $lastError]);
            }
        }

        return ['ok' => false, 'error' => $lastError];
    }

    private function getToolDeclarations(): array
    {
        return [
            [
                'type' => 'function',
                'name' => 'create_task',
                'description' => 'Create and optionally schedule a personal task or reminder to run automatically even when PC is off.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Short title of the task'],
                        'description' => ['type' => 'string', 'description' => 'Detailed task instructions'],
                        'type' => ['type' => 'string', 'enum' => ['general', 'reminder', 'email_check', 'youtube_upload']],
                        'priority' => ['type' => 'string', 'enum' => ['low', 'normal', 'high']],
                        'scheduled_at' => ['type' => 'string', 'description' => 'Optional ISO-8601 datetime (e.g. 2026-11-29T10:00:00+06:00) when the task should execute'],
                        'requires_approval' => ['type' => 'boolean', 'description' => 'Set true if owner must approve before execution'],
                    ],
                    'required' => ['title'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'list_tasks',
                'description' => 'List current tasks filtered by status (all, pending, scheduled, awaiting_approval, completed).',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['all', 'pending', 'scheduled', 'awaiting_approval', 'completed', 'failed']],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'complete_task',
                'description' => 'Mark an existing task as completed by its task ID.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'task_id' => ['type' => 'integer', 'description' => 'ID of the task to complete'],
                        'note' => ['type' => 'string', 'description' => 'Completion note or result summary'],
                    ],
                    'required' => ['task_id'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'check_emails',
                'description' => 'Sync Gmail LIVE right now (if connected) and retrieve latest unread and recent inbox emails, optionally searching Gmail by sender or keyword.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'limit' => ['type' => 'integer', 'description' => 'Number of emails to retrieve (default 15)'],
                        'query' => ['type' => 'string', 'description' => 'Optional Gmail search query (e.g. sender name, client name, or subject keyword)'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'draft_email_reply',
                'description' => 'Save an AI-drafted reply for an email ID and create an Approval Queue item so the owner can review and approve it.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'email_id' => ['type' => 'integer', 'description' => 'Database ID of the email'],
                        'reply_body' => ['type' => 'string', 'description' => 'The drafted reply text'],
                    ],
                    'required' => ['email_id', 'reply_body'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'approve_and_execute_task',
                'description' => 'Approve and immediately execute a pending approval task (such as sending a drafted Gmail reply or queued YouTube upload) when the owner says approve / send / confirm. If task_id is omitted, approves and executes the latest awaiting_approval task.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'task_id' => ['type' => 'integer', 'description' => 'Optional specific task ID; omit to approve the latest awaiting_approval task'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'queue_youtube_upload',
                'description' => 'Create and optionally schedule a YouTube video upload entry with SEO title, description, tags, and privacy status.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'YouTube video title (max 100 chars)'],
                        'description' => ['type' => 'string', 'description' => 'SEO-friendly video description'],
                        'tags' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'List of video tags'],
                        'privacy_status' => ['type' => 'string', 'enum' => ['private', 'unlisted', 'public']],
                        'drive_file_id' => ['type' => 'string', 'description' => 'Optional Google Drive File ID of the video'],
                        'scheduled_at' => ['type' => 'string', 'description' => 'Optional ISO-8601 datetime to upload'],
                    ],
                    'required' => ['title'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'get_social_analytics',
                'description' => 'Fetch LIVE YouTube channel and Facebook Page analytics for Deshi Buzz BD: subscribers, followers, total views, and per-video/reel views, likes, reactions, and comments.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'limit' => ['type' => 'integer', 'description' => 'Max recent videos/posts per platform (default 10)'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'send_notification',
                'description' => 'Send an instant notification to the owner on the Web Dashboard and Telegram Bot.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string'],
                        'message' => ['type' => 'string'],
                        'level' => ['type' => 'string', 'enum' => ['info', 'success', 'warning', 'action_required']],
                    ],
                    'required' => ['title', 'message'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'list_devtasks',
                'description' => 'Sync and list assigned work/client tasks from devtask.fastit.com.bd filtered by status (pending, in_progress, on_hold, under_review, completed, or all).',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['active', 'pending', 'in_progress', 'on_hold', 'under_review', 'completed', 'all']],
                        'refresh' => ['type' => 'boolean', 'description' => 'Set true to fetch live fresh data from devtask.fastit.com.bd'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'inspect_devtask',
                'description' => 'Fetch full problem description, client URL, deadline, and discussion comments for a specific DevTask ID (e.g. 281 or 278).',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'task_id' => ['type' => 'integer', 'description' => 'Numeric DevTask ID (e.g. 281)'],
                    ],
                    'required' => ['task_id'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'update_devtask_status',
                'description' => 'Change the live status of a DevTask on devtask.fastit.com.bd and optionally add a progress comment.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'task_id' => ['type' => 'integer', 'description' => 'Numeric DevTask ID (e.g. 281)'],
                        'status' => ['type' => 'string', 'enum' => ['pending', 'in_progress', 'on_hold', 'under_review', 'completed']],
                        'comment' => ['type' => 'string', 'description' => 'Optional progress note/comment to post along with status change'],
                    ],
                    'required' => ['task_id', 'status'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'add_devtask_comment',
                'description' => 'Post a discussion comment or progress update on a specific DevTask ID on devtask.fastit.com.bd.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'task_id' => ['type' => 'integer', 'description' => 'Numeric DevTask ID'],
                        'comment' => ['type' => 'string', 'description' => 'Comment text to post'],
                    ],
                    'required' => ['task_id', 'comment'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'queue_antigravity_plan',
                'description' => 'Queue a coding, project, or automation plan for Antigravity to execute automatically in the background and report back on Telegram.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Short title of the plan'],
                        'instructions' => ['type' => 'string', 'description' => 'Detailed step-by-step coding or automation instructions for Antigravity'],
                        'workspace' => ['type' => 'string', 'description' => 'Optional local workspace path (default G:\\laragon\\www\\AI MODEL)'],
                        'priority' => ['type' => 'string', 'enum' => ['low', 'normal', 'high']],
                    ],
                    'required' => ['title', 'instructions'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'toggle_antigravity_runner',
                'description' => 'Enable or disable the 5-minute Antigravity Plan Runner bridge so it only checks & consumes credits when explicitly enabled from Q.U.B.I.T.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'enabled' => ['type' => 'boolean', 'description' => 'true to enable 5-minute Antigravity checking, false to disable it and save AI credits'],
                    ],
                    'required' => ['enabled'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'search_web',
                'description' => 'Search live Google News, Web results, Wikipedia, and live Weather for real-time up-to-date answers to any user question.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Clean English or Bangla search query (e.g., "gold price Bangladesh today", "Dhaka weather", "Laravel 13 release features")'],
                    ],
                    'required' => ['query'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'search_places',
                'description' => 'Search Google Maps for nearby places, restaurants, hospitals, ATMs, shops, landmarks, or exact locations with ratings, addresses, and clickable Google Maps links.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Place or category to find in clean English (e.g., "best biryani restaurant", "hospital", "Bashundhara City")'],
                        'location' => ['type' => 'string', 'description' => 'Optional area or city name (e.g., "Savar, Dhaka", "Dhanmondi", "Khulna")'],
                    ],
                    'required' => ['query'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'get_directions',
                'description' => 'Get route distance, live traffic travel time, and a Google Maps navigation link between two locations.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'origin' => ['type' => 'string', 'description' => 'Starting place (e.g., "Savar, Dhaka")'],
                        'destination' => ['type' => 'string', 'description' => 'Destination place (e.g., "Gulshan 2, Dhaka")'],
                        'mode' => ['type' => 'string', 'enum' => ['driving', 'walking', 'transit', 'bicycling'], 'description' => 'Travel mode (default: driving)'],
                    ],
                    'required' => ['origin', 'destination'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'get_current_datetime',
                'description' => 'Get the exact verified live local date, day of week, month, year, time, and timezone right now.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => new \stdClass,
                ],
            ],
            [
                'type' => 'function',
                'name' => 'get_system_status',
                'description' => 'Check status of Gemini AI, Google OAuth (Gmail/YouTube/Calendar), Telegram Bot, pending tasks, memories, and unread emails.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => new \stdClass,
                ],
            ],
            [
                'type' => 'function',
                'name' => 'list_calendar_events',
                'description' => 'Fetch upcoming meetings and events from primary Google Calendar.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'days' => ['type' => 'integer', 'description' => 'Number of days ahead to fetch (default 7, max 60)'],
                        'query' => ['type' => 'string', 'description' => 'Optional search text to filter calendar events'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'create_calendar_event',
                'description' => 'Create a new meeting or event in primary Google Calendar.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'summary' => ['type' => 'string', 'description' => 'Title of the meeting or event'],
                        'start_time' => ['type' => 'string', 'description' => 'ISO-8601 start datetime (e.g. 2026-11-30T16:00:00+06:00)'],
                        'end_time' => ['type' => 'string', 'description' => 'Optional ISO-8601 end datetime (defaults to +1 hour)'],
                        'description' => ['type' => 'string', 'description' => 'Optional agenda or notes'],
                        'location' => ['type' => 'string', 'description' => 'Optional meeting link or physical location'],
                    ],
                    'required' => ['summary', 'start_time'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'delete_calendar_event',
                'description' => 'Delete/cancel an event from Google Calendar by its event ID.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'event_id' => ['type' => 'string', 'description' => 'Google Calendar event ID'],
                    ],
                    'required' => ['event_id'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'get_daily_briefing',
                'description' => 'Generate today\'s Daily Morning Briefing combining Calendar events, DevTasks, unread Emails, pending Tasks, and YouTube queue.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'send_to_telegram' => ['type' => 'boolean', 'description' => 'Set true if the owner asked to also send the briefing to Telegram'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'remember_note',
                'description' => 'Save an important long-term memory, personal preference, client info, or project note permanently in Q.U.B.I.T. Knowledge Base.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Short descriptive title for the memory'],
                        'content' => ['type' => 'string', 'description' => 'Detailed information to remember permanently'],
                        'category' => ['type' => 'string', 'enum' => ['general', 'preference', 'project', 'client', 'credential_note']],
                        'is_pinned' => ['type' => 'boolean', 'description' => 'Set true for critical rules or facts that should always be active'],
                    ],
                    'required' => ['title', 'content'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'recall_memories',
                'description' => 'Search saved long-term memories and personal knowledge base notes by keyword or category.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Optional keyword to search memories'],
                        'category' => ['type' => 'string', 'enum' => ['all', 'general', 'preference', 'project', 'client', 'credential_note']],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'forget_memory',
                'description' => 'Delete a saved long-term memory by ID or exact/partial title.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'memory_id' => ['type' => 'integer', 'description' => 'Database ID of the memory to delete'],
                        'title' => ['type' => 'string', 'description' => 'Optional title search if memory_id is unknown'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'search_brain',
                'description' => 'Search large stored documents, datasets, PDFs, notes, and imported web pages inside the user\'s personal Brain Knowledge Base.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Keywords or question to search inside Brain'],
                        'limit' => ['type' => 'integer', 'description' => 'Number of top matching chunks to return (default 5)'],
                    ],
                    'required' => ['query'],
                ],
            ],
            [
                'type' => 'function',
                'name' => 'save_to_brain',
                'description' => 'Store large reference data, articles, lists, or public knowledge permanently into the user\'s Brain Knowledge Base for future Q&A.',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'title' => ['type' => 'string', 'description' => 'Clear title for the stored dataset or article'],
                        'content' => ['type' => 'string', 'description' => 'Full text/data content to chunk and index in Brain'],
                        'category' => ['type' => 'string', 'enum' => ['general', 'research', 'business', 'project', 'document', 'web', 'dataset']],
                    ],
                    'required' => ['title', 'content'],
                ],
            ],
        ];
    }

    private function executeTool(string $name, array $args): array
    {
        try {
            return match ($name) {
                'create_task' => $this->toolCreateTask($args),
                'list_tasks' => $this->toolListTasks($args),
                'complete_task' => $this->toolCompleteTask($args),
                'check_emails' => $this->toolCheckEmails($args),
                'draft_email_reply' => $this->toolDraftEmailReply($args),
                'approve_and_execute_task' => $this->toolApproveAndExecuteTask($args),
                'queue_youtube_upload' => $this->toolQueueYoutubeUpload($args),
                'get_social_analytics' => $this->toolGetSocialAnalytics($args),
                'send_notification' => $this->toolSendNotification($args),
                'list_devtasks' => $this->toolListDevTasks($args),
                'inspect_devtask' => $this->toolInspectDevTask($args),
                'update_devtask_status' => $this->toolUpdateDevTaskStatus($args),
                'add_devtask_comment' => $this->toolAddDevTaskComment($args),
                'queue_antigravity_plan' => $this->toolQueueAntigravityPlan($args),
                'toggle_antigravity_runner' => $this->toolToggleAntigravityRunner($args),
                'search_web' => $this->toolSearchWeb($args),
                'search_places' => $this->maps->searchPlaces(
                    (string) ($args['query'] ?? ''),
                    isset($args['location']) ? (string) $args['location'] : null,
                    5
                ),
                'get_directions' => $this->maps->getDirections(
                    (string) ($args['origin'] ?? ''),
                    (string) ($args['destination'] ?? ''),
                    (string) ($args['mode'] ?? 'driving')
                ),
                'get_current_datetime' => $this->toolGetCurrentDatetime(),
                'get_system_status' => $this->toolGetSystemStatus(),
                'list_calendar_events' => $this->toolListCalendarEvents($args),
                'create_calendar_event' => $this->toolCreateCalendarEvent($args),
                'delete_calendar_event' => $this->toolDeleteCalendarEvent($args),
                'get_daily_briefing' => $this->toolGetDailyBriefing($args),
                'remember_note' => $this->toolRememberNote($args),
                'recall_memories' => $this->toolRecallMemories($args),
                'forget_memory' => $this->toolForgetMemory($args),
                'search_brain' => $this->toolSearchBrain($args),
                'save_to_brain' => $this->toolSaveToBrain($args),
                default => ['ok' => false, 'error' => "Unknown tool: {$name}"],
            };
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    private function toolCreateTask(array $args): array
    {
        $scheduledAt = ! empty($args['scheduled_at']) ? Carbon::parse($args['scheduled_at']) : null;
        $requiresApproval = (bool) ($args['requires_approval'] ?? false);

        $status = $requiresApproval
            ? 'awaiting_approval'
            : ($scheduledAt ? 'scheduled' : 'pending');

        $task = AssistantTask::create([
            'title' => $args['title'] ?? 'Untitled Task',
            'description' => $args['description'] ?? null,
            'type' => $args['type'] ?? 'general',
            'priority' => $args['priority'] ?? 'normal',
            'status' => $status,
            'scheduled_at' => $scheduledAt,
            'requires_approval' => $requiresApproval,
        ]);

        if ($requiresApproval) {
            $this->telegram->notify(
                'Approval Needed: '.$task->title,
                $task->description ?: 'Open your dashboard to approve this task.',
                'action_required',
                $task->id
            );
        }

        return [
            'ok' => true,
            'task_id' => $task->id,
            'title' => $task->title,
            'status' => $task->status,
            'scheduled_at' => $task->scheduled_at?->toDateTimeString(),
        ];
    }

    private function toolListTasks(array $args): array
    {
        $status = $args['status'] ?? 'all';
        $q = AssistantTask::query()->latest('id')->limit(15);
        if ($status !== 'all') {
            $q->where('status', $status);
        }

        return [
            'ok' => true,
            'tasks' => $q->get(['id', 'title', 'type', 'status', 'priority', 'scheduled_at', 'requires_approval'])->toArray(),
        ];
    }

    private function toolCompleteTask(array $args): array
    {
        $task = AssistantTask::find($args['task_id'] ?? 0);
        if (! $task) {
            return ['ok' => false, 'error' => 'Task not found'];
        }

        $task->update([
            'status' => 'completed',
            'executed_at' => now(),
            'result_log' => $args['note'] ?? 'Completed via AI Assistant',
        ]);

        return ['ok' => true, 'task_id' => $task->id, 'status' => 'completed'];
    }

    private function toolCheckEmails(array $args): array
    {
        $limit = max(5, min(20, (int) ($args['limit'] ?? 15)));
        $query = isset($args['query']) ? trim((string) $args['query']) : null;
        if ($query === '') {
            $query = null;
        }
        $syncStatus = null;

        // ALWAYS sync live from Gmail (parallel Http::pool() makes it < 0.7s, zero stale data!)
        if ($this->google->isConnected()) {
            $syncStatus = $this->google->syncGmailInbox($limit, $query);
        }

        $formatEmail = fn (EmailItem $e) => [
            'id' => $e->id,
            'from_name' => $e->from_name,
            'from_email' => $e->from_email,
            'subject' => $e->subject,
            'snippet' => $e->snippet,
            'body_preview' => mb_substr(trim((string) ($e->body ?: $e->snippet)), 0, 350),
            'status' => $e->status,
            'received_at' => $e->received_at?->setTimezone(config('app.timezone'))->format('Y-m-d h:i A'),
        ];

        $unreadEmails = EmailItem::query()
            ->whereIn('status', ['unread', 'summarized', 'draft_ready'])
            ->orderByDesc('received_at')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map($formatEmail)
            ->values()
            ->all();

        $recentReadEmails = EmailItem::query()
            ->whereIn('status', ['read', 'replied'])
            ->orderByDesc('received_at')
            ->latest('id')
            ->limit(5)
            ->get()
            ->map($formatEmail)
            ->values()
            ->all();

        $queryMatches = [];
        if ($query !== null) {
            $like = '%'.$query.'%';
            $queryMatches = EmailItem::query()
                ->where(function ($q) use ($like) {
                    $q->where('from_name', 'like', $like)
                        ->orWhere('from_email', 'like', $like)
                        ->orWhere('subject', 'like', $like)
                        ->orWhere('snippet', 'like', $like)
                        ->orWhere('body', 'like', $like);
                })
                ->orderByDesc('received_at')
                ->limit(10)
                ->get()
                ->map($formatEmail)
                ->values()
                ->all();
        }

        return [
            'ok' => true,
            'fetched_at' => now()->format('Y-m-d h:i:s A T'),
            'google_connected' => $this->google->isConnected(),
            'sync_result' => $syncStatus,
            'unread_count' => count($unreadEmails),
            'emails' => $unreadEmails,
            'recent_read_emails' => $recentReadEmails,
            'search_query' => $query,
            'query_matches' => $queryMatches,
        ];
    }

    private function toolDraftEmailReply(array $args): array
    {
        $email = EmailItem::find($args['email_id'] ?? 0);
        if (! $email) {
            return ['ok' => false, 'error' => 'Email item not found'];
        }

        $replyBody = trim((string) ($args['reply_body'] ?? ''));
        $email->update([
            'ai_draft_reply' => $replyBody,
            'status' => 'draft_ready',
        ]);

        $task = AssistantTask::create([
            'title' => "Send Email Reply: {$email->subject}",
            'description' => "To: {$email->from_email}\n\n{$replyBody}",
            'type' => 'email_reply',
            'status' => 'awaiting_approval',
            'priority' => 'high',
            'requires_approval' => true,
            'payload' => [
                'email_id' => $email->id,
                'reply_body' => $replyBody,
            ],
        ]);

        $this->telegram->notify(
            'Email Reply Ready for Approval',
            "To: {$email->from_email}\nSubject: {$email->subject}\n\nDraft:\n{$replyBody}",
            'action_required',
            $task->id
        );

        return [
            'ok' => true,
            'email_id' => $email->id,
            'approval_task_id' => $task->id,
            'status' => 'awaiting_approval',
        ];
    }

    private function toolApproveAndExecuteTask(array $args): array
    {
        $taskId = isset($args['task_id']) ? (int) $args['task_id'] : 0;
        $task = $taskId > 0
            ? AssistantTask::find($taskId)
            : AssistantTask::where('status', 'awaiting_approval')->latest('id')->first();

        if (! $task) {
            return ['ok' => false, 'error' => 'No pending approval task found right now.'];
        }

        $task->update([
            'requires_approval' => false,
            'approved_at' => now(),
            'status' => 'pending',
        ]);

        $ok = $this->taskRunner->executeTask($task->fresh());
        $fresh = $task->fresh();

        return [
            'ok' => $ok,
            'task_id' => $fresh->id,
            'title' => $fresh->title,
            'status' => $fresh->status,
            'result_log' => $fresh->result_log,
        ];
    }

    private function toolQueueYoutubeUpload(array $args): array
    {
        $scheduledAt = ! empty($args['scheduled_at']) ? Carbon::parse($args['scheduled_at']) : null;
        $driveId = $args['drive_file_id'] ?? null;

        $upload = YoutubeUpload::create([
            'title' => $args['title'] ?? 'Untitled Video',
            'description' => $args['description'] ?? '',
            'tags' => $args['tags'] ?? [],
            'privacy_status' => $args['privacy_status'] ?? 'private',
            'video_source' => $driveId ? 'google_drive' : 'local',
            'drive_file_id' => $driveId,
            'scheduled_at' => $scheduledAt,
            'status' => $scheduledAt ? 'scheduled' : 'draft',
        ]);

        $task = AssistantTask::create([
            'title' => "YouTube Upload: {$upload->title}",
            'description' => "Privacy: {$upload->privacy_status}. ".($driveId ? "Drive File: {$driveId}" : 'Attach video file in YouTube tab before publishing.'),
            'type' => 'youtube_upload',
            'status' => $scheduledAt && $driveId ? 'scheduled' : 'awaiting_approval',
            'requires_approval' => ! ($scheduledAt && $driveId),
            'scheduled_at' => $scheduledAt,
            'payload' => ['youtube_upload_id' => $upload->id],
        ]);

        return [
            'ok' => true,
            'youtube_upload_id' => $upload->id,
            'task_id' => $task->id,
            'status' => $upload->status,
            'google_connected' => $this->google->isConnected(),
        ];
    }

    private function toolGetSocialAnalytics(array $args): array
    {
        $limit = max(1, min(20, (int) ($args['limit'] ?? 10)));

        $yt = $this->google->getYouTubeAnalytics($limit);
        $fb = $this->facebook->getPageAnalytics($limit);

        // Trim thumbnails/avatars to keep LLM context compact and crisp
        if (! empty($yt['videos'])) {
            $yt['videos'] = array_map(fn ($v) => [
                'title' => $v['title'] ?? '',
                'views' => $v['views'] ?? 0,
                'likes' => $v['likes'] ?? 0,
                'comments' => $v['comments'] ?? 0,
                'privacy_status' => $v['privacy_status'] ?? '',
                'url' => $v['url'] ?? '',
            ], $yt['videos']);
        }
        if (! empty($fb['videos'])) {
            $fb['videos'] = array_map(fn ($v) => [
                'caption' => mb_substr((string) ($v['title'] ?: $v['caption'] ?? ''), 0, 80),
                'views' => $v['views'] ?? 0,
                'likes' => $v['likes'] ?? 0,
                'comments' => $v['comments'] ?? 0,
                'url' => $v['url'] ?? '',
            ], $fb['videos']);
        }
        unset($yt['channel']['avatar'], $fb['page']['avatar']);

        return [
            'ok' => true,
            'fetched_at' => now()->toIso8601String(),
            'youtube' => $yt,
            'facebook' => $fb,
        ];
    }

    private function toolSendNotification(array $args): array
    {
        $n = $this->telegram->notify(
            $args['title'] ?? 'Assistant Notification',
            $args['message'] ?? '',
            $args['level'] ?? 'info'
        );

        return [
            'ok' => true,
            'notification_id' => $n->id,
            'telegram_sent' => $this->telegram->isConfigured(),
        ];
    }

    private function toolListDevTasks(array $args): array
    {
        $status = $args['status'] ?? 'active';
        $forceRefresh = (bool) ($args['refresh'] ?? false);

        // Always fetch LIVE DevTask portal data (8s guard only prevents duplicate sync inside the same turn)
        $syncRes = null;
        $needsSync = DevTaskItem::count() === 0 || $forceRefresh || ! Cache::has('devtask_recent_sync_'.$status);
        if ($this->devTasks->isConfigured() && $needsSync) {
            $fetchStatuses = match ($status) {
                'completed' => ['completed'],
                'all' => ['pending', 'in_progress', 'on_hold', 'under_review', 'completed'],
                'pending', 'in_progress', 'on_hold', 'under_review' => [$status],
                default => ['pending', 'in_progress', 'on_hold', 'under_review'],
            };
            $syncRes = $this->devTasks->syncTasks($fetchStatuses, false);
            Cache::put('devtask_recent_sync_'.$status, true, now()->addSeconds(8));
        }

        $q = DevTaskItem::query()->orderByDesc('external_id')->limit(25);
        if ($status === 'active') {
            $q->whereIn('status', ['pending', 'in_progress', 'on_hold', 'under_review']);
        } elseif ($status !== 'all') {
            $q->where('status', $status);
        }

        $tabCounts = json_decode((string) AssistantSetting::getValue('devtask_tab_counts', '{}'), true) ?: [];

        return [
            'ok' => true,
            'devtask_connected' => $this->devTasks->isConfigured(),
            'sync_result' => $syncRes,
            'tab_counts' => $tabCounts,
            'tasks' => $q->get(['external_id', 'title', 'client_name', 'client_url', 'task_type', 'priority', 'status', 'deadline_text', 'deadline_relative', 'assignee'])->toArray(),
        ];
    }

    private function toolInspectDevTask(array $args): array
    {
        $id = (int) ($args['task_id'] ?? 0);
        if ($id <= 0) {
            return ['ok' => false, 'error' => 'Valid numeric task_id is required.'];
        }

        return $this->devTasks->fetchTaskDetail($id);
    }

    private function toolUpdateDevTaskStatus(array $args): array
    {
        $id = (int) ($args['task_id'] ?? 0);
        $status = (string) ($args['status'] ?? '');
        $comment = isset($args['comment']) ? (string) $args['comment'] : null;

        if ($id <= 0 || $status === '') {
            return ['ok' => false, 'error' => 'Both task_id and status are required.'];
        }

        return $this->devTasks->updateTaskStatus($id, $status, $comment);
    }

    private function toolAddDevTaskComment(array $args): array
    {
        $id = (int) ($args['task_id'] ?? 0);
        $comment = trim((string) ($args['comment'] ?? ''));

        if ($id <= 0 || $comment === '') {
            return ['ok' => false, 'error' => 'Both task_id and comment are required.'];
        }

        return $this->devTasks->postComment($id, $comment);
    }

    private function toolQueueAntigravityPlan(array $args): array
    {
        $task = AssistantTask::create([
            'title' => $args['title'] ?? 'Antigravity Plan',
            'description' => $args['instructions'] ?? '',
            'type' => 'antigravity_plan',
            'priority' => $args['priority'] ?? 'high',
            'status' => 'pending',
            'requires_approval' => false,
            'payload' => [
                'workspace' => $args['workspace'] ?? 'G:\\laragon\\www\\AI MODEL',
            ],
        ]);

        $runnerEnabled = AssistantSetting::getValue('antigravity_runner_enabled', '0') === '1';

        return [
            'ok' => true,
            'plan_id' => $task->id,
            'title' => $task->title,
            'status' => 'queued_for_antigravity',
            'runner_enabled' => $runnerEnabled,
            'message' => $runnerEnabled
                ? 'Plan queued! Antigravity runner is ON and will execute it within 5 minutes.'
                : 'Plan queued! Note: Antigravity runner is currently OFF to save credits — turn on AGY RUNNER in Q.U.B.I.T. (or tell me to turn it on) to execute it.',
        ];
    }

    private function toolToggleAntigravityRunner(array $args): array
    {
        $enabled = (bool) ($args['enabled'] ?? false);
        AssistantSetting::setValue('antigravity_runner_enabled', $enabled ? '1' : '0');

        return [
            'ok' => true,
            'runner_enabled' => $enabled,
            'message' => $enabled
                ? 'Antigravity 5-min Runner চালু করে দিয়েছি!'
                : 'Antigravity 5-min Runner বন্ধ করে দিয়েছি — আর কোনো বাড়তি ক্রেডিট কাটবে না!',
        ];
    }

    private function toolSearchWeb(array $args): array
    {
        $query = trim((string) ($args['query'] ?? ''));

        return $this->webSearch->search($query, 6);
    }

    private function toolGetCurrentDatetime(): array
    {
        $tz = (string) config('app.timezone', 'Asia/Dhaka');
        $now = now()->timezone($tz);

        return [
            'ok' => true,
            'iso' => $now->toIso8601String(),
            'date' => $now->toDateString(),
            'day_of_week' => $now->format('l'),
            'month' => $now->format('F'),
            'year' => (int) $now->format('Y'),
            'time' => $now->format('h:i:s A'),
            'timezone' => $tz,
            'offset' => $now->format('P'),
            'formatted' => $now->format('l, d F Y, h:i:s A (P T)'),
        ];
    }

    private function toolGetSystemStatus(): array
    {
        return [
            'ok' => true,
            'qubit_core_online' => ! empty($this->getApiKey()),
            'qubit_core_engine' => $this->getModelDisplayName(),
            'google_connected' => $this->google->isConnected(),
            'telegram_connected' => $this->telegram->isConfigured(),
            'devtask_connected' => $this->devTasks->isConfigured(),
            'devtask_active_count' => DevTaskItem::whereIn('status', ['pending', 'in_progress', 'on_hold', 'under_review'])->count(),
            'pending_tasks' => AssistantTask::whereIn('status', ['pending', 'scheduled'])->count(),
            'awaiting_approval' => AssistantTask::where('status', 'awaiting_approval')->count(),
            'unread_emails' => EmailItem::whereIn('status', ['unread', 'summarized', 'draft_ready'])->count(),
            'queued_youtube_uploads' => YoutubeUpload::whereIn('status', ['draft', 'scheduled'])->count(),
            'memories_count' => AssistantMemory::count(),
            'briefing_enabled' => AssistantSetting::getValue('briefing_enabled', '0') === '1',
        ];
    }

    private function toolListCalendarEvents(array $args): array
    {
        $days = (int) ($args['days'] ?? 7);
        $query = isset($args['query']) ? (string) $args['query'] : null;

        return $this->google->listCalendarEvents($days, 15, $query);
    }

    private function toolCreateCalendarEvent(array $args): array
    {
        $summary = trim((string) ($args['summary'] ?? ''));
        $startTime = trim((string) ($args['start_time'] ?? ''));

        if ($summary === '' || $startTime === '') {
            return ['ok' => false, 'error' => 'Both summary and start_time are required.'];
        }

        return $this->google->createCalendarEvent(
            $summary,
            $startTime,
            isset($args['end_time']) ? (string) $args['end_time'] : null,
            isset($args['description']) ? (string) $args['description'] : null,
            isset($args['location']) ? (string) $args['location'] : null,
        );
    }

    private function toolDeleteCalendarEvent(array $args): array
    {
        $eventId = trim((string) ($args['event_id'] ?? ''));
        if ($eventId === '') {
            return ['ok' => false, 'error' => 'event_id is required.'];
        }

        return $this->google->deleteCalendarEvent($eventId);
    }

    private function toolGetDailyBriefing(array $args): array
    {
        $sendToTelegram = (bool) ($args['send_to_telegram'] ?? false);

        if ($sendToTelegram) {
            return $this->briefing->sendBriefing(true);
        }

        return $this->briefing->build(true);
    }

    private function toolRememberNote(array $args): array
    {
        $title = trim((string) ($args['title'] ?? ''));
        $content = trim((string) ($args['content'] ?? ''));
        if ($title === '' || $content === '') {
            return ['ok' => false, 'error' => 'Both title and content are required.'];
        }

        $category = (string) ($args['category'] ?? 'general');
        if (! in_array($category, AssistantMemory::CATEGORIES, true)) {
            $category = 'general';
        }

        $memory = AssistantMemory::updateOrCreate(
            ['title' => mb_substr($title, 0, 160)],
            [
                'category' => $category,
                'content' => $content,
                'is_pinned' => (bool) ($args['is_pinned'] ?? false),
                'last_recalled_at' => now(),
            ]
        );

        return [
            'ok' => true,
            'memory_id' => $memory->id,
            'title' => $memory->title,
            'category' => $memory->category,
            'is_pinned' => $memory->is_pinned,
        ];
    }

    private function toolRecallMemories(array $args): array
    {
        $query = trim((string) ($args['query'] ?? ''));
        $category = (string) ($args['category'] ?? 'all');

        $q = AssistantMemory::query()->orderByDesc('is_pinned')->latest('id')->limit(20);
        if ($category !== '' && $category !== 'all') {
            $q->where('category', $category);
        }
        if ($query !== '') {
            $like = '%'.$query.'%';
            $q->where(function ($sub) use ($like) {
                $sub->where('title', 'like', $like)->orWhere('content', 'like', $like);
            });
        }

        $items = $q->get(['id', 'title', 'category', 'content', 'is_pinned', 'updated_at']);
        if ($items->isNotEmpty()) {
            AssistantMemory::whereIn('id', $items->pluck('id'))->update(['last_recalled_at' => now()]);
        }

        return [
            'ok' => true,
            'count' => $items->count(),
            'memories' => $items->toArray(),
        ];
    }

    private function toolForgetMemory(array $args): array
    {
        $id = isset($args['memory_id']) ? (int) $args['memory_id'] : 0;
        $title = trim((string) ($args['title'] ?? ''));

        $memory = $id > 0
            ? AssistantMemory::find($id)
            : ($title !== '' ? AssistantMemory::where('title', 'like', '%'.$title.'%')->first() : null);

        if (! $memory) {
            return ['ok' => false, 'error' => 'Matching memory not found.'];
        }

        $deletedTitle = $memory->title;
        $memory->delete();

        return ['ok' => true, 'deleted_title' => $deletedTitle];
    }

    private function toolSearchBrain(array $args): array
    {
        $query = trim((string) ($args['query'] ?? ''));
        $limit = max(1, min(10, (int) ($args['limit'] ?? 5)));
        $matches = $this->brain->search($query, $limit, 0.8);

        return [
            'ok' => true,
            'query' => $query,
            'count' => count($matches),
            'matches' => $matches,
        ];
    }

    private function toolSaveToBrain(array $args): array
    {
        $title = trim((string) ($args['title'] ?? ''));
        $content = trim((string) ($args['content'] ?? ''));
        $category = (string) ($args['category'] ?? 'general');

        $source = $this->brain->ingestText($title, $content, $category, 'text');

        return [
            'ok' => true,
            'source_id' => $source->id,
            'title' => $source->title,
            'chunks' => $source->chunk_count,
        ];
    }
}
