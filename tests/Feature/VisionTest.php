<?php

namespace Tests\Feature;

use App\Models\AssistantMemory;
use App\Models\AssistantSetting;
use App\Models\KnownFace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_personal_face_id_vault_crud_and_seen_tracking(): void
    {
        $user = User::factory()->create();
        $descriptor = array_fill(0, 128, 0.1234);

        // Enroll face
        $createRes = $this->actingAs($user)->postJson('/api/vision/faces', [
            'name' => 'Boss Sobuj',
            'relation' => 'Owner',
            'notes' => 'Creator of Q.U.B.I.T.',
            'descriptor' => $descriptor,
            'avatar_base64' => 'data:image/jpeg;base64,abc123',
        ]);

        $createRes->assertCreated()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('face.name', 'Boss Sobuj')
            ->assertJsonPath('face.relation', 'Owner');

        $faceId = $createRes->json('face.id');

        // List faces
        $this->actingAs($user)->getJson('/api/vision/faces')
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(1, 'faces');

        // Mark seen
        $this->actingAs($user)->postJson("/api/vision/faces/{$faceId}/seen")
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertNotNull(KnownFace::find($faceId)?->last_seen_at);

        // Delete face
        $this->actingAs($user)->deleteJson("/api/vision/faces/{$faceId}")
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseCount('known_faces', 0);
    }

    public function test_jarvis_visual_scanner_identifies_object_and_enriches_with_live_web_search(): void
    {
        $user = User::factory()->create();
        AssistantSetting::setValue('groq_api_key', 'fake-groq-key-long-enough-123456', true);
        AssistantSetting::setValue('gemini_api_key', '', true);

        Http::fake([
            'api.groq.com/openai/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'subject' => 'Shaheed Minar, Dhaka',
                            'category' => 'landmark',
                            'search_query' => 'Shaheed Minar Dhaka',
                            'summary_bn' => 'বস, এটা ঢাকার কেন্দ্রীয় শহীদ মিনার—১৯৫২ সালের ভাষা আন্দোলনের স্মৃতিস্তম্ভ।',
                            'details' => ['অবস্থান: ঢাকা বিশ্ববিদ্যালয় এলাকা', 'স্থপতি: হামিদুর রহমান'],
                            'contact' => ['name' => '', 'title' => '', 'company' => '', 'phone' => '', 'email' => '', 'website' => ''],
                        ], JSON_UNESCAPED_UNICODE),
                    ],
                ]],
            ], 200),
            'en.wikipedia.org/w/api.php*' => Http::response([
                'query' => [
                    'pages' => [
                        '101' => [
                            'index' => 1,
                            'title' => 'Shaheed Minar, Dhaka',
                            'extract' => 'The Shaheed Minar is a national monument in Dhaka, Bangladesh.',
                            'revisions' => [['slots' => ['main' => ['*' => '']]]],
                        ],
                    ],
                ],
            ], 200),
            'news.google.com/rss/search*' => Http::response('<rss><channel></channel></rss>', 200),
        ]);

        $image = UploadedFile::fake()->image('landmark.jpg', 200, 200);

        $this->actingAs($user)->post('/api/vision/scan', [
            'image' => $image,
            'mode' => 'landmark',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('subject', 'Shaheed Minar, Dhaka')
            ->assertJsonPath('category', 'landmark')
            ->assertJsonPath('web_results.0.title', 'Shaheed Minar, Dhaka');
    }

    public function test_save_scanned_visiting_card_to_memory_vault_and_dashboard_renders_vision_tab(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/vision/save-card', [
            'title' => 'Contact: Rahim Ahmed',
            'content' => "name: Rahim Ahmed\nphone: +8801700000000",
        ])
            ->assertCreated()
            ->assertJsonPath('ok', true);

        $this->assertSame(1, AssistantMemory::where('category', 'contact')->count());

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('JARVIS VISION', false)
            ->assertSee('tab-vision', false);
    }
}
