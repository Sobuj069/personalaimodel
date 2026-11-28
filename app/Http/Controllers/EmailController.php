<?php

namespace App\Http\Controllers;

use App\Models\AssistantTask;
use App\Models\EmailItem;
use App\Services\GeminiAgentService;
use App\Services\GoogleIntegrationService;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmailController extends Controller
{
    public function sync(GoogleIntegrationService $google): JsonResponse
    {
        $result = $google->syncGmailInbox(10);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function simulate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from_email' => ['nullable', 'email'],
            'from_name' => ['nullable', 'string', 'max:120'],
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:4000'],
        ]);

        $email = EmailItem::create([
            'from_name' => $data['from_name'] ?? 'Sponsor Team (Demo)',
            'from_email' => $data['from_email'] ?? 'brand@sponsor-demo.com',
            'subject' => $data['subject'] ?? 'Collaboration Inquiry for Your YouTube Channel',
            'snippet' => mb_substr($data['body'] ?? 'Hi! We loved your latest video and would like to sponsor your next upload. Can you share your rate card and available dates?', 0, 140),
            'body' => $data['body'] ?? "Hi,\n\nWe loved your latest YouTube video and would love to discuss a paid sponsorship for next week. Could you please share your rate card and availability?\n\nBest regards,\nSponsor Team",
            'status' => 'unread',
            'received_at' => now(),
        ]);

        return response()->json(['ok' => true, 'email' => $email]);
    }

    public function analyze(EmailItem $email, GeminiAgentService $gemini, TelegramService $telegram): JsonResponse
    {
        $prompt = <<<PROMPT
Analyze this incoming email and return STRICT JSON with two keys: "summary" (1-2 concise sentences) and "draft_reply" (a polite, helpful professional reply ready to send).
Do not include markdown code fences.

From: {$email->from_name} <{$email->from_email}>
Subject: {$email->subject}
Body:
{$email->body}
PROMPT;

        $res = $gemini->generateText($prompt, 'You are an expert executive email assistant. Return valid JSON only with keys summary and draft_reply.');
        if (! $res['ok']) {
            return response()->json($res, 422);
        }

        $clean = preg_replace('/^```json|```$/m', '', trim($res['text']));
        $decoded = json_decode(trim((string) $clean), true);

        $summary = $decoded['summary'] ?? mb_substr($res['text'], 0, 300);
        $draft = $decoded['draft_reply'] ?? $res['text'];

        $email->update([
            'ai_summary' => $summary,
            'ai_draft_reply' => $draft,
            'status' => 'draft_ready',
        ]);

        $task = AssistantTask::create([
            'title' => "Approve Email Reply: {$email->subject}",
            'description' => "To: {$email->from_email}\nSummary: {$summary}",
            'type' => 'email_reply',
            'status' => 'awaiting_approval',
            'priority' => 'high',
            'requires_approval' => true,
            'payload' => ['email_id' => $email->id, 'reply_body' => $draft],
        ]);

        $telegram->notify(
            'AI Drafted Email Reply',
            "From: {$email->from_email}\nSubject: {$email->subject}\nSummary: {$summary}",
            'action_required',
            $task->id
        );

        return response()->json(['ok' => true, 'email' => $email->fresh()]);
    }

    public function sendReply(Request $request, EmailItem $email, GoogleIntegrationService $google, TelegramService $telegram): JsonResponse
    {
        $data = $request->validate([
            'reply_body' => ['required', 'string', 'max:5000'],
        ]);

        $res = $google->sendEmailReply($email, $data['reply_body']);
        if (! $res['ok']) {
            return response()->json($res, 422);
        }

        $telegram->notify('Email Reply Sent', "Replied to {$email->from_email} ({$email->subject}).", 'success');

        return response()->json(['ok' => true, 'result' => $res, 'email' => $email->fresh()]);
    }
}
