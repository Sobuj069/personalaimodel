<?php

namespace App\Services;

use App\Models\AssistantSetting;
use Illuminate\Support\Facades\Http;

class GoogleMapsService
{
    public function getApiKey(): ?string
    {
        $val = AssistantSetting::getValue('google_maps_api_key', config('services.google_maps.api_key'));

        return is_string($val) && trim($val) !== '' ? trim($val) : null;
    }

    public function isConfigured(): bool
    {
        return ! empty($this->getApiKey());
    }

    /**
     * Search places, restaurants, hospitals, ATMs, landmarks, or addresses.
     * Uses official Google Maps Places API when key is configured, with automatic free OpenStreetMap fallback.
     */
    public function searchPlaces(string $query, ?string $location = null, int $limit = 5): array
    {
        $query = trim($query);
        if ($query === '') {
            return ['ok' => false, 'error' => 'Search query cannot be empty.'];
        }

        $fullQuery = $location && ! str_contains(strtolower($query), strtolower($location))
            ? "{$query} in {$location}"
            : $query;

        $apiKey = $this->getApiKey();
        if ($apiKey) {
            $googleRes = $this->searchGooglePlaces($apiKey, $fullQuery, $limit);
            if ($googleRes['ok']) {
                return $googleRes;
            }
        }

        return $this->searchNominatimFallback($fullQuery, $limit);
    }

    /**
     * Calculate route distance, live traffic travel time, and Google Maps navigation link.
     * Uses official Google Maps Directions API when key is configured, with free OSRM fallback.
     */
    public function getDirections(string $origin, string $destination, string $mode = 'driving'): array
    {
        $origin = trim($origin);
        $destination = trim($destination);
        if ($origin === '' || $destination === '') {
            return ['ok' => false, 'error' => 'Both origin and destination are required.'];
        }

        $mode = in_array(strtolower($mode), ['driving', 'walking', 'bicycling', 'transit'], true)
            ? strtolower($mode)
            : 'driving';

        $navUrl = 'https://www.google.com/maps/dir/?api=1&origin='.rawurlencode($origin)
            .'&destination='.rawurlencode($destination)
            .'&travelmode='.rawurlencode($mode);

        $apiKey = $this->getApiKey();
        if ($apiKey) {
            $googleRes = $this->callGoogleDirections($apiKey, $origin, $destination, $mode, $navUrl);
            if ($googleRes['ok']) {
                return $googleRes;
            }
        }

        return $this->callOsrmFallback($origin, $destination, $mode, $navUrl);
    }

    private function searchGooglePlaces(string $apiKey, string $textQuery, int $limit): array
    {
        try {
            // Try Places API (New) first
            $resp = Http::withHeaders([
                'X-Goog-Api-Key' => $apiKey,
                'X-Goog-FieldMask' => 'places.displayName,places.formattedAddress,places.rating,places.userRatingCount,places.googleMapsUri,places.currentOpeningHours.openNow,places.nationalPhoneNumber',
                'Content-Type' => 'application/json',
            ])
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->connectTimeout(5)
                ->timeout(10)
                ->post('https://places.googleapis.com/v1/places:searchText', [
                    'textQuery' => $textQuery,
                    'maxResultCount' => min(max($limit, 1), 10),
                ]);

            if ($resp->successful() && is_array($resp->json('places'))) {
                $places = [];
                foreach (array_slice($resp->json('places'), 0, $limit) as $p) {
                    $name = (string) ($p['displayName']['text'] ?? '');
                    $addr = (string) ($p['formattedAddress'] ?? '');
                    $places[] = [
                        'name' => $name,
                        'address' => $addr,
                        'rating' => $p['rating'] ?? null,
                        'reviews' => $p['userRatingCount'] ?? null,
                        'open_now' => $p['currentOpeningHours']['openNow'] ?? null,
                        'phone' => $p['nationalPhoneNumber'] ?? null,
                        'maps_url' => $p['googleMapsUri'] ?? ('https://www.google.com/maps/search/?api=1&query='.rawurlencode(trim("{$name} {$addr}"))),
                    ];
                }

                return [
                    'ok' => true,
                    'provider' => 'Google Maps Places API',
                    'query' => $textQuery,
                    'count' => count($places),
                    'places' => $places,
                ];
            }

            // Classic Places Text Search fallback
            $classic = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->connectTimeout(5)
                ->timeout(10)
                ->get('https://maps.googleapis.com/maps/api/place/textsearch/json', [
                    'query' => $textQuery,
                    'key' => $apiKey,
                ]);

            if ($classic->successful() && ($classic->json('status') === 'OK')) {
                $places = [];
                foreach (array_slice($classic->json('results') ?? [], 0, $limit) as $p) {
                    $name = (string) ($p['name'] ?? '');
                    $addr = (string) ($p['formatted_address'] ?? '');
                    $places[] = [
                        'name' => $name,
                        'address' => $addr,
                        'rating' => $p['rating'] ?? null,
                        'reviews' => $p['user_ratings_total'] ?? null,
                        'open_now' => $p['opening_hours']['open_now'] ?? null,
                        'maps_url' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(trim("{$name} {$addr}")),
                    ];
                }

                return [
                    'ok' => true,
                    'provider' => 'Google Maps Places API',
                    'query' => $textQuery,
                    'count' => count($places),
                    'places' => $places,
                ];
            }
        } catch (\Throwable) {
            // Fall through to free OpenStreetMap fallback
        }

        return ['ok' => false];
    }

