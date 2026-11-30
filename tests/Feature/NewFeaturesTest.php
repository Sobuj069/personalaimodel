<?php

namespace Tests\Feature;

use App\Models\AssistantMemory;
use App\Models\AssistantSetting;
use App\Models\AssistantTask;
use App\Models\ChatMessage;
use App\Models\DevTaskItem;
use App\Models\User;
use App\Services\WebSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NewFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_long_term_memory_crud_pin_and_ai_tool_injection(): void
    {
        $user = User::factory()->create();

        // Create memory via API
        $createRes = $this->actingAs($user)->postJson('/api/memories', [
            'title' => 'Client Deploy Rule',
            'category' => 'project',
            'content' => 'Always run php artisan optimize:clear after deploying Fast IT apps.',
            'is_pinned' => true,
        ]);

        $createRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('memory.title', 'Client Deploy Rule')
            ->assertJsonPath('memory.is_pinned', true);

        $memoryId = $createRes->json('memory.id');

        // Toggle pin off & back on
        $this->actingAs($user)->postJson("/api/memories/{$memoryId}/pin")
            ->assertOk()
            ->assertJsonPath('memory.is_pinned', false);

        $this->actingAs($user)->postJson("/api/memories/{$memoryId}/pin")
            ->assertOk()
            ->assertJsonPath('memory.is_pinned', true);

        // Verify AI chat system_instruction includes pinned memory and can invoke remember_note
        config(['services.groq.api_key' => null, 'services.gemini.model' => 'gemini-3.5-flash-lite']);
        AssistantSetting::setValue('gemini_api_key', 'fake-test-key', true);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'status' => 'requires_action',
                    'steps' => [
                        [
                            'type' => 'function_call',
                            'id' => 'fc_mem_1',
                            'name' => 'remember_note',
                            'arguments' => [
                                'title' => 'Preferred Language',
                                'content' => 'Boss prefers crisp Bangladeshi Bangla replies.',
                                'category' => 'preference',
                                'is_pinned' => true,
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
                                ['type' => 'text', 'text' => 'মনে রেখেছি! আপনার পছন্দ সেভ করা হয়েছে।'],
                            ],
                        ],
                    ],
                ], 200),
        ]);

        $chatRes = $this->actingAs($user)->postJson('/api/chat', [
            'message' => 'Mone rakho ami Bangla reply pochondo kori',
        ]);

        $chatRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('tools_used.0.name', 'remember_note');

        $this->assertDatabaseHas('assistant_memories', [
            'title' => 'Preferred Language',
            'category' => 'preference',
            'is_pinned' => 1,
        ]);

        Http::assertSent(function ($request) {
            $body = $request->data();

            return str_contains((string) ($body['system_instruction'] ?? ''), 'Client Deploy Rule');
        });

        // Delete memory
        $this->actingAs($user)->deleteJson("/api/memories/{$memoryId}")->assertOk();
        $this->assertNull(AssistantMemory::find($memoryId));
    }

    public function test_daily_morning_briefing_preview_manual_send_and_cron_dispatch(): void
    {
        $user = User::factory()->create();
        config([
            'services.devtask.email' => null,
            'services.devtask.password' => null,
            'services.google.client_id' => null,
        ]);
        AssistantSetting::setValue('cron_secret_token', 'brief-cron-token');

        DevTaskItem::create([
            'external_id' => 301,
            'title' => 'Fix checkout button',
            'client_name' => 'Demo Client',
            'status' => 'pending',
            'deadline_relative' => 'Today',
        ]);

        AssistantTask::create([
            'title' => 'Call designer',
            'type' => 'reminder',
            'status' => 'scheduled',
            'scheduled_at' => now()->addHours(2),
        ]);

        // Preview briefing
        $preview = $this->actingAs($user)->getJson('/api/briefing/preview');
        $preview->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('counts.active_devtasks', 1)
            ->assertJsonPath('counts.pending_tasks', 1);

        $this->assertStringContainsString('Fix checkout button', $preview->json('summary_text'));

        // Save briefing settings enabled for current minute or earlier
        $this->actingAs($user)->postJson('/api/settings', [
            'briefing_enabled' => 1,
            'briefing_time' => '00:00',
        ])->assertOk();

        // Cron dispatch should send the briefing once today
        $cronRes = $this->getJson('/cron/run?token=brief-cron-token');
        $cronRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('summary.briefing_sent', true);

        $this->assertSame(now()->toDateString(), AssistantSetting::getValue('briefing_last_sent_date'));
        $this->assertDatabaseHas('assistant_notifications', [
            'title' => 'Q.U.B.I.T. Daily Morning Briefing',
        ]);

        // Second cron hit today should NOT re-send automatically
        $this->getJson('/cron/run?token=brief-cron-token')
            ->assertOk()
            ->assertJsonPath('summary.briefing_sent', false);

        // Manual send works anytime
        $this->actingAs($user)->postJson('/api/briefing/send')
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_google_calendar_list_create_delete_and_chat_mode(): void
    {
        $user = User::factory()->create();
        config(['services.groq.api_key' => null, 'services.gemini.model' => 'gemini-3.5-flash-lite']);
        AssistantSetting::setValue('gemini_api_key', 'fake-test-key', true);
        AssistantSetting::setValue('google_access_token', 'fake-google-token', true);
        AssistantSetting::setValue('google_token_expires_at', now()->addHour()->toIso8601String());

        Http::fake([
            'www.googleapis.com/calendar/v3/calendars/primary/events*' => Http::sequence()
                ->push([
                    'items' => [
                        [
                            'id' => 'evt_101',
                            'summary' => 'Client Strategy Sync',
                            'location' => 'Google Meet',
                            'start' => ['dateTime' => now()->addHours(3)->toRfc3339String()],
                            'end' => ['dateTime' => now()->addHours(4)->toRfc3339String()],
                        ],
                    ],
                ], 200)
                ->push([
                    'id' => 'evt_102',
                    'summary' => 'Laravel Review',
                    'start' => ['dateTime' => now()->addDay()->toRfc3339String()],
                    'end' => ['dateTime' => now()->addDay()->addHour()->toRfc3339String()],
                ], 200)
                ->push([], 204)
                ->push([
                    'items' => [
                        [
                            'id' => 'evt_101',
                            'summary' => 'Client Strategy Sync',
                            'start' => ['dateTime' => now()->addHours(3)->toRfc3339String()],
                            'end' => ['dateTime' => now()->addHours(4)->toRfc3339String()],
                        ],
                    ],
                ], 200),
            'generativelanguage.googleapis.com/*' => Http::response([
                'status' => 'completed',
                'steps' => [
                    [
                        'type' => 'model_output',
                        'content' => [
                            ['type' => 'text', 'text' => 'আপনার Client Strategy Sync মিটিং রয়েছে।'],
                        ],
                    ],
                ],
            ], 200),
        ]);

        // List events
        $this->actingAs($user)->getJson('/api/calendar/events')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('events.0.summary', 'Client Strategy Sync');

        // Create event
        $this->actingAs($user)->postJson('/api/calendar/events', [
            'summary' => 'Laravel Review',
            'start_time' => now()->addDay()->format('Y-m-d\TH:i'),
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('event.id', 'evt_102');

        // Delete event
        $this->actingAs($user)->deleteJson('/api/calendar/events/evt_102')
            ->assertOk()
            ->assertJsonPath('ok', true);

        // Chat calendar mode auto-fetches calendar events
        $this->actingAs($user)->postJson('/api/chat', [
            'message' => 'check meetings',
            'mode' => 'calendar',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('tools_used.0.name', 'list_calendar_events');
    }

    public function test_multimodal_chat_with_image_attachment_routes_to_gemini_vision(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        config(['services.groq.api_key' => 'fake-groq-key', 'services.gemini.model' => 'gemini-3.5-flash-lite']);
        AssistantSetting::setValue('groq_api_key', 'fake-groq-key-long-enough-123456', true);
        AssistantSetting::setValue('gemini_api_key', 'fake-test-key', true);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'status' => 'completed',
                'steps' => [
                    [
                        'type' => 'model_output',
                        'content' => [
                            ['type' => 'text', 'text' => 'স্ক্রিনশটটি বিশ্লেষণ করেছি, সব ঠিক আছে।'],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $image = UploadedFile::fake()->image('bug-screenshot.png', 100, 100);

        $res = $this->actingAs($user)->post('/api/chat', [
            'message' => 'Ei screenshot-e ki error ache dekho',
            'attachment' => $image,
        ], ['Accept' => 'application/json']);

        $res->assertOk()
            ->assertJsonPath('ok', true);

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), 'generativelanguage.googleapis.com')) {
                return false;
            }
            $input = $request->data()['input'] ?? [];
            $lastTurn = end($input);
            $parts = $lastTurn['content'] ?? [];
            foreach ($parts as $part) {
                if (($part['type'] ?? '') === 'image' && ! empty($part['data'])) {
                    return true;
                }
            }

            return false;
        });

        $userMsg = ChatMessage::where('role', 'user')->latest('id')->first();
        $this->assertNotNull($userMsg);
        $this->assertCount(1, $userMsg->attachments);
        $this->assertTrue($userMsg->attachments[0]['is_image']);

        $filename = $userMsg->attachments[0]['filename'];
        $this->actingAs($user)->get("/api/chat/attachments/{$filename}")->assertOk();
    }

    public function test_pwa_manifest_service_worker_and_icons_are_configured(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
        $this->assertFileExists(public_path('icons/icon-maskable-512.png'));
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));

        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('Q.U.B.I.T.', $manifest['short_name'] ?? null);

        $this->get('/login')
            ->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('/sw.js', false);

        $user = User::factory()->create();
        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('INSTALL APP', false);
    }

    public function test_local_ollama_custom_bangla_model_chat(): void
    {
        $user = User::factory()->create();
        config(['services.groq.api_key' => null, 'services.gemini.api_key' => null]);
        AssistantSetting::setValue('gemini_model', 'ollama:qubit-bangla');
        AssistantSetting::setValue('ollama_url', 'http://127.0.0.1:11434');

        Http::fake([
            '127.0.0.1:11434/api/chat' => Http::response([
                'model' => 'qubit-bangla',
                'message' => [
                    'role' => 'assistant',
                    'content' => 'আমি Q.U.B.I.T., বস সবুজের নিজস্ব অফলাইন বাংলা এআই মডেল।',
                ],
                'done' => true,
            ], 200),
        ]);

        $this->actingAs($user)->postJson('/api/chat', [
            'message' => 'তুমি কে?',
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('model', 'ollama:qubit-bangla')
            ->assertJsonPath('model_label', 'QUBIT-BANGLA LOCAL')
            ->assertJsonPath('reply', 'আমি Q.U.B.I.T., বস সবুজের নিজস্ব অফলাইন বাংলা এআই মডেল।');

        Http::assertSent(fn ($req) => $req->url() === 'http://127.0.0.1:11434/api/chat'
            && ($req->data()['model'] ?? '') === 'qubit-bangla');
    }

    public function test_web_search_normalizes_banglish_and_bangla_queries(): void
    {
        $ws = app(WebSearchService::class);

        $this->assertSame(
            '2026 bangladesh Prime Minister',
            $ws->normalizeSearchQuery('2026 sal er bangladesh er prime minster k ?')
        );
        $this->assertSame(
            'Bangladesh current Prime Minister',
            $ws->normalizeSearchQuery('বাংলাদেশের বর্তমান প্রধানমন্ত্রী কে?')
        );
        $this->assertSame(
            'dhaka weather',
            $ws->normalizeSearchQuery('ajker dhaka er abohawa kemon?')
        );
    }
}
