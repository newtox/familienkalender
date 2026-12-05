<?php

namespace App\Services\Push;

use App\Models\Event;
use App\Models\EventReminder;
use App\Models\User;

class ReminderPreferences
{
    public function forEvent(User $user, Event $event): array
    {
        $calendar = $user->acceptedCalendars()->findOrFail($event->calendar_id);
        $override = EventReminder::where('event_id', $event->id)->where('user_id', $user->id)->first();
        $default = $calendar->pivot->remind_minutes;

        return [
            'value' => $override ? ($override->minutes === null ? 'none' : (string) $override->minutes) : 'default',
            'default' => $default === null ? __('notifications.reminders.none') : __('notifications.reminders.options.'.$default),
        ];
    }

    public function set(User $user, Event $event, string $value): void
    {
        $user->acceptedCalendars()->findOrFail($event->calendar_id);

        if ($value === 'default') {
            EventReminder::where('event_id', $event->id)->where('user_id', $user->id)->delete();

            return;
        }

        $minutes = $value === 'none' ? null : (int) $value;
        abort_unless($minutes === null || in_array($minutes, EventReminder::OPTIONS, true), 422);

        EventReminder::updateOrCreate(
            ['event_id' => $event->id, 'user_id' => $user->id],
            ['minutes' => $minutes],
        );
    }
}
