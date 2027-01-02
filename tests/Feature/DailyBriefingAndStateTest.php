<?php

namespace Tests\Feature;

use App\Models\AssistantMemory;
use App\Models\AssistantNotification;
use App\Models\AssistantSetting;
use App\Models\AssistantTask;
use App\Models\DevTaskItem;
use App\Models\EmailItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyBriefingAndStateTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_state_returns_all_tab_data_safely_with_malformed_utf8(): void
    {
        $user = User::factory()->create();

        AssistantTask::create([
            'title' => 'Follow up client',
            'type' => 'reminder',
            'status' => 'pending',
        ]);
        EmailItem::create([
            'from_email' => 'client@example.com',
            'from_name' => 'Client',
            'subject' => 'Project Update',
            'snippet' => 'Invalid bytes: '."\xB1\x31",
            'body' => 'Body with bad utf8 '."\x80\x81",
            'status' => 'unread',
            'received_at' => now(),
        ]);
        DevTaskItem::create([
            'external_id' => 999,
            'title' => 'Fix header alignment',
            'status' => 'pending',
        ]);
        AssistantMemory::create([
            'title' => 'Server Note',
            'category' => 'project',
            'content' => 'Production domain is qubitai.smcloudit.top',
            'is_pinned' => true,
        ]);
        AssistantNotification::create([
            'title' => 'System Alert',
            'message' => 'Everything running smoothly',
            'level' => 'info',
            'is_read' => false,
        ]);

        $res = $this->actingAs($user)->getJson('/api/state');
        $res->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(1, 'tasks')
            ->assertJsonCount(1, 'emails')
            ->assertJsonCount(1, 'dev_tasks')
            ->assertJsonCount(1, 'memories')
            ->assertJsonCount(1, 'notifications');
    }

    public function test_daily_auto_morning_briefing_runs_once_per_day_and_supports_force_refresh(): void
    {
        $user = User::factory()->create();
        AssistantSetting::setValue('owner_name', 'Sobuj');
        AssistantTask::create([
            'title' => 'Call designer',
            'type' => 'reminder',
            'status' => 'pending',
        ]);

        // First call of the day auto-shows morning briefing & logs it in Alert Feed
        $first = $this->actingAs($user)->postJson('/api/briefing/daily-auto');
        $first->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('should_show', true)
            ->assertJsonPath('briefing.counts.pending_tasks', 1);
        $this->assertStringContainsString('মর্নিং ব্রিফিং', (string) $first->json('spoken_text'));
        $this->assertDatabaseHas('assistant_notifications', [
            'title' => 'Q.U.B.I.T. Daily Morning Briefing',
        ]);

        // Second call on the same day skips auto-popup
        $second = $this->actingAs($user)->postJson('/api/briefing/daily-auto');
        $second->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('should_show', false);

        // Force refresh still returns fresh briefing without duplicating Alert Feed entry
        $forced = $this->actingAs($user)->postJson('/api/briefing/daily-auto', ['force' => true]);
        $forced->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('should_show', true);
        $this->assertSame(1, AssistantNotification::where('title', 'Q.U.B.I.T. Daily Morning Briefing')->count());
    }

    public function test_dashboard_separates_youtube_and_facebook_and_renders_morning_briefing_modal(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('data-tab="yt-analytics"', false)
            ->assertSee('data-tab="fb-analytics"', false)
            ->assertSee('data-tab="youtube"', false)
            ->assertSee('YOUTUBE STUDIO')
            ->assertSee('FACEBOOK META')
            ->assertSee('UPLOAD STUDIO')
            ->assertSee('id="morning-briefing-modal"', false);
    }
}
