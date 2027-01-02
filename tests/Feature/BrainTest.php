<?php

namespace Tests\Feature;

use App\Models\AssistantSetting;
use App\Models\BrainChunk;
use App\Models\BrainSource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BrainTest extends TestCase
{
    use RefreshDatabase;

    public function test_brain_stores_large_text_chunks_searches_and_cascades_delete(): void
    {
        $user = User::factory()->create();

        $longDoc = str_repeat("Bangladesh agriculture produces rice, jute, tea, and mangoes across fertile river deltas.\n\n", 15)
            .'Special Reference Code: QUBIT-DELTA-9042 means annual monsoon harvest starts in June with 18% yield growth in Khulna.'
            ."\n\n".str_repeat("Software engineering teams use Laravel, PHP, MySQL, and automated tests to ship reliably.\n\n", 10);

        $createRes = $this->actingAs($user)->postJson('/api/brain/text', [
            'title' => 'Bangladesh Public Agriculture Report 2027',
            'category' => 'dataset',
            'content' => $longDoc,
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('source.category', 'dataset');

        $sourceId = (int) $createRes->json('source.id');
        $this->assertGreaterThan(1, BrainChunk::where('brain_source_id', $sourceId)->count());

        // List sources & stats
        $this->actingAs($user)->getJson('/api/brain')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('stats.total_sources', 1)
            ->assertJsonCount(1, 'sources');

        // Search retrieves the exact matching chunk containing QUBIT-DELTA-9042
        $searchRes = $this->actingAs($user)->getJson('/api/brain/search?q='.urlencode('QUBIT-DELTA-9042 Khulna harvest'));
        $searchRes->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('results.0.source_id', $sourceId);
        $this->assertStringContainsString('18% yield growth in Khulna', (string) $searchRes->json('results.0.content'));

        // Inspect chunks
        $this->actingAs($user)->getJson("/api/brain/{$sourceId}")
            ->assertOk()
            ->assertJsonPath('source.id', $sourceId);

        // Delete cascades chunks
        $this->actingAs($user)->deleteJson("/api/brain/{$sourceId}")
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame(0, BrainSource::count());
        $this->assertSame(0, BrainChunk::count());
    }

    public function test_brain_file_upload_and_ssrf_safe_url_import(): void
    {
        $user = User::factory()->create();

        $file = UploadedFile::fake()->createWithContent(
            'company_handbook.txt',
            "Fast IT Solutions office opens at 10:00 AM Sunday to Thursday in Savar, Dhaka.\nআমাদের কাস্টমার সাপোর্ট নম্বর: 01700-123456।"
        );

        $uploadRes = $this->actingAs($user)->postJson('/api/brain/upload', [
            'file' => $file,
            'category' => 'business',
        ]);
        $uploadRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('source.source_type', 'file');

        // Bangla keyword search works on uploaded file
        $bnSearch = $this->actingAs($user)->getJson('/api/brain/search?q='.urlencode('সাপোর্ট নম্বর'));
        $bnSearch->assertOk();
        $this->assertStringContainsString('01700-123456', (string) $bnSearch->json('results.0.content'));

        // Block private localhost URL (SSRF safety)
        $this->actingAs($user)->postJson('/api/brain/url', [
            'url' => 'http://127.0.0.1/secret',
        ])->assertStatus(422)->assertJsonPath('ok', false);

        // Public web URL import strips scripts/styles and stores readable content
        Http::fake([
            'example.com/*' => Http::response(
                '<html><head><title>Public Science Facts</title><style>body{color:red}</style><script>alert(1)</script></head><body><h1>Solar System</h1><p>Jupiter is the largest planet in our solar system with 95 known moons.</p></body></html>',
                200
            ),
        ]);

        $urlRes = $this->actingAs($user)->postJson('/api/brain/url', [
            'url' => 'https://example.com/science',
            'category' => 'web',
        ]);
        $urlRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('source.title', 'Public Science Facts');

        $stored = BrainSource::where('source_type', 'url')->first();
        $this->assertNotNull($stored);
        $this->assertStringContainsString('Jupiter is the largest planet', $stored->raw_content);
        $this->assertStringNotContainsString('alert(1)', $stored->raw_content);
    }

    public function test_ai_chat_auto_retrieves_matching_brain_data_and_dashboard_shows_brain_tab(): void
    {
        $user = User::factory()->create();
        AssistantSetting::setValue('groq_api_key', 'fake-groq-key-long-enough-123456', true);
        AssistantSetting::setValue('gemini_model', 'groq:openai/gpt-oss-120b');

        $this->actingAs($user)->postJson('/api/brain/text', [
            'title' => 'Savar Land Registry Info',
            'category' => 'document',
            'content' => 'Plot 44B Savar Industrial Zone was registered on 14 March 2025 under owner Sobuj Ahmed with area 12.5 decimal.',
        ])->assertCreated();

        $capturedPayload = null;
        Http::fake([
            'api.groq.com/openai/v1/chat/completions' => function ($request) use (&$capturedPayload) {
                $capturedPayload = $request->data();

                return Http::response([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'তোমার Brain-এ থাকা Savar Land Registry Info অনুযায়ী Plot 44B-এর জমির পরিমাণ 12.5 decimal।',
                        ],
                    ]],
                ], 200);
            },
        ]);

        $chatRes = $this->actingAs($user)->postJson('/api/chat', [
            'message' => 'Plot 44B Savar land area koto?',
            'mode' => 'auto',
        ]);

        $chatRes->assertOk()->assertJsonPath('ok', true);
        $this->assertStringContainsString('12.5 decimal', json_encode($capturedPayload));
        $this->assertStringContainsString('MY PERSONAL BRAIN', json_encode($capturedPayload));
        $this->assertSame('search_brain', $chatRes->json('tools_used.0.name'));

        // Dashboard renders BRAIN sidebar button & tab panel
        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('data-tab="brain"', false)
            ->assertSee('id="tab-brain"', false)
            ->assertSee('Brain Knowledge Base');
    }
}
