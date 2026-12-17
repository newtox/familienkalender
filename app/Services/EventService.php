<?php

namespace App\Services;

use App\Models\Calendar;
use App\Models\CalendarMember;
use App\Models\Event;
use App\Models\User;
use App\Services\Push\Notifier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

use function Illuminate\Support\defer;

class EventService
{
    public function __construct(private Notifier $notifier)
    {
    }

    public function rules(): array
    {
        return [
            'calendar_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'description' => ['nullable', 'string', 'max:5000'],
            'all_day' => ['required', 'boolean'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['nullable', 'required_if:all_day,false', 'date_format:H:i'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'end_time' => ['nullable', 'required_if:all_day,false', 'date_format:H:i'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'location_address' => ['nullable', 'string', 'max:255'],
            'location_place_id' => ['nullable', 'string', 'max:255'],
            'location_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'location_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'repeat' => ['required', Rule::in(['none', ...Event::FREQUENCIES])],
            'interval' => ['nullable', 'integer', 'min:1', 'max:99'],
            'repeat_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }

    /**
     * Validates the event form and also checks that a timed event doesn't end before it starts.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validate(array $input): array
    {
        $data = Validator::make($input, $this->rules())->validate();

        if (! $data['all_day']) {
            $start = CarbonImmutable::parse("{$data['start_date']} {$data['start_time']}");
            $end = CarbonImmutable::parse("{$data['end_date']} {$data['end_time']}");
            if ($end->lt($start)) {
                throw ValidationException::withMessages(['end_time' => __('events.end_after_start')]);
            }
        }

        return $data;
    }

    /**
     * Creates an event in the chosen calendar and notifies the other members.
     *
     * @param  User  $user
     * @param  array<string, mixed>  $input  The fields of the event form.
     */
    public function create(User $user, array $input): Event
    {
        $data = $this->validate($input);
        $calendar = Calendar::findOrFail($data['calendar_id']);
        Gate::forUser($user)->authorize('editEvents', $calendar);

        $event = new Event($this->attributes($data));
        $event->calendar()->associate($calendar);
        $event->created_by = $user->id;
        $event->updated_by = $user->id;
        $event->save();

        $this->notify($event, $user, 'created');

        return $event;
    }

    /**
     * Saves an event and notifies the other members. It can also move it to another calendar.
     * For a series, scope single only changes the one occurrence: it's taken out of the series
     * and saved as a separate event, which is returned instead.
     *
     * @param  User  $user
     * @param  Event  $event
     * @param  array<string, mixed>  $input  The fields of the event form.
     * @param  string  $scope  all or single.
     * @param  string|null  $occurrenceDate  The date of the occurrence as Y-m-d, needed for single.
     */
    public function update(User $user, Event $event, array $input, string $scope = 'all', ?string $occurrenceDate = null): Event
    {
        Gate::forUser($user)->authorize('editEvents', $event->calendar);
        $data = $this->validate($input);
        $target = Calendar::findOrFail($data['calendar_id']);
        Gate::forUser($user)->authorize('editEvents', $target);

        if ($event->isRecurring() && $scope === 'single') {
            $date = $this->occurrenceDate($occurrenceDate);

            return DB::transaction(function () use ($event, $data, $target, $user, $date) {
                $event->excludeDate($date);

                $copy = new Event($this->attributes([...$data, 'repeat' => 'none']));
                $copy->calendar()->associate($target);
                $copy->created_by = $event->created_by;
                $copy->updated_by = $user->id;
                $copy->save();

                $this->notify($copy, $user, 'updated');

                return $copy;
            });
        }

        $attributes = $this->attributes($data);
        if ($event->isRecurring() && $attributes['rrule'] !== null) {
            $attributes['exdates'] = $event->exdates;
        }

        $event->fill($attributes);
        $event->calendar()->associate($target);
        $event->updated_by = $user->id;
        $event->save();

        $this->notify($event, $user, 'updated');

        return $event;
    }

    /**
     * Moves a single event to a new time, e.g. after dragging it in the calendar.
     * All-day events last at least one day. Series can't be moved this way.
     */
    public function move(User $user, Event $event, string $startsAt, string $endsAt, bool $allDay): Event
    {
        Gate::forUser($user)->authorize('editEvents', $event->calendar);
        abort_if($event->isRecurring(), 422);

        $tz = config('app.timezone');
        $start = CarbonImmutable::parse($startsAt)->shiftTimezone($tz);
        $end = CarbonImmutable::parse($endsAt)->shiftTimezone($tz);

        if ($allDay) {
            $start = $start->startOfDay();
            $end = $end->startOfDay()->max($start->addDay());
        }

        $event->forceFill([
            'starts_at' => $start,
            'ends_at' => $end,
            'all_day' => $allDay,
            'updated_by' => $user->id,
        ])->save();

        $this->notify($event, $user, 'updated');

        return $event;
    }

    /**
     * Deletes an event and notifies the other members.
     * For a series, scope single only removes one occurrence, and following ends the series before that date.
     *
     * @param  User  $user
     * @param  Event  $event
     * @param  string  $scope  all, single or following.
     * @param  string|null  $occurrenceDate  The date of the occurrence as Y-m-d, needed for single and following.
     */
    public function delete(User $user, Event $event, string $scope = 'all', ?string $occurrenceDate = null): void
    {
        Gate::forUser($user)->authorize('editEvents', $event->calendar);

        // notify() runs deferred after the response, when the event is already deleted or shortened,
        // so it gets a copy of the event as it was before.
        $snapshot = $event->replicate();
        $snapshot->id = $event->id;
        $snapshot->setRelation('calendar', $event->calendar);
        $this->notify($snapshot, $user, 'deleted', $event->isRecurring() && $scope !== 'all' ? $occurrenceDate : null);

        if ($event->isRecurring() && $scope === 'single') {
            $event->excludeDate($this->occurrenceDate($occurrenceDate));
        } elseif ($event->isRecurring() && $scope === 'following') {
            $date = CarbonImmutable::parse($this->occurrenceDate($occurrenceDate));
            if ($date->lte($event->starts_at->startOfDay())) {
                $event->delete();
            } else {
                $event->forceFill(['repeat_until' => $date->subDay()->startOfDay()])->save();
            }
        } else {
            $event->delete();
        }
    }

    /**
     * All occurrences between from and to in the user's visible calendars, ready for the calendar view.
     *
     * @return list<array<string, mixed>>
     */
    public function feed(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $calendars = $this->withMemberCount($user->acceptedCalendars()->wherePivot('visible', true))->get()->keyBy('id');

        $events = Event::query()
            ->whereIn('calendar_id', $calendars->keys())
            ->overlapping($from, $to)
            ->with('creator:id,name,color')
            ->get();

        $items = [];
        foreach ($events as $event) {
            foreach ($event->occurrenceStartsBetween($from, $to) as $start) {
                $items[] = $this->present($event, $calendars[$event->calendar_id], $start);
            }
        }

        return $items;
    }

    /**
     * Searches the user's calendars for events whose title, description or place contains the term.
     * Returns at most 30 events, the newest first, and nothing for terms shorter than 2 characters.
     *
     * @return list<array<string, mixed>>
     */
    public function search(User $user, string $term): array
    {
        $term = trim($term);
        if (mb_strlen($term) < 2) {
            return [];
        }

        $calendars = $this->withMemberCount($user->acceptedCalendars())->get()->keyBy('id');
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return Event::query()
            ->whereIn('calendar_id', $calendars->keys())
            ->where(fn ($q) => $q->where('title', 'like', $like)
                ->orWhere('description', 'like', $like)
                ->orWhere('location_name', 'like', $like))
            ->with('creator:id,name,color')
            ->orderByDesc('starts_at')
            ->limit(30)
            ->get()
            ->map(fn (Event $event) => $this->present($event, $calendars[$event->calendar_id], $event->starts_at))
            ->all();
    }

    /**
     * Adds the number of members who accepted, which memberColor() needs.
     */
    private function withMemberCount($query)
    {
        return $query->withCount(['members as accepted_members_count' => fn ($q) => $q->where('calendar_user.status', 'accepted')]);
    }

    /**
     * The color of the event's creator, if the calendar colors events by member and has more than one member.
     * Null otherwise.
     */
    private function memberColor(Event $event, Calendar $calendar): ?string
    {
        if (! $calendar->member_colors || ($calendar->accepted_members_count ?? 0) < 2) {
            return null;
        }

        return $event->creator?->color;
    }

    /**
     * Turns one occurrence into the format the calendar view expects.
     * The color comes from the event, the creator, the user's own color for the calendar or the calendar, in that order.
     *
     * @param  Event  $event
     * @param  Calendar  $calendar  Loaded through the user's calendars, so the pivot holds their role and color.
     * @param  CarbonImmutable  $start  The start of this occurrence.
     * @return array<string, mixed>
     */
    public function present(Event $event, Calendar $calendar, CarbonImmutable $start): array
    {
        $end = $start->addSeconds($event->durationInSeconds());
        $canEdit = in_array($calendar->pivot->role, [CalendarMember::OWNER, CalendarMember::EDITOR], true);
        $color = $event->color ?? $this->memberColor($event, $calendar) ?? $calendar->pivot->color ?? $calendar->color;
        $format = $event->all_day ? 'Y-m-d' : 'Y-m-d\TH:i:s';
        $interval = 1;
        $freq = null;
        if ($event->isRecurring()) {
            preg_match('/FREQ=(\w+)/', $event->rrule, $f);
            preg_match('/INTERVAL=(\d+)/', $event->rrule, $i);
            $freq = $f[1] ?? null;
            $interval = (int) ($i[1] ?? 1);
        }

        return [
            'id' => $event->id.'_'.$start->format('Ymd'),
            'title' => $event->title,
            'start' => $start->format($format),
            'end' => $end->format($format),
            'allDay' => $event->all_day,
            'color' => $color,
            'editable' => $canEdit && ! $event->isRecurring(),
            'extendedProps' => [
                'event_id' => $event->id,
                'event_color' => $event->color,
                'calendar_id' => $calendar->id,
                'calendar_name' => $calendar->name,
                'color' => $color,
                'occurrence_date' => $start->toDateString(),
                'description' => $event->description,
                'location_name' => $event->location_name,
                'location_address' => $event->location_address,
                'location_place_id' => $event->location_place_id,
                'location_lat' => $event->location_lat,
                'location_lng' => $event->location_lng,
                'repeat' => $freq ?? 'none',
                'interval' => $interval,
                'repeat_until' => $event->repeat_until?->toDateString(),
                'series_start' => $event->starts_at->format($format),
                'series_end' => $event->ends_at->format($format),
                'can_edit' => $canEdit,
                'created_by' => $event->creator?->name,
                'created_by_color' => $event->creator?->color,
            ],
        ];
    }

    /**
     * Sends the push notifications after the response, so saving doesn't have to wait for them.
     *
     * @param  Event  $event
     * @param  User  $user
     * @param  string  $action  created, updated or deleted.
     * @param  string|null  $occurrenceDate  The date of the occurrence as Y-m-d, if only one was affected.
     */
    private function notify(Event $event, User $user, string $action, ?string $occurrenceDate = null): void
    {
        $event->loadMissing('calendar');
        defer(fn () => $this->notifier->eventChanged($event, $user, $action, $occurrenceDate));
    }

    /**
     * Checks that the occurrence date is given as Y-m-d and returns it.
     *
     * @throws ValidationException
     */
    private function occurrenceDate(?string $date): string
    {
        Validator::make(['occurrence_date' => $date], ['occurrence_date' => ['required', 'date_format:Y-m-d']])->validate();

        return $date;
    }

    /**
     * Turns the validated form into the event's attributes: start and end times, the repeat rule and the place.
     * The place details are only kept if a place name is set.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data): array
    {
        $tz = config('app.timezone');

        if ($data['all_day']) {
            $start = CarbonImmutable::parse($data['start_date'], $tz)->startOfDay();
            $end = CarbonImmutable::parse($data['end_date'], $tz)->startOfDay()->addDay();
        } else {
            $start = CarbonImmutable::parse("{$data['start_date']} {$data['start_time']}", $tz);
            $end = CarbonImmutable::parse("{$data['end_date']} {$data['end_time']}", $tz);
        }

        $rrule = null;
        if (($data['repeat'] ?? 'none') !== 'none') {
            $interval = (int) ($data['interval'] ?? 1);
            $rrule = "FREQ={$data['repeat']}".($interval > 1 ? ";INTERVAL={$interval}" : '');
        }

        $hasPlace = filled($data['location_name'] ?? null);

        return [
            'title' => $data['title'],
            'color' => isset($data['color']) ? strtolower($data['color']) : null,
            'description' => $data['description'] ?? null,
            'location_name' => $data['location_name'] ?? null,
            'location_address' => $hasPlace ? ($data['location_address'] ?? null) : null,
            'location_place_id' => $hasPlace ? ($data['location_place_id'] ?? null) : null,
            'location_lat' => $hasPlace ? ($data['location_lat'] ?? null) : null,
            'location_lng' => $hasPlace ? ($data['location_lng'] ?? null) : null,
            'starts_at' => $start,
            'ends_at' => $end,
            'all_day' => (bool) $data['all_day'],
            'rrule' => $rrule,
            'repeat_until' => $rrule && filled($data['repeat_until'] ?? null) ? CarbonImmutable::parse($data['repeat_until'], $tz) : null,
            'exdates' => null,
        ];
    }
}
