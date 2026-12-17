<?php

namespace App\Services\Ics;

use App\Models\Calendar;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class IcsImporter
{
    public const MAX_EVENTS = 5000;

    public function __construct(private IcsReader $reader)
    {
    }

    /**
     * The calendar name stored in the .ics file, or null if it has none.
     */
    public function name(string $content): ?string
    {
        return $this->reader->read($content)['name'];
    }

    /**
     * Imports the events of an .ics file into the calendar. Events that were imported before
     * are updated instead of added again. Changed single occurrences of a series are saved as
     * separate events and taken out of the series.
     *
     * @return array{created: int, updated: int, total: int}
     */
    public function import(Calendar $calendar, User $user, string $content): array
    {
        $parsed = $this->reader->read($content);
        $items = array_slice($parsed['events'], 0, self::MAX_EVENTS);
        $result = ['created' => 0, 'updated' => 0, 'total' => count($items)];

        $masters = array_filter($items, fn ($item) => $item['recurrence_date'] === null);
        $overrides = array_filter($items, fn ($item) => $item['recurrence_date'] !== null);

        DB::transaction(function () use ($calendar, $user, $masters, $overrides, &$result) {
            $series = [];

            foreach ($masters as $item) {
                $event = $this->store($calendar, $user, $item['uid'], $item, $result);
                if ($item['uid'] && $event->isRecurring()) {
                    $series[$item['uid']] = $event;
                }
            }

            foreach ($overrides as $item) {
                $uid = $item['uid'] ? $item['uid'].'#'.$item['recurrence_date'] : null;
                $this->store($calendar, $user, $uid, $item, $result);

                if ($item['uid'] && isset($series[$item['uid']])) {
                    $series[$item['uid']]->excludeDate($item['recurrence_date']);
                }
            }
        });

        return $result;
    }

    /**
     * Creates the event or updates the existing one with the same UID, and counts it in the result.
     * Events this app exported itself are matched back to the original by their ID.
     *
     * @param  Calendar  $calendar
     * @param  User  $user
     * @param  string|null  $uid  The UID to remember the event by, with #date for a changed occurrence.
     * @param  array<string, mixed>  $item  An event from IcsReader::read().
     * @param  array{created: int, updated: int, total: int}  $result
     */
    private function store(Calendar $calendar, User $user, ?string $uid, array $item, array &$result): Event
    {
        $event = $uid ? $calendar->events()->where('ics_uid', $uid)->first() : null;
        if (! $event && $uid && preg_match('/^event-(\d+)@/', $uid, $match)) {
            $event = $calendar->events()->whereKey((int) $match[1])->whereNull('ics_uid')->first();
            $uid = $event ? null : $uid;
        }
        $exists = $event !== null;
        $event ??= new Event;

        $event->fill([
            'title' => $item['title'],
            'description' => $item['description'],
            'location_name' => $item['location_name'],
            'location_lat' => $item['location_lat'],
            'location_lng' => $item['location_lng'],
            'starts_at' => $item['starts_at'],
            'ends_at' => $item['ends_at'],
            'all_day' => $item['all_day'],
            'rrule' => $item['rrule'],
            'repeat_until' => $item['repeat_until'],
            'exdates' => $item['exdates'] ?: null,
        ]);
        $event->ics_uid = $uid;
        $event->calendar()->associate($calendar);
        $event->created_by ??= $user->id;
        $event->updated_by = $user->id;
        $event->save();

        $result[$exists ? 'updated' : 'created']++;

        return $event;
    }
}
