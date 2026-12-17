<?php

namespace App\Services\Push;

use App\Models\Calendar;
use App\Models\Event;
use App\Models\EventReminder;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ReminderService
{
    public const CATCH_UP_MINUTES = 15;

    public function __construct(private PushService $push, private Notifier $notifier)
    {
    }

    /**
     * Finds the reminders that are due now. Reminders from the last few minutes are included too,
     * so none get lost if the scheduler was late. All-day events count from 9 o'clock.
     *
     * @return list<array{user: User, event: Event, start: CarbonImmutable, minutes: int}>
     */
    public function due(CarbonImmutable $now): array
    {
        $now = $now->setTimezone(config('app.timezone'))->startOfMinute();
        $maxLead = max(EventReminder::OPTIONS) + 1440;
        $from = $now->subMinutes(self::CATCH_UP_MINUTES);
        $to = $now->addMinutes($maxLead);

        $users = User::approved()->whereHas('pushSubscriptions')->with('pushSubscriptions')->get()->keyBy('id');
        if ($users->isEmpty()) {
            return [];
        }

        $memberships = DB::table('calendar_user')
            ->whereIn('user_id', $users->keys())
            ->where('status', 'accepted')
            ->get(['calendar_id', 'user_id', 'remind_minutes'])
            ->groupBy('calendar_id');

        $overrides = EventReminder::whereIn('user_id', $users->keys())->get()->keyBy(fn ($r) => $r->event_id.'-'.$r->user_id);

        $events = Event::query()
            ->whereIn('calendar_id', $memberships->keys())
            ->overlapping($from, $to)
            ->with('calendar')
            ->get();

        $due = [];
        foreach ($events as $event) {
            foreach ($event->occurrenceStartsBetween($now->subDay(), $to) as $start) {
                $base = $event->all_day ? $start->setTime(9, 0) : $start;

                foreach ($memberships[$event->calendar_id] as $membership) {
                    $override = $overrides->get($event->id.'-'.$membership->user_id);
                    $minutes = $override ? $override->minutes : $membership->remind_minutes;
                    if ($minutes === null) {
                        continue;
                    }

                    $remindAt = $base->subMinutes((int) $minutes);
                    if ($remindAt->gt($now) || $remindAt->lte($from)) {
                        continue;
                    }

                    $due[] = ['user' => $users[$membership->user_id], 'event' => $event, 'start' => $start, 'minutes' => (int) $minutes];
                }
            }
        }

        return $due;
    }

    /**
     * Sends the due reminders and returns how many devices got one.
     * Each reminder is only sent once, sent_reminders keeps track of that for 30 days.
     */
    public function send(CarbonImmutable $now): int
    {
        $items = [];

        foreach ($this->due($now) as $reminder) {
            try {
                DB::table('sent_reminders')->insert([
                    'event_id' => $reminder['event']->id,
                    'user_id' => $reminder['user']->id,
                    'occurrence_start' => $reminder['start']->format('Y-m-d H:i:s'),
                    'created_at' => now(),
                ]);
            } catch (QueryException) {
                continue;
            }

            $items[] = [$reminder['user'], $this->message($reminder)];
        }

        DB::table('sent_reminders')->where('created_at', '<', now()->subDays(30))->delete();

        return $items ? $this->push->sendMany($items) : 0;
    }

    /**
     * Builds the notification text: how long until the event, the date and the place.
     *
     * @param  array{user: User, event: Event, start: CarbonImmutable, minutes: int}  $reminder
     * @return array{title: string, body: string, url: string, tag: string}
     */
    private function message(array $reminder): array
    {
        $user = $reminder['user'];
        $event = $reminder['event'];
        $locale = $user->locale;
        $minutes = $reminder['minutes'];

        $lead = $minutes === 0 || $event->all_day
            ? null
            : __('push.reminder_in', ['time' => CarbonInterval::minutes($minutes)->cascade()->locale($locale)->forHumans(['parts' => 2])], $locale);

        $when = $this->notifier->when($event, $locale, $reminder['start']->toDateString());
        $place = $event->location_name ? ' · '.$event->location_name : '';

        return [
            'title' => $event->title,
            'body' => trim(($lead ? $lead.' · ' : '').$when.$place),
            'url' => route('home'),
            'tag' => 'reminder-'.$event->id.'-'.$reminder['start']->format('YmdHi'),
        ];
    }
}
