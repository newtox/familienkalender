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

    public function name(string $content): ?string
    {
        return $this->reader->read($content)['name'];
    }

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
