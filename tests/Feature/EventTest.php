<?php

namespace Tests\Feature;

use App\Livewire\Calendar\EventForm;
use App\Livewire\Calendar\Index;
use App\Models\CalendarMember;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    private function form(User $user, int $calendarId, array $fields = [])
    {
        $component = Livewire::actingAs($user)->test(EventForm::class)
            ->call('openForm', ['start' => '2026-12-08T10:00', 'end' => '2026-12-08T11:00', 'calendar_id' => $calendarId]);

        foreach (array_merge(['title' => 'Zahnarzt', 'calendar_id' => $calendarId], $fields) as $key => $value) {
            $component->set($key, $value);
        }

        return $component;
    }

    private function feed(User $user, string $start, string $end): array
    {
        return $this->actingAs($user)->getJson(route('events.index', ['start' => $start, 'end' => $end]))->assertOk()->json();
    }

    public function test_calendar_page_renders(): void
    {
        $user = User::factory()->create();
        $this->calendarFor($user);

        $this->actingAs($user)->get('/')->assertOk()->assertSeeLivewire(Index::class)->assertSeeLivewire(EventForm::class);
    }

    public function test_editor_can_create_event(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $calendar = $this->calendarFor($owner);
        $this->addMember($calendar, $editor, CalendarMember::EDITOR);

        $this->form($editor, $calendar->id, ['location_name' => 'Praxis Dr. Müller'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('events-changed')
            ->assertSet('open', false);

        $event = Event::first();
        $this->assertSame('2026-12-08 10:00', $event->starts_at->format('Y-m-d H:i'));
        $this->assertSame('Praxis Dr. Müller', $event->location_name);
        $this->assertSame($editor->id, $event->created_by);
    }

    public function test_event_color_overrides_calendar_color(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);

        $this->form($user, $calendar->id, ['title' => 'Bunt', 'color' => '#FF8800'])->call('save')->assertHasNoErrors();
        $this->form($user, $calendar->id, ['title' => 'Normal'])->call('save')->assertHasNoErrors();
        $this->form($user, $calendar->id, ['title' => 'Kaputt', 'color' => 'red'])->call('save')->assertHasErrors('color');

        $items = collect($this->feed($user, '2026-12-07', '2026-12-09'))->keyBy('title');
        $this->assertSame('#ff8800', $items['Bunt']['color']);
        $this->assertSame('#ff8800', $items['Bunt']['extendedProps']['event_color']);
        $this->assertSame($calendar->color, $items['Normal']['color']);
        $this->assertNull($items['Normal']['extendedProps']['event_color']);
    }

    public function test_shared_calendars_use_the_color_of_the_person(): void
    {
        $me = User::factory()->create();
        $dad = User::factory()->create();
        $me->forceFill(['color' => '#ea580c'])->save();
        $dad->forceFill(['color' => '#16a34a'])->save();
        $family = $this->calendarFor($me);
        $this->addMember($family, $dad, CalendarMember::EDITOR);
        $personal = $this->calendarFor($me);

        $this->form($me, $family->id, ['title' => 'Meins'])->call('save');
        $this->form($dad, $family->id, ['title' => 'Papas'])->call('save');
        $this->form($dad, $family->id, ['title' => 'Eigene Farbe', 'color' => '#123456'])->call('save');
        $this->form($me, $personal->id, ['title' => 'Privat'])->call('save');

        $items = collect($this->feed($me, '2026-12-07', '2026-12-09'))->keyBy('title');
        $this->assertSame('#ea580c', $items['Meins']['color']);
        $this->assertSame('#16a34a', $items['Papas']['color']);
        $this->assertSame('#123456', $items['Eigene Farbe']['color']);
        $this->assertSame($personal->color, $items['Privat']['color']);

        $family->update(['member_colors' => false]);
        $items = collect($this->feed($me, '2026-12-07', '2026-12-09'))->keyBy('title');
        $this->assertSame($family->color, $items['Papas']['color']);
    }

    public function test_viewer_cannot_create_events(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $calendar = $this->calendarFor($owner);
        $this->addMember($calendar, $viewer, CalendarMember::VIEWER);

        $this->form($viewer, $calendar->id)->call('save')->assertForbidden();
        $this->assertSame(0, Event::count());
    }

    public function test_end_follows_start_and_must_be_after_it(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);

        $component = $this->form($user, $calendar->id)
            ->set('start_time', '14:30')
            ->assertSet('end_time', '15:30')
            ->set('end_time', '09:00')
            ->call('save')
            ->assertHasErrors('end_time');

        $this->assertSame(0, Event::count());
    }

    public function test_feed_returns_only_visible_member_calendars(): void
    {
        $user = User::factory()->create();
        $mine = $this->calendarFor($user, 'Meins');
        $foreign = $this->calendarFor(User::factory()->create(), 'Fremd');

        $this->form($user, $mine->id, ['title' => 'Sichtbar'])->call('save');
        $this->form($foreign->owner, $foreign->id, ['title' => 'Geheim'])->call('save');

        $feed = $this->feed($user, '2026-12-01', '2027-01-01');
        $this->assertSame(['Sichtbar'], array_column($feed, 'title'));

        $mine->members()->updateExistingPivot($user->id, ['visible' => false]);
        $this->assertSame([], $this->feed($user, '2026-12-01', '2027-01-01'));
    }

    public function test_weekly_recurrence_expands_and_respects_exceptions(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);

        $this->form($user, $calendar->id, [
            'title' => 'Müll rausbringen',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-01',
            'repeat' => 'WEEKLY',
            'repeat_until' => '2026-12-29',
        ])->call('save')->assertHasNoErrors();

        $dates = fn () => array_column(array_column($this->feed($user, '2026-11-30', '2027-01-11'), 'extendedProps'), 'occurrence_date');
        $this->assertSame(['2026-12-01', '2026-12-08', '2026-12-15', '2026-12-22', '2026-12-29'], $dates());

        $event = Event::first();
        Livewire::actingAs($user)->test(Index::class)->call('deleteEvent', $event->id, 'single', '2026-12-15');
        $this->assertNotContains('2026-12-15', $dates());

        Livewire::actingAs($user)->test(Index::class)->call('deleteEvent', $event->id, 'following', '2026-12-22');
        $this->assertSame(['2026-12-01', '2026-12-08'], $dates());
    }

    public function test_editing_single_occurrence_detaches_it_from_series(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);

        $this->form($user, $calendar->id, ['title' => 'Training', 'start_date' => '2026-12-02', 'end_date' => '2026-12-02', 'repeat' => 'WEEKLY'])->call('save');
        $occurrence = collect($this->feed($user, '2026-12-07', '2026-12-14'))->first();

        Livewire::actingAs($user)->test(EventForm::class)
            ->call('openForm', null, [...$occurrence['extendedProps'], 'title' => $occurrence['title'], 'start' => $occurrence['start'], 'end' => $occurrence['end'], 'allDay' => $occurrence['allDay']])
            ->set('title', 'Training (Halle B)')
            ->set('start_time', '18:00')
            ->call('save')
            ->assertSet('askScope', true)
            ->call('save', 'single')
            ->assertHasNoErrors();

        $this->assertSame(['2026-12-09'], Event::where('title', 'Training')->first()->exdates);
        $this->assertSame(['Training (Halle B)'], array_column($this->feed($user, '2026-12-07', '2026-12-14'), 'title'));
        $this->assertSame(['Training'], array_column($this->feed($user, '2026-12-14', '2026-12-21'), 'title'));
    }

    public function test_editing_whole_series_keeps_series_start(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);

        $this->form($user, $calendar->id, ['title' => 'Chor', 'start_date' => '2026-12-03', 'end_date' => '2026-12-03', 'repeat' => 'WEEKLY'])->call('save');
        $occurrence = collect($this->feed($user, '2026-12-14', '2026-12-21'))->first();

        Livewire::actingAs($user)->test(EventForm::class)
            ->call('openForm', null, [...$occurrence['extendedProps'], 'title' => $occurrence['title'], 'start' => $occurrence['start'], 'end' => $occurrence['end'], 'allDay' => $occurrence['allDay']])
            ->set('start_time', '19:00')
            ->call('save', 'all')
            ->assertHasNoErrors();

        $event = Event::first();
        $this->assertSame('2026-12-03 19:00', $event->starts_at->format('Y-m-d H:i'));
    }

    public function test_yearly_all_day_birthday(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);

        $this->form($user, $calendar->id, ['title' => 'Geburtstag Oma', 'all_day' => true, 'start_date' => '1950-03-03', 'end_date' => '1950-03-03', 'repeat' => 'YEARLY'])
            ->call('save')->assertHasNoErrors();

        $feed = $this->feed($user, '2027-03-01', '2027-03-08');
        $this->assertCount(1, $feed);
        $this->assertSame(['2027-03-03', '2027-03-04', true], [$feed[0]['start'], $feed[0]['end'], $feed[0]['allDay']]);
    }

    public function test_drag_and_drop_moves_single_event(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);
        $this->form($user, $calendar->id)->call('save');
        $event = Event::first();

        $this->actingAs($user)->patchJson(route('events.move', $event), [
            'starts_at' => '2026-12-09T14:00:00',
            'ends_at' => '2026-12-09T15:30:00',
            'all_day' => false,
        ])->assertOk();

        $this->assertSame('2026-12-09 14:00', $event->fresh()->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-09 15:30', $event->fresh()->ends_at->format('Y-m-d H:i'));
    }

    public function test_viewer_cannot_delete_events(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $calendar = $this->calendarFor($owner);
        $this->addMember($calendar, $viewer, CalendarMember::VIEWER);
        $this->form($owner, $calendar->id)->call('save');

        Livewire::actingAs($viewer)->test(Index::class)->call('deleteEvent', Event::first()->id)->assertForbidden();
        $this->assertSame(1, Event::count());
    }

    public function test_search_finds_events_in_own_calendars(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);
        $this->form($user, $calendar->id, ['title' => 'Elternabend', 'location_name' => 'Grundschule'])->call('save');

        Livewire::actingAs($user)->test(Index::class)
            ->set('search', 'grundsch')
            ->assertSee('Elternabend');
    }
}
