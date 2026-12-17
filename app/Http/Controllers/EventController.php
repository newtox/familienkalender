<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\EventService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function __construct(private EventService $events)
    {
    }

    /**
     * Returns the events between start and end for the calendar view, with series expanded
     * to single occurrences. At most about 400 days are allowed at once.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
        ]);

        $tz = config('app.timezone');
        $from = CarbonImmutable::parse($request->query('start'))->setTimezone($tz);
        $to = CarbonImmutable::parse($request->query('end'))->setTimezone($tz);
        abort_if($from->diffInDays($to) > 400, 422);

        return response()->json($this->events->feed($request->user(), $from, $to));
    }

    /**
     * Moves a single event after it was dragged in the calendar view. Series can't be dragged.
     */
    public function move(Request $request, Event $event): JsonResponse
    {
        $data = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after_or_equal:starts_at'],
            'all_day' => ['required', 'boolean'],
        ]);

        $this->events->move($request->user(), $event, $data['starts_at'], $data['ends_at'], $data['all_day']);

        return response()->json(['ok' => true]);
    }
}
