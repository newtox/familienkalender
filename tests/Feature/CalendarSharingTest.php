<?php

namespace Tests\Feature;

use App\Livewire\Calendar\Settings;
use App\Livewire\Sidebar;
use App\Models\Calendar;
use App\Models\CalendarMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CalendarSharingTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_personal_calendar(): void
    {
        $this->artisan('user:create', ['email' => 'a@example.com', '--password' => 'geheim1234']);

        $user = User::firstWhere('email', 'a@example.com');
        $this->assertSame(['Persönlich'], $user->ownedCalendars()->pluck('name')->all());
        $this->assertSame(CalendarMember::OWNER, $user->ownedCalendars()->first()->roleOf($user));
    }

    public function test_user_can_create_calendar_from_sidebar(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Sidebar::class)
            ->set('name', 'Müllabfuhr')
            ->set('color', '#16a34a')
            ->call('createCalendar')
            ->assertHasNoErrors()
            ->assertDispatched('calendars-changed');

        $calendar = Calendar::firstWhere('name', 'Müllabfuhr');
        $this->assertSame(CalendarMember::OWNER, $calendar->roleOf($user));
    }

    public function test_owner_can_invite_and_invitee_can_accept(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create(['name' => 'Mama']);
        $calendar = $this->calendarFor($owner);

        Livewire::actingAs($owner)->test(Settings::class, ['calendar' => $calendar])
            ->set('search', 'Mam')
            ->assertSee('Mama')
            ->set('inviteRole', 'editor')
            ->call('invite', $guest->id);

        $this->assertNull($calendar->roleOf($guest));
        $this->assertSame('pending', $calendar->membership($guest)->status);

        Livewire::actingAs($guest)->test(Sidebar::class)
            ->assertSee('Familie')
            ->call('accept', $calendar->id);

        $this->assertSame(CalendarMember::EDITOR, $calendar->roleOf($guest));
    }

    public function test_invitation_can_be_declined(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $calendar = $this->calendarFor($owner);
        $this->addMember($calendar, $guest, CalendarMember::VIEWER, 'pending');

        Livewire::actingAs($guest)->test(Sidebar::class)->call('decline', $calendar->id);

        $this->assertNull($calendar->membership($guest));
    }

    public function test_pending_users_cannot_be_invited(): void
    {
        $owner = User::factory()->create();
        $pending = User::factory()->pending()->create();
        $calendar = $this->calendarFor($owner);

        Livewire::actingAs($owner)->test(Settings::class, ['calendar' => $calendar])
            ->call('invite', $pending->id)
            ->assertNotFound();
    }

    public function test_editor_cannot_manage_members(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $other = User::factory()->create();
        $calendar = $this->calendarFor($owner);
        $this->addMember($calendar, $editor, CalendarMember::EDITOR);

        Livewire::actingAs($editor)->test(Settings::class, ['calendar' => $calendar])
            ->call('invite', $other->id)
            ->assertForbidden();
    }

    public function test_outsider_cannot_view_calendar(): void
    {
        $calendar = $this->calendarFor(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->get(route('calendars.show', $calendar))
            ->assertForbidden();
    }

    public function test_owner_can_change_role_and_remove_member(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $calendar = $this->calendarFor($owner);
        $this->addMember($calendar, $member, CalendarMember::EDITOR);

        $component = Livewire::actingAs($owner)->test(Settings::class, ['calendar' => $calendar])
            ->call('changeRole', $member->id, 'viewer');
        $this->assertSame(CalendarMember::VIEWER, $calendar->roleOf($member));

        $component->call('removeMember', $member->id);
        $this->assertNull($calendar->membership($member));
    }

    public function test_member_can_leave_but_owner_cannot(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $calendar = $this->calendarFor($owner);
        $this->addMember($calendar, $viewer, CalendarMember::VIEWER);

        Livewire::actingAs($viewer)->test(Settings::class, ['calendar' => $calendar])
            ->call('leave')
            ->assertRedirect(route('home'));
        $this->assertNull($calendar->roleOf($viewer));

        Livewire::actingAs($owner)->test(Settings::class, ['calendar' => $calendar])->call('leave');
        $this->assertSame(CalendarMember::OWNER, $calendar->roleOf($owner));
    }

    public function test_visibility_and_personal_color_are_per_member(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $calendar = $this->calendarFor($owner);
        $this->addMember($calendar, $member, CalendarMember::VIEWER);

        Livewire::actingAs($member)->test(Sidebar::class)->call('toggle', $calendar->id);
        Livewire::actingAs($member)->test(Settings::class, ['calendar' => $calendar])->set('personalColor', '#db2777');

        $this->assertFalse($calendar->membership($member)->visible);
        $this->assertSame('#db2777', $calendar->membership($member)->color);
        $this->assertTrue($calendar->membership($owner)->visible);
        $this->assertNull($calendar->membership($owner)->color);
    }

    public function test_owner_can_delete_calendar(): void
    {
        $owner = User::factory()->create();
        $calendar = $this->calendarFor($owner);

        Livewire::actingAs($owner)->test(Settings::class, ['calendar' => $calendar])
            ->call('delete')
            ->assertRedirect(route('home'));

        $this->assertModelMissing($calendar);
    }
}
