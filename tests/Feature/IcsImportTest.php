<?php

namespace Tests\Feature;

use App\Livewire\Calendar\Settings;
use App\Livewire\Sidebar;
use App\Models\CalendarMember;
use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Tests\TestCase;

class IcsImportTest extends TestCase
{
    use RefreshDatabase;

    private function googleExport(): string
    {
        return implode("\r\n", [
            'BEGIN:VCALENDAR',
            'PRODID:-//Google Inc//Google Calendar 70.9054//EN',
            'VERSION:2.0',
            'X-WR-CALNAME:Familie Google',
            'X-WR-TIMEZONE:Europe/Berlin',
            'BEGIN:VTIMEZONE',
            'TZID:Europe/Berlin',
            'BEGIN:STANDARD',
            'DTSTART:19701025T030000',
            'TZOFFSETFROM:+0200',
            'TZOFFSETTO:+0100',
            'END:STANDARD',
            'END:VTIMEZONE',
            'BEGIN:VEVENT',
            'DTSTART;TZID=Europe/Berlin:20261208T100000',
            'DTEND;TZID=Europe/Berlin:20261208T110000',
            'UID:zahnarzt@google.com',
            'SUMMARY:Zahnarzt',
            'DESCRIPTION:Bonusheft mitnehmen!\nZimmer 3\, links',
            'LOCATION:Praxis Dr. Müller\, Hauptstraße 12\, Berlin',
            'BEGIN:VALARM',
            'ACTION:DISPLAY',
            'DESCRIPTION:This is an event reminder',
            'TRIGGER:-P0DT0H30M0S',
            'END:VALARM',
            'END:VEVENT',
            'BEGIN:VEVENT',
            'DTSTART:20261210T180000Z',
            'DTEND:20261210T193000Z',
            'UID:elternabend@google.com',
            'SUMMARY:Elternabend mit einem sehr langen Titel der über mehrere Zeilen gefa',
            ' ltet wird',
            'END:VEVENT',
            'BEGIN:VEVENT',
            'DTSTART;VALUE=DATE:20261224',
            'DTEND;VALUE=DATE:20261226',
            'UID:weihnachten@google.com',
            'SUMMARY:Weihnachten',
            'END:VEVENT',
            'BEGIN:VEVENT',
            'DTSTART;TZID=Europe/Berlin:20261201T180000',
            'DTEND;TZID=Europe/Berlin:20261201T193000',
            'RRULE:FREQ=WEEKLY;WKST=MO;UNTIL=20270301T225959Z;BYDAY=TU',
            'EXDATE;TZID=Europe/Berlin:20261222T180000',
            'UID:fitness@google.com',
            'SUMMARY:Fitness',
            'END:VEVENT',
            'BEGIN:VEVENT',
            'DTSTART;TZID=Europe/Berlin:20261215T190000',
            'DTEND;TZID=Europe/Berlin:20261215T203000',
            'RECURRENCE-ID;TZID=Europe/Berlin:20261215T180000',
            'UID:fitness@google.com',
            'SUMMARY:Fitness (später)',
            'END:VEVENT',
            'BEGIN:VEVENT',
            'DTSTART;TZID=W. Europe Standard Time:20261211T120000',
            'DTEND;TZID=W. Europe Standard Time:20261211T130000',
            'UID:outlook@example.com',
            'SUMMARY:Mittagessen',
            'END:VEVENT',
            'BEGIN:VEVENT',
            'DTSTART;TZID=Europe/Berlin:20261212T120000',
            'UID:abgesagt@google.com',
            'STATUS:CANCELLED',
            'SUMMARY:Abgesagt',
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);
    }

    private function upload(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('kalender.ics', $content);
    }

    private function feed(User $user): array
    {
        return collect($this->actingAs($user)->getJson(route('events.index', ['start' => '2026-12-01', 'end' => '2027-01-01']))->assertOk()->json())
            ->groupBy('title')->all();
    }

    public function test_google_export_can_be_imported_into_a_calendar(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);

        Livewire::actingAs($user)->test(Settings::class, ['calendar' => $calendar])
            ->set('importFile', $this->upload($this->googleExport()))
            ->call('import')
            ->assertHasNoErrors()
            ->assertDispatched('toast');

        $this->assertSame(6, $calendar->events()->count());

        $dentist = Event::where('ics_uid', 'zahnarzt@google.com')->first();
        $this->assertSame('2026-12-08 10:00', $dentist->starts_at->format('Y-m-d H:i'));
        $this->assertSame("Bonusheft mitnehmen!\nZimmer 3, links", $dentist->description);
        $this->assertSame('Praxis Dr. Müller, Hauptstraße 12, Berlin', $dentist->location_name);
        $this->assertSame($user->id, $dentist->created_by);

        $meeting = Event::where('ics_uid', 'elternabend@google.com')->first();
        $this->assertSame('2026-12-10 19:00', $meeting->starts_at->format('Y-m-d H:i'));
        $this->assertSame('Elternabend mit einem sehr langen Titel der über mehrere Zeilen gefaltet wird', $meeting->title);

        $christmas = Event::where('ics_uid', 'weihnachten@google.com')->first();
        $this->assertTrue($christmas->all_day);
        $this->assertSame('2026-12-26', $christmas->ends_at->toDateString());

        $this->assertSame('2026-12-11 12:00', Event::where('ics_uid', 'outlook@example.com')->first()->starts_at->format('Y-m-d H:i'));
        $this->assertNull(Event::where('title', 'Abgesagt')->first());

        $items = $this->feed($user);
        $fitness = collect($items['Fitness'])->pluck('start')->all();
        $this->assertSame(['2026-12-01T18:00:00', '2026-12-08T18:00:00', '2026-12-29T18:00:00'], $fitness);
        $this->assertSame('2026-12-15T19:00:00', $items['Fitness (später)'][0]['start']);
    }