    private function callGoogleDirections(string $apiKey, string $origin, string $destination, string $mode, string $navUrl): array
    {
        try {
            $params = [
                'origin' => $origin,
                'destination' => $destination,
                'mode' => $mode,
                'key' => $apiKey,
            ];
            if ($mode === 'driving') {
                $params['departure_time'] = 'now';
            }

            $resp = Http::withOptions(['force_ip_resolve' => 'v4'])
                ->connectTimeout(5)
                ->timeout(10)
                ->get('https://maps.googleapis.com/maps/api/directions/json', $params);

            if ($resp->successful() && ($resp->json('status') === 'OK')) {
                $route = $resp->json('routes.0');
                $leg = $route['legs'][0] ?? null;
                if ($leg) {
                    return [
                        'ok' => true,
                        'provider' => 'Google Maps Directions API (Live Traffic)',
                        'origin' => $leg['start_address'] ?? $origin,
                        'destination' => $leg['end_address'] ?? $destination,
                        'mode' => $mode,
                        'distance' => $leg['distance']['text'] ?? null,
                        'duration' => $leg['duration']['text'] ?? null,
                        'duration_in_traffic' => $leg['duration_in_traffic']['text'] ?? null,
                        'route_summary' => $route['summary'] ?? null,
                        'maps_url' => $navUrl,
                    ];
                }
            }
        } catch (\Throwable) {
            // Fall through to free OSRM fallback
        }

        return ['ok' => false];
    }

    private function searchNominatimFallback(string $query, int $limit): array
    {
        try {
            $resp = Http::withHeaders(['User-Agent' => 'QubitPersonalAI/1.0 (https://qubitai.smcloudit.top)'])
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->connectTimeout(5)
                ->timeout(8)
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'limit' => $limit,
                    'addressdetails' => 1,
                ]);

            if ($resp->successful() && is_array($resp->json())) {
                $places = [];
                foreach (array_slice($resp->json(), 0, $limit) as $p) {
                    $name = (string) ($p['name'] ?: strtok((string) ($p['display_name'] ?? ''), ','));
                    $addr = (string) ($p['display_name'] ?? '');
                    $lat = $p['lat'] ?? null;
                    $lon = $p['lon'] ?? null;
                    $places[] = [
                        'name' => $name,
                        'address' => $addr,
                        'lat' => $lat,
                        'lng' => $lon,
                        'maps_url' => ($lat && $lon)
                            ? "https://www.google.com/maps/search/?api=1&query={$lat},{$lon}"
                            : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($addr ?: $query),
                    ];
                }

                return [
                    'ok' => true,
                    'provider' => 'OpenStreetMap (Free Map Fallback — add Google Maps API Key for live ratings & traffic)',
                    'query' => $query,
                    'count' => count($places),
                    'places' => $places,
                ];
            }
        } catch (\Throwable) {
            // Ignore and return direct Google Maps link
        }

        return [
            'ok' => true,
            'provider' => 'Google Maps Direct Link',
            'query' => $query,
            'count' => 1,
            'places' => [[
                'name' => $query,
                'address' => 'Open in Google Maps',
                'maps_url' => 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($query),
            ]],
        ];
    }

    private function callOsrmFallback(string $origin, string $destination, string $mode, string $navUrl): array
    {
        try {
            $geo = function (string $place): ?array {
                $r = Http::withHeaders(['User-Agent' => 'QubitPersonalAI/1.0 (https://qubitai.smcloudit.top)'])
                    ->withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(4)
                    ->timeout(6)
                    ->get('https://nominatim.openstreetmap.org/search', [
                        'q' => $place,
                        'format' => 'jsonv2',
                        'limit' => 1,
                    ]);
                $first = $r->successful() ? ($r->json()[0] ?? null) : null;

                return $first ? ['lat' => $first['lat'], 'lon' => $first['lon'], 'name' => $first['display_name'] ?? $place] : null;
            };

            $a = $geo($origin);
            $b = $geo($destination);
            if ($a && $b) {
                $profile = $mode === 'walking' ? 'foot' : 'driving';
                $r = Http::withOptions(['force_ip_resolve' => 'v4'])
                    ->connectTimeout(5)
                    ->timeout(8)
                    ->get("https://router.project-osrm.org/route/v1/{$profile}/{$a['lon']},{$a['lat']};{$b['lon']},{$b['lat']}", [
                        'overview' => 'false',
                    ]);
                if ($r->successful() && ! empty($r->json('routes.0'))) {
                    $route = $r->json('routes.0');
                    $km = round(((float) $route['distance']) / 1000, 1);
                    $mins = (int) round(((float) $route['duration']) / 60);
                    $hrs = intdiv($mins, 60);
                    $rem = $mins % 60;
                    $durText = $hrs > 0 ? "{$hrs} hr {$rem} min" : "{$mins} min";

                    return [
                        'ok' => true,
                        'provider' => 'OSRM Free Routing (add Google Maps API Key for live Dhaka traffic)',
                        'origin' => $a['name'],
                        'destination' => $b['name'],
                        'mode' => $mode,
                        'distance' => "{$km} km",
                        'duration' => $durText,
                        'maps_url' => $navUrl,
                    ];
                }
            }
        } catch (\Throwable) {
            // Fall through
        }

        return [
            'ok' => true,
            'provider' => 'Google Maps Direct Navigation',
            'origin' => $origin,
            'destination' => $destination,
            'mode' => $mode,
            'maps_url' => $navUrl,
        ];
    }
}
