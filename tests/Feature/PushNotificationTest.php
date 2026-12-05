<?php

namespace Tests\Feature;

use App\Livewire\Calendar\EventForm;
use App\Livewire\Calendar\Index;
use App\Livewire\Calendar\Settings as CalendarSettings;
use App\Livewire\Settings\Index as Settings;
use App\Models\CalendarMember;
use App\Models\Event;
use App\Models\EventReminder;
use App\Models\User;
use App\Services\Push\PushService;
use App\Services\Push\ReminderService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Fakes\FakePushService;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    private FakePushService $push;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutDefer();
        $this->push = $this->app->make(FakePushService::class);
        $this->app->instance(PushService::class, $this->push);
    }

    private function subscribe(User $user): void
    {
        Livewire::actingAs($user)->test(Settings::class, ['tab' => 'notifications'])
            ->call('saveSubscription', [
                'endpoint' => 'https://push.example.com/'.$user->id,
                'keys' => ['p256dh' => 'BPublicKey'.$user->id, 'auth' => 'auth'.$user->id],
            ], 'Test');
    }

    private function event($calendar, User $by, array $attributes = []): Event
    {
        $event = new Event(array_merge([
            'title' => 'Zahnarzt',
            'starts_at' => CarbonImmutable::parse('2026-12-08 10:00'),
            'ends_at' => CarbonImmutable::parse('2026-12-08 11:00'),
        ], $attributes));
        $event->calendar()->associate($calendar);
        $event->created_by = $by->id;
        $event->save();

        return $event;
    }

    public function test_subscription_is_stored_once_per_endpoint(): void
    {
        $user = User::factory()->create();

        $this->subscribe($user);
        $this->subscribe($user);

        $this->assertSame(1, $user->pushSubscriptions()->count());

        Livewire::actingAs($user)->test(Settings::class, ['tab' => 'notifications'])
            ->call('removeSubscription', 'https://push.example.com/'.$user->id);

        $this->assertSame(0, $user->pushSubscriptions()->count());
    }

    public function test_insecure_endpoints_are_rejected(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Settings::class, ['tab' => 'notifications'])
            ->call('saveSubscription', ['endpoint' => 'http://evil.test/x', 'keys' => ['p256dh' => 'a', 'auth' => 'b']])
            ->assertHasErrors('endpoint');
    }

    public function test_members_are_notified_about_changes_by_others(): void
    {
        $justin = User::factory()->create(['name' => 'Justin']);
        $mama = User::factory()->create(['name' => 'Mama']);
        $calendar = $this->calendarFor($justin);
        $this->addMember($calendar, $mama, CalendarMember::EDITOR);
        $this->subscribe($justin);
        $this->subscribe($mama);

        Livewire::actingAs($mama)->test(EventForm::class)
            ->call('openForm', ['start' => '2026-12-08T10:00', 'calendar_id' => $calendar->id])
            ->set('title', 'Elternabend')
            ->call('save');

        $this->assertSame(['Mama hat „Elternabend“ eingetragen'], $this->push->titlesFor($justin->id));
        $this->assertSame([], $this->push->titlesFor($mama->id));

        Livewire::actingAs($mama)->test(Index::class)->call('deleteEvent', Event::first()->id);
        $this->assertContains('Mama hat „Elternabend“ gelöscht', $this->push->titlesFor($justin->id));
    }

    public function test_change_notifications_respect_calendar_settings(): void
    {
        $justin = User::factory()->create();
        $mama = User::factory()->create();
        $calendar = $this->calendarFor($justin);
        $this->addMember($calendar, $mama, CalendarMember::EDITOR);
        $this->subscribe($justin);

        Livewire::actingAs($justin)->test(Settings::class, ['tab' => 'notifications'])
            ->call('setCalendarNotification', $calendar->id, 'notify_created', false);

        Livewire::actingAs($mama)->test(EventForm::class)
            ->call('openForm', ['start' => '2026-12-08T10:00', 'calendar_id' => $calendar->id])
            ->set('title', 'Leise')
            ->call('save');

        $this->assertSame([], $this->push->titlesFor($justin->id));
    }

    public function test_messages_use_the_recipients_language(): void
    {
        $justin = User::factory()->create(['locale' => 'en']);
        $mama = User::factory()->create(['name' => 'Mama']);
        $calendar = $this->calendarFor($justin);
        $this->addMember($calendar, $mama, CalendarMember::EDITOR);
        $this->subscribe($justin);

        Livewire::actingAs($mama)->test(EventForm::class)
            ->call('openForm', ['start' => '2026-12-08T10:00', 'calendar_id' => $calendar->id])
            ->set('title', 'Dentist')
            ->call('save');

        $this->assertSame(['Mama added “Dentist”'], $this->push->titlesFor($justin->id));
    }

    public function test_invitations_notify_unless_disabled(): void
    {
        $owner = User::factory()->create(['name' => 'Mama']);
        $guest = User::factory()->create();
        $other = User::factory()->create(['notify_invitations' => false]);
        $calendar = $this->calendarFor($owner, 'Müllabfuhr');
        $this->subscribe($guest);
        $this->subscribe($other);

        Livewire::actingAs($owner)->test(CalendarSettings::class, ['calendar' => $calendar])
            ->call('invite', $guest->id)
            ->call('invite', $other->id);

        $this->assertSame(['Mama hat dich zu „Müllabfuhr“ eingeladen'], $this->push->titlesFor($guest->id));
        $this->assertSame([], $this->push->titlesFor($other->id));
    }

    public function test_calendar_default_reminder_is_sent_once(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);
        $calendar->members()->updateExistingPivot($user->id, ['remind_minutes' => 60]);
        $this->subscribe($user);
        $this->event($calendar, $user, ['location_name' => 'Praxis']);

        $reminders = $this->app->make(ReminderService::class);

        $this->assertSame(0, $reminders->send(CarbonImmutable::parse('2026-12-08 08:58')));
        $this->assertSame(1, $reminders->send(CarbonImmutable::parse('2026-12-08 09:00')));
        $this->assertSame(0, $reminders->send(CarbonImmutable::parse('2026-12-08 09:01')));

        $message = collect($this->push->sent)->last();
        $this->assertSame('Zahnarzt', $message['title']);
        $this->assertStringContainsString('1 Stunde', $message['body']);
        $this->assertStringContainsString('Praxis', $message['body']);
    }

    public function test_per_event_reminder_overrides_calendar_default(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);
        $calendar->members()->updateExistingPivot($user->id, ['remind_minutes' => 60]);
        $this->subscribe($user);
        $silent = $this->event($calendar, $user, ['title' => 'Ohne']);
        $early = $this->event($calendar, $user, ['title' => 'Früh']);

        Livewire::actingAs($user)->test(Index::class)
            ->call('setReminder', $silent->id, 'none')
            ->call('setReminder', $early->id, '1440');

        $reminders = $this->app->make(ReminderService::class);
        $reminders->send(CarbonImmutable::parse('2026-12-07 10:00'));
        $reminders->send(CarbonImmutable::parse('2026-12-08 09:00'));

        $this->assertSame(['Früh'], $this->push->titlesFor($user->id));
        $this->assertSame('none', Livewire::actingAs($user)->test(Index::class)->instance()->reminderFor(app(\App\Services\Push\ReminderPreferences::class), $silent->id)['value']);
    }

    public function test_recurring_and_all_day_reminders(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);
        $calendar->members()->updateExistingPivot($user->id, ['remind_minutes' => 1440]);
        $this->subscribe($user);
        $this->event($calendar, $user, [
            'title' => 'Geburtstag Oma',
            'starts_at' => CarbonImmutable::parse('1950-03-03'),
            'ends_at' => CarbonImmutable::parse('1950-03-04'),
            'all_day' => true,
            'rrule' => 'FREQ=YEARLY',
        ]);

        $reminders = $this->app->make(ReminderService::class);

        $this->assertSame(0, $reminders->send(CarbonImmutable::parse('2027-03-02 08:59')));
        $this->assertSame(1, $reminders->send(CarbonImmutable::parse('2027-03-02 09:00')));
    }

    public function test_reminder_choice_from_event_form_is_saved(): void
    {
        $user = User::factory()->create();
        $calendar = $this->calendarFor($user);

        Livewire::actingAs($user)->test(EventForm::class)
            ->call('openForm', ['start' => '2026-12-08T10:00', 'calendar_id' => $calendar->id])
            ->set('title', 'Mit Erinnerung')
            ->set('reminder', '15')
            ->call('save');

        $this->assertSame(15, EventReminder::first()->minutes);
    }

    public function test_test_notification_reaches_own_devices(): void
    {
        $user = User::factory()->create();
        $this->subscribe($user);

        Livewire::actingAs($user)->test(Settings::class, ['tab' => 'notifications'])->call('sendTest');

        $this->assertSame(['Benachrichtigungen sind aktiv'], $this->push->titlesFor($user->id));
    }
}
