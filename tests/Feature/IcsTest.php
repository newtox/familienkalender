<?php

namespace Tests\Feature;

use App\Livewire\Calendar\Settings;
use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class IcsTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_contains_events_with_time_zone_and_rules(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);

        $event = new Event([
            'title' => 'Müll; Bio, Papier',
            'starts_at' => CarbonImmutable::parse('2026-12-08 10:00'),
            'ends_at' => CarbonImmutable::parse('2026-12-08 11:00'),
            'rrule' => 'FREQ=WEEKLY;INTERVAL=2',
            'location_name' => 'Hof',
            'location_lat' => 52.52,
            'location_lng' => 13.405,
            'exdates' => ['2026-12-22'],
        ]);
        $event->calendar()->associate($calendar);
        $event->save();

        $response = $this->get(route('ics', ['token' => $calendar->ics_token]));

        $response->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        $body = $response->getContent();
        $this->assertStringContainsString('BEGIN:VTIMEZONE', $body);
        $this->assertStringContainsString('DTSTART;TZID=Europe/Berlin:20261208T100000', $body);
        $this->assertStringContainsString('RRULE:FREQ=WEEKLY;INTERVAL=2', $body);
        $this->assertStringContainsString('EXDATE;TZID=Europe/Berlin:20261222T100000', $body);
        $this->assertStringContainsString('SUMMARY:Müll\; Bio\, Papier', $body);
        $this->assertStringContainsString('GEO:52.520000;13.405000', $body);
    }

    public function test_unknown_or_regenerated_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);
        $old = $calendar->ics_token;

        $this->get('/ics/wrong-token.ics')->assertNotFound();

        Livewire::actingAs($user)->test(Settings::class, ['calendar' => $calendar])->call('regenerateToken');

        $this->get(route('ics', ['token' => $old]))->assertNotFound();
        $this->get(route('ics', ['token' => $calendar->fresh()->ics_token]))->assertOk();
    }
}
