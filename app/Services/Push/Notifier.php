<?php

namespace App\Services\Push;

use App\Models\Calendar;
use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;

class Notifier
{
    public function __construct(private PushService $push)
    {
    }

    /**
     * Tells the calendar's other members that an event was created, changed or deleted.
     * Only members who turned on that kind of notification and have a device for push get it,
     * each in their own language.
     *
     * @param  Event  $event
     * @param  User  $actor  The user who made the change, who isn't notified.
     * @param  string  $action  created, updated or deleted.
     * @param  string|null  $occurrenceDate  The date as Y-m-d if only one occurrence of a series was deleted.
     */
    public function eventChanged(Event $event, User $actor, string $action, ?string $occurrenceDate = null): void
    {
        $calendar = $event->calendar;
        $column = "notify_{$action}";

        $recipients = $calendar->members()
            ->wherePivot('status', 'accepted')
            ->wherePivot($column, true)
            ->where('users.id', '!=', $actor->id)
            ->whereHas('pushSubscriptions')
            ->with('pushSubscriptions')
            ->get();

        $items = $recipients->map(function (User $user) use ($event, $actor, $action, $occurrenceDate, $calendar) {
            $locale = $user->locale;
            $key = $action === 'deleted' && $occurrenceDate ? 'push.event_deleted_once' : "push.event_{$action}";
            $date = $occurrenceDate ? CarbonImmutable::parse($occurrenceDate)->locale($locale)->isoFormat(__('push.date_format', [], $locale)) : null;

            return [$user, [
                'title' => __($key, ['name' => $actor->name, 'title' => $event->title, 'date' => $date], $locale),
                'body' => $calendar->name.' · '.$this->when($event, $locale, $occurrenceDate),
                'url' => route('home'),
                'tag' => "event-{$event->id}",
            ]];
        });

        $this->push->sendMany($items);
    }

    /**
     * Tells the user about an invitation to the calendar, unless they turned that off.
     */
    public function invited(Calendar $calendar, User $invitee, User $actor): void
    {
        if (! $invitee->notify_invitations) {
            return;
        }

        $locale = $invitee->locale;

        $this->push->send($invitee, [
            'title' => __('push.invitation', ['name' => $actor->name, 'calendar' => $calendar->name], $locale),
            'body' => __('push.invitation_body', [], $locale),
            'url' => route('home'),
            'tag' => "invitation-{$calendar->id}",
        ]);
    }

    /**
     * The event's date and time as text in the given language, for the notification body.
     *
     * @param  Event  $event
     * @param  string  $locale
     * @param  string|null  $occurrenceDate  For a series, the date of the occurrence as Y-m-d.
     */
    public function when(Event $event, string $locale, ?string $occurrenceDate = null): string
    {
        $start = $event->starts_at;
        if ($occurrenceDate) {
            $start = CarbonImmutable::parse($occurrenceDate.' '.$start->format('H:i:s'), config('app.timezone'));
        }

        if ($event->all_day) {
            return $start->locale($locale)->isoFormat(__('push.date_format', [], $locale)).' · '.__('push.all_day', [], $locale);
        }

        return $start->locale($locale)->isoFormat(__('push.datetime_format', [], $locale));
    }
}
