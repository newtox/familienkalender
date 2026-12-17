<?php

namespace App\Livewire\Calendar;

use App\Models\Event;
use App\Models\EventReminder;
use App\Services\EventService;
use App\Services\Push\ReminderPreferences;
use Carbon\CarbonImmutable;
use Livewire\Attributes\On;
use Livewire\Component;

class EventForm extends Component
{
    public bool $open = false;

    public ?int $eventId = null;

    public ?string $occurrenceDate = null;

    public bool $wasRecurring = false;

    public ?string $seriesStart = null;

    public bool $askScope = false;

    public bool $showDetails = false;

    public ?int $calendar_id = null;

    public string $title = '';

    public ?string $color = null;

    public string $description = '';

    public bool $all_day = false;

    public string $start_date = '';

    public string $start_time = '';

    public string $end_date = '';

    public string $end_time = '';

    public string $location_name = '';

    public ?string $location_address = null;

    public ?string $location_place_id = null;

    public ?float $location_lat = null;

    public ?float $location_lng = null;

    public string $repeat = 'none';

    public int $interval = 1;

    public string $repeat_until = '';

    public string $reminder = 'default';

    private int $durationMinutes = 60;

    #[On('open-event-form')]
    /**
     * Opens the form, either for an existing event clicked in the calendar or for a new one.
     * A new event starts at the selected time, or at the next full hour, in the first calendar the user can edit.
     *
     * @param  array<string, mixed>|null  $defaults  The selected time span and calendar for a new event.
     * @param  array<string, mixed>|null  $event  The clicked occurrence as the calendar view sees it.
     */
    public function openForm(?array $defaults = null, ?array $event = null): void
    {
        $this->resetErrorBag();
        $this->reset('eventId', 'occurrenceDate', 'wasRecurring', 'seriesStart', 'askScope', 'title', 'color', 'description', 'location_name', 'location_address', 'location_place_id', 'location_lat', 'location_lng', 'repeat', 'interval', 'repeat_until', 'reminder');

        $tz = config('app.timezone');

        if ($event) {
            $start = CarbonImmutable::parse($event['start'], $tz);
            $end = CarbonImmutable::parse($event['end'] ?: $event['start'], $tz);
            if ($event['allDay']) {
                $end = $end->subDay()->max($start);
            }

            $this->eventId = (int) $event['event_id'];
            $this->occurrenceDate = $event['occurrence_date'];
            $this->wasRecurring = ($event['repeat'] ?? 'none') !== 'none';
            $this->seriesStart = $event['series_start'] ?? null;
            $this->calendar_id = (int) $event['calendar_id'];
            $this->title = $event['title'];
            $this->color = $event['event_color'] ?? null;
            $this->description = (string) ($event['description'] ?? '');
            $this->all_day = (bool) $event['allDay'];
            $this->location_name = (string) ($event['location_name'] ?? '');
            $this->location_address = $event['location_address'] ?? null;
            $this->location_place_id = $event['location_place_id'] ?? null;
            $this->location_lat = $event['location_lat'] ?? null;
            $this->location_lng = $event['location_lng'] ?? null;
            $this->repeat = $event['repeat'] ?? 'none';
            $this->interval = (int) ($event['interval'] ?? 1);
            $this->repeat_until = (string) ($event['repeat_until'] ?? '');
            $this->reminder = app(ReminderPreferences::class)->forEvent(auth()->user(), Event::findOrFail($this->eventId))['value'];
        } else {
            $start = CarbonImmutable::parse($defaults['start'] ?? now()->addHour()->startOfHour(), $tz);
            $this->all_day = (bool) ($defaults['allDay'] ?? false);
            $end = isset($defaults['end']) ? CarbonImmutable::parse($defaults['end'], $tz) : $start->addHour();
            if ($this->all_day) {
                $end = isset($defaults['end']) ? $end->subDay()->max($start) : $start;
            }

            $calendars = $this->calendars();
            $preferred = (int) ($defaults['calendar_id'] ?? 0);
            $this->calendar_id = $calendars->firstWhere('id', $preferred)?->id ?? $calendars->first()?->id;
        }

        $this->start_date = $start->toDateString();
        $this->start_time = $this->all_day ? '09:00' : $start->format('H:i');
        $this->end_date = $end->toDateString();
        $this->end_time = $this->all_day ? '10:00' : $end->format('H:i');
        $this->showDetails = filled($this->description) || filled($this->location_name) || $this->repeat !== 'none';
        $this->open = true;
    }

    /**
     * Remembers the event's length before the start date changes.
     */
    public function updatingStartDate(): void
    {
        $this->rememberDuration();
    }

    /**
     * Remembers the event's length before the start time changes.
     */
    public function updatingStartTime(): void
    {
        $this->rememberDuration();
    }

    /**
     * Moves the end along with the new start date, so the length stays the same.
     */
    public function updatedStartDate(): void
    {
        $this->shiftEnd();
    }

    /**
     * Moves the end along with the new start time, so the length stays the same.
     */
    public function updatedStartTime(): void
    {
        $this->shiftEnd();
    }

