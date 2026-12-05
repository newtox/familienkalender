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
