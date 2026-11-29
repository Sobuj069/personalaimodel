<?php

namespace Tests\Feature;

use App\Models\AssistantSetting;
use App\Models\AssistantTask;
use App\Models\EmailItem;
use App\Models\User;
use App\Models\YoutubeUpload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_and_default_owner_is_created(): void
    {
        $this->get('/')->assertRedirect('/login');

        $this->get('/login')->assertOk()->assertSee('Q.U.B.I.T.');
        $this->assertDatabaseHas('users', ['email' => 'owner@myai.local']);

        $this->post('/login', [
            'email' => 'owner@myai.local',
            'password' => 'assistant123',
        ])->assertRedirect('/');
    }

    public function test_authenticated_owner_can_access_dashboard_and_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertOk()->assertSee('Neural Command');

        $this->actingAs($user)
            ->getJson('/api/state')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonStructure(['status', 'stats', 'messages', 'tasks', 'emails', 'youtube_uploads', 'notifications']);
    }

    public function test_task_lifecycle_and_secret_cron_endpoint(): void
    {
        $user = User::factory()->create();
        AssistantSetting::setValue('cron_secret_token', 'test-secret-123');

        $create = $this->actingAs($user)->postJson('/api/tasks', [
            'title' => 'Remind me to edit video',
            'description' => 'Finish intro editing',
            'type' => 'reminder',
            'priority' => 'high',
        ]);
        $create->assertOk()->assertJsonPath('ok', true);

        // Unauthorized cron token rejected
        $this->getJson('/cron/run?token=wrong')->assertStatus(403);

        // Valid cron token executes pending task
        $this->getJson('/cron/run?token=test-secret-123')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('summary.tasks_completed', 1);

        $this->assertDatabaseHas('assistant_tasks', [
            'title' => 'Remind me to edit video',
            'status' => 'completed',
        ]);
    }

    public function test_gemini_chat_executes_function_calling_tool_loop(): void
    {
        $user = User::factory()->create();
        config(['services.groq.api_key' => null, 'services.gemini.model' => 'gemini-3.5-flash-lite']);
        AssistantSetting::setValue('gemini_api_key', 'fake-test-key', true);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'status' => 'requires_action',
                    'steps' => [
                        [
                            'type' => 'function_call',
                            'id' => 'fc_test_1',
                            'name' => 'create_task',
                            'arguments' => [
                                'title' => 'Upload AI Tutorial',
                                'type' => 'youtube_upload',
                                'priority' => 'high',
                            ],
                        ],
                    ],
                ], 200)
                ->push([
                    'status' => 'completed',
                    'steps' => [
                        [
                            'type' => 'model_output',
                            'content' => [
                                ['type' => 'text', 'text' => 'Done! Ami apnar jonno Upload AI Tutorial task create kore diyechi.'],
                            ],
                        ],
                    ],
                ], 200),
        ]);

        $res = $this->actingAs($user)->postJson('/api/chat', [
            'message' => 'Upload AI Tutorial name ekta task add koro',
        ]);

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('tools_used.0.name', 'create_task');

        $this->assertDatabaseHas('assistant_tasks', [
            'title' => 'Upload AI Tutorial',
            'type' => 'youtube_upload',
        ]);
    }

    public function test_demo_email_and_youtube_queue_workflows(): void
    {
        $user = User::factory()->create();

        $emailRes = $this->actingAs($user)->postJson('/api/emails/simulate');
        $emailRes->assertOk();
        $emailId = $emailRes->json('email.id');

        $this->actingAs($user)
            ->postJson("/api/emails/{$emailId}/reply", ['reply_body' => 'Thanks for reaching out!'])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame('replied', EmailItem::find($emailId)->status);

        $ytRes = $this->actingAs($user)->postJson('/api/youtube', [
            'title' => 'My First Automated Upload',
            'description' => 'Uploaded by Personal AI',
            'tags' => 'ai, laravel, automation',
            'privacy_status' => 'private',
            'video_source' => 'google_drive',
            'drive_file_id' => 'drive_12345',
        ]);

        $ytRes->assertOk()->assertJsonPath('ok', true);
        $this->assertSame(1, YoutubeUpload::count());
    }

    public function test_email_chat_forces_live_gmail_sync_and_reconciles_read_status(): void
    {
        $user = User::factory()->create();
        config(['services.groq.api_key' => null, 'services.gemini.model' => 'gemini-3.5-flash-lite']);
        AssistantSetting::setValue('gemini_api_key', 'fake-test-key', true);
        AssistantSetting::setValue('google_access_token', 'fake-google-token', true);
        AssistantSetting::setValue('google_token_expires_at', now()->addHour()->toIso8601String());

        // Pre-existing old unread email in local DB that has since been read in Gmail
        $oldMail = EmailItem::create([
            'gmail_message_id' => 'msg_old_read',
            'from_name' => 'Google',
            'from_email' => 'no-reply@accounts.google.com',
            'subject' => '2-Step Verification turned on',
            'snippet' => 'Old notification',
            'status' => 'unread',
            'received_at' => now()->subDay(),
        ]);

        Http::fake([
            'gmail.googleapis.com/gmail/v1/users/me/messages?*' => Http::response([
                'messages' => [
                    ['id' => 'msg_new_today'],
                ],
            ], 200),
            'gmail.googleapis.com/gmail/v1/users/me/messages/msg_new_today*' => Http::response([
                'id' => 'msg_new_today',
                'threadId' => 'thread_new',
                'labelIds' => ['INBOX', 'UNREAD'],
                'snippet' => 'Ki obostha',
                'internalDate' => (string) (now()->getTimestampMs()),
                'payload' => [
                    'headers' => [
                        ['name' => 'From', 'value' => 'Johirul islam Sobuj <sobuj@example.com>'],
                        ['name' => 'Subject', 'value' => 'Hello'],
                    ],
                    'mimeType' => 'text/plain',
                    'body' => ['data' => rtrim(strtr(base64_encode('Ki obostha'), '+/', '-_'), '=')],
                ],
            ], 200),
            'generativelanguage.googleapis.com/*' => Http::response([
                'status' => 'completed',
                'steps' => [
                    [
                        'type' => 'model_output',
                        'content' => [
                            ['type' => 'text', 'text' => 'আপনার ১টি নতুন আনরিড ইমেইল এসেছে Johirul islam Sobuj এর কাছ থেকে: Hello - Ki obostha।'],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $res = $this->actingAs($user)->postJson('/api/chat', [
            'message' => 'Amar unread email gulo check kore summary dao',
        ]);

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('tools_used.0.name', 'check_emails')
            ->assertJsonPath('tools_used.0.result.unread_count', 1)
            ->assertJsonPath('tools_used.0.result.emails.0.subject', 'Hello');

        // Old already-read mail reconciled from unread -> read, new today's mail synced as unread
        $this->assertSame('read', $oldMail->fresh()->status);
        $this->assertDatabaseHas('email_items', [
            'gmail_message_id' => 'msg_new_today',
            'from_name' => 'Johirul islam Sobuj',
            'subject' => 'Hello',
            'status' => 'unread',
        ]);
    }

    public function test_selectable_chat_mode_forces_selected_tool(): void
    {
        $user = User::factory()->create();
        config(['services.groq.api_key' => null, 'services.gemini.model' => 'gemini-3.5-flash-lite']);
        AssistantSetting::setValue('gemini_api_key', 'fake-test-key', true);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'status' => 'completed',
                'steps' => [
                    [
                        'type' => 'model_output',
                        'content' => [
                            ['type' => 'text', 'text' => 'সব সিস্টেম অনলাইন আছে।'],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $res = $this->actingAs($user)->postJson('/api/chat', [
            'message' => 'check',
            'mode' => 'status',
        ]);

        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('tools_used.0.name', 'get_system_status');
    }
}