    public function test_importing_again_updates_instead_of_duplicating(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);

        foreach ([1, 2] as $run) {
            Livewire::actingAs($user)->test(Settings::class, ['calendar' => $calendar])
                ->set('importFile', $this->upload(str_replace('SUMMARY:Zahnarzt', 'SUMMARY:Zahnarzt '.$run, $this->googleExport())))
                ->call('import');
        }

        $this->assertSame(6, $calendar->events()->count());
        $this->assertSame('Zahnarzt 2', Event::where('ics_uid', 'zahnarzt@google.com')->first()->title);
        $this->assertSame(['2026-12-15', '2026-12-22'], Event::where('ics_uid', 'fitness@google.com')->first()->exdates);
    }

    public function test_viewers_cannot_import_and_bad_files_are_rejected(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $calendar = $this->calendarFor($owner);
        $this->addMember($calendar, $viewer, CalendarMember::VIEWER);

        Livewire::actingAs($viewer)->test(Settings::class, ['calendar' => $calendar])
            ->set('importFile', $this->upload($this->googleExport()))
            ->call('import')
            ->assertForbidden();

        Livewire::actingAs($owner)->test(Settings::class, ['calendar' => $calendar])
            ->set('importFile', UploadedFile::fake()->createWithContent('bild.png', 'nope'))
            ->call('import')
            ->assertHasErrors('importFile');

        Livewire::actingAs($owner)->test(Settings::class, ['calendar' => $calendar])
            ->set('importFile', $this->upload("BEGIN:VCALENDAR\r\nEND:VCALENDAR\r\n"))
            ->call('import')
            ->assertDispatched('toast', type: 'error');

        $this->assertSame(0, $calendar->events()->count());
    }

    public function test_new_calendar_can_be_created_from_a_file(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Sidebar::class)
            ->set('importFile', $this->upload($this->googleExport()))
            ->assertSet('name', 'Familie Google')
            ->call('createCalendar')
            ->assertHasNoErrors();

        $calendar = $user->ownedCalendars()->where('name', 'Familie Google')->firstOrFail();
        $this->assertSame(6, $calendar->events()->count());
    }

    public function test_members_can_download_an_export_that_imports_back(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $calendar = $this->calendarFor($owner);

        Livewire::actingAs($owner)->test(Settings::class, ['calendar' => $calendar])
            ->set('importFile', $this->upload($this->googleExport()))
            ->call('import');

        $this->actingAs($stranger)->get(route('calendars.export', $calendar))->assertForbidden();

        $response = $this->actingAs($owner)->get(route('calendars.export', $calendar))->assertOk();
        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        $content = $response->getContent();
        $this->assertStringContainsString('UID:zahnarzt@google.com', $content);

        $copy = $this->calendarFor($owner);
        Livewire::actingAs($owner)->test(Settings::class, ['calendar' => $copy])
            ->set('importFile', $this->upload($content))
            ->call('import')
            ->assertHasNoErrors();

        $this->assertSame(6, $copy->events()->count());
        $original = $calendar->events()->orderBy('ics_uid')->get()->map(fn ($e) => [$e->title, $e->starts_at->format('Y-m-d H:i'), $e->ends_at->format('Y-m-d H:i'), $e->all_day, $e->rrule, $e->repeat_until?->toDateString(), $e->exdates]);
        $imported = $copy->events()->orderBy('ics_uid')->get()->map(fn ($e) => [$e->title, $e->starts_at->format('Y-m-d H:i'), $e->ends_at->format('Y-m-d H:i'), $e->all_day, $e->rrule, $e->repeat_until?->toDateString(), $e->exdates]);
        $this->assertEquals($original->all(), $imported->all());
    }

    public function test_reimporting_an_own_export_does_not_duplicate_events(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);
        $event = new Event(['title' => 'Eigener Termin', 'starts_at' => CarbonImmutable::parse('2026-12-09 09:00'), 'ends_at' => CarbonImmutable::parse('2026-12-09 10:00')]);
        $event->calendar()->associate($calendar);
        $event->save();

        $content = $this->actingAs($user)->get(route('calendars.export', $calendar))->getContent();
        Livewire::actingAs($user)->test(Settings::class, ['calendar' => $calendar])
            ->set('importFile', $this->upload($content))
            ->call('import');

        $this->assertSame(1, $calendar->events()->count());
    }
}
