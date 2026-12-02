<?php

namespace Tests\Feature;

use App\Models\AssistantSetting;
use App\Models\User;
use App\Services\GoogleMapsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleMapsTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_google_maps_api_key_in_settings_and_rendering_ui(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/settings', [
            'google_maps_api_key' => 'AIzaSyFakeTestGoogleMapsKey1234567890',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->assertSame(
            'AIzaSyFakeTestGoogleMapsKey1234567890',
            AssistantSetting::getValue('google_maps_api_key')
        );

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('GOOGLE MAPS LINKED', false);
    }

    public function test_google_places_and_directions_with_live_traffic(): void
    {
        AssistantSetting::setValue('google_maps_api_key', 'AIzaSyFakeTestGoogleMapsKey1234567890', true);

        Http::fake([
            'places.googleapis.com/v1/places:searchText' => Http::response([
                'places' => [[
                    'displayName' => ['text' => 'Kacchi Bhai Savar'],
                    'formattedAddress' => 'Savar Bazar, Dhaka',
                    'rating' => 4.6,
                    'userRatingCount' => 1240,
                    'googleMapsUri' => 'https://maps.google.com/?cid=123',
                    'currentOpeningHours' => ['openNow' => true],
                ]],
            ], 200),
            'maps.googleapis.com/maps/api/directions/json*' => Http::response([
                'status' => 'OK',
                'routes' => [[
                    'summary' => 'Dhaka-Aricha Hwy',
                    'legs' => [[
                        'start_address' => 'Savar, Dhaka, Bangladesh',
                        'end_address' => 'Gulshan 2, Dhaka, Bangladesh',
                        'distance' => ['text' => '28.5 km'],
                        'duration' => ['text' => '1 hour 10 mins'],
                        'duration_in_traffic' => ['text' => '1 hour 35 mins'],
                    ]],
                ]],
            ], 200),
        ]);

        $maps = app(GoogleMapsService::class);

        $places = $maps->searchPlaces('Kacchi Bhai', 'Savar');
        $this->assertTrue($places['ok']);
        $this->assertSame('Google Maps Places API', $places['provider']);
        $this->assertSame('Kacchi Bhai Savar', $places['places'][0]['name']);
        $this->assertSame(4.6, $places['places'][0]['rating']);

        $dir = $maps->getDirections('Savar, Dhaka', 'Gulshan 2, Dhaka');
        $this->assertTrue($dir['ok']);
        $this->assertSame('28.5 km', $dir['distance']);
        $this->assertSame('1 hour 35 mins', $dir['duration_in_traffic']);
    }

    public function test_free_openstreetmap_fallback_works_without_google_maps_key(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([[
                'name' => 'Bashundhara City',
                'display_name' => 'Bashundhara City, Panthapath, Dhaka, Bangladesh',
                'lat' => '23.7509',
                'lon' => '90.3905',
            ]], 200),
        ]);

        $maps = app(GoogleMapsService::class);
        $res = $maps->searchPlaces('Bashundhara City', 'Dhaka');

        $this->assertTrue($res['ok']);
        $this->assertStringContainsString('OpenStreetMap', $res['provider']);
        $this->assertSame('Bashundhara City', $res['places'][0]['name']);
    }
}
