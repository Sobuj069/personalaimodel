<?php

namespace App\Http\Controllers;

use App\Services\GoogleIntegrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CalendarController extends Controller
{
    public function index(Request $request, GoogleIntegrationService $google): JsonResponse
    {
        $days = (int) $request->query('days', 14);
        $query = $request->query('q');

        $res = $google->listCalendarEvents($days, 25, is_string($query) ? $query : null);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function store(Request $request, GoogleIntegrationService $google): JsonResponse
    {
        $data = $request->validate([
            'summary' => ['required', 'string', 'max:200'],
            'start_time' => ['required', 'string', 'max:60'],
            'end_time' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:300'],
        ]);

        $res = $google->createCalendarEvent(
            $data['summary'],
            $data['start_time'],
            $data['end_time'] ?? null,
            $data['description'] ?? null,
            $data['location'] ?? null
        );

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function destroy(string $eventId, GoogleIntegrationService $google): JsonResponse
    {
        $res = $google->deleteCalendarEvent($eventId);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }
}