    /**
     * Saves the event and the user's reminder for it.
     * When a series is edited, it first asks whether to change only this occurrence or all of them.
     *
     * @param  EventService  $events
     * @param  string|null  $scope  single or all, null until the user has answered.
     */
    public function save(EventService $events, ?string $scope = null)
    {
        if ($this->eventId && $this->wasRecurring && $scope === null) {
            $this->askScope = true;

            return;
        }

        $user = auth()->user();
        $input = $this->input($scope ?? 'all');

        if ($this->eventId) {
            $saved = $events->update($user, Event::findOrFail($this->eventId), $input, $scope ?? 'all', $this->occurrenceDate);
            $message = __('events.messages.saved');
        } else {
            $saved = $events->create($user, $input);
            $message = __('events.messages.created');
        }

        app(ReminderPreferences::class)->set($user, $saved, $this->reminder);

        $this->open = false;
        $this->askScope = false;
        $this->dispatch('events-changed');
        $this->dispatch('toast', message: $message);
    }

    public function render()
    {
        $calendars = $this->calendars();
        $default = $calendars->firstWhere('id', $this->calendar_id)?->remind_minutes;

        return view('livewire.calendar.event-form', [
            'calendars' => $calendars,
            'colors' => \App\Models\Calendar::COLORS,
            'reminderOptions' => EventReminder::OPTIONS,
            'defaultReminder' => $default === null ? __('notifications.reminders.none') : __('notifications.reminders.options.'.$default),
        ]);
    }

    /**
     * The calendars the user can add events to, with the color a new event would get there.
     */
    private function calendars()
    {
        $user = auth()->user();

        return $user->acceptedCalendars()
            ->wherePivotIn('role', ['owner', 'editor'])
            ->withCount(['members as accepted_members_count' => fn ($q) => $q->where('calendar_user.status', 'accepted')])
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => (object) [
                'id' => $c->id,
                'name' => $c->name,
                'color' => $c->pivot->color ?? $c->color,
                'auto_color' => ($c->member_colors && $c->accepted_members_count > 1 && $user->color) ? $user->color : ($c->pivot->color ?? $c->color),
                'remind_minutes' => $c->pivot->remind_minutes,
            ]);
    }

    /**
     * Stores the current length of the event, falling back to an hour if the times can't be read.
     */
    private function rememberDuration(): void
    {
        try {
            $start = CarbonImmutable::parse("{$this->start_date} {$this->start_time}");
            $end = CarbonImmutable::parse("{$this->end_date} {$this->end_time}");
            $this->durationMinutes = max(0, (int) $start->diffInMinutes($end));
        } catch (\Throwable) {
            $this->durationMinutes = 60;
        }
    }

    /**
     * Sets the end to the new start plus the remembered length.
     */
    private function shiftEnd(): void
    {
        try {
            $start = CarbonImmutable::parse("{$this->start_date} {$this->start_time}");
        } catch (\Throwable) {
            return;
        }

        $end = $start->addMinutes($this->durationMinutes);
        $this->end_date = $end->toDateString();
        if (! $this->all_day) {
            $this->end_time = $end->format('H:i');
        }
    }

    /**
     * Builds the input for EventService from the form fields.
     * When the whole series is saved from one occurrence, the dates are moved by the same number of days
     * relative to the series' first date, so the series doesn't start at the clicked occurrence.
     *
     * @return array<string, mixed>
     */
    private function input(string $scope): array
    {
        $startDate = $this->start_date;
        $endDate = $this->end_date;

        if ($scope === 'all' && $this->wasRecurring && $this->seriesStart && $this->occurrenceDate) {
            $shift = (int) CarbonImmutable::parse($this->occurrenceDate)->diffInDays(CarbonImmutable::parse($this->start_date), false);
            $span = (int) CarbonImmutable::parse($this->start_date)->diffInDays(CarbonImmutable::parse($this->end_date), false);
            $seriesStart = CarbonImmutable::parse(substr($this->seriesStart, 0, 10))->addDays($shift);
            $startDate = $seriesStart->toDateString();
            $endDate = $seriesStart->addDays($span)->toDateString();
        }

        return [
            'calendar_id' => $this->calendar_id,
            'title' => $this->title,
            'color' => $this->color ?: null,
            'description' => $this->description ?: null,
            'all_day' => $this->all_day,
            'start_date' => $startDate,
            'start_time' => $this->all_day ? null : $this->start_time,
            'end_date' => $endDate,
            'end_time' => $this->all_day ? null : $this->end_time,
            'location_name' => $this->location_name ?: null,
            'location_address' => $this->location_address,
            'location_place_id' => $this->location_place_id,
            'location_lat' => $this->location_lat,
            'location_lng' => $this->location_lng,
            'repeat' => $this->repeat,
            'interval' => $this->repeat === 'none' ? 1 : max(1, $this->interval),
            'repeat_until' => $this->repeat === 'none' ? null : ($this->repeat_until ?: null),
        ];
    }
}
