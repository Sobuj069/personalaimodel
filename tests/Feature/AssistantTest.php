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

        $this->actingAs($user)->get('/')->assertOk()->assertSee('Neural Command Interface');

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
}
