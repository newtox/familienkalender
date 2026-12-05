<?php

namespace App\Livewire;

use App\Models\Calendar;
use App\Models\CalendarMember;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Livewire\Attributes\On;
use Livewire\Component;

class Sidebar extends Component
{
    public bool $creating = false;

    public string $name = '';

    public string $color = '';

    public function mount(): void
    {
        $this->color = Calendar::COLORS[0];
    }

    public function toggle(int $calendarId): void
    {
        $user = auth()->user();
        $calendar = $user->acceptedCalendars()->findOrFail($calendarId);

        $user->calendars()->updateExistingPivot($calendar->id, ['visible' => ! $calendar->pivot->visible]);

        $this->dispatch('calendars-changed');
    }

    public function createCalendar(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:60'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $calendar = new Calendar($data);
        $calendar->owner()->associate(auth()->user());
        $calendar->save();
        $calendar->members()->attach(auth()->id(), ['role' => CalendarMember::OWNER, 'status' => 'accepted']);

        $this->reset('name', 'creating');
        $this->color = Calendar::COLORS[auth()->user()->acceptedCalendars()->count() % count(Calendar::COLORS)];

        $this->dispatch('calendars-changed');
        $this->dispatch('toast', message: __('calendars.messages.created'));
    }

    public function accept(int $calendarId): void
    {
        $calendar = auth()->user()->pendingInvitations()->findOrFail($calendarId);
        auth()->user()->calendars()->updateExistingPivot($calendar->id, ['status' => 'accepted']);

        $this->dispatch('calendars-changed');
        $this->dispatch('toast', message: __('calendars.messages.joined', ['name' => $calendar->name]));
    }

    public function decline(int $calendarId): void
    {
        $calendar = auth()->user()->pendingInvitations()->findOrFail($calendarId);
        auth()->user()->calendars()->detach($calendar->id);

        $this->dispatch('toast', message: __('calendars.messages.invitation_declined'));
    }

    #[On('calendars-changed')]
    public function refresh(): void
    {
    }

    public function render()
    {
        $user = auth()->user();

        $calendars = $user->acceptedCalendars()
            ->with('owner:id,name')
            ->get()
            ->sortBy(fn (Calendar $c) => [$c->pivot->role === CalendarMember::OWNER ? 0 : 1, mb_strtolower($c->name)])
            ->values();

        $invitations = $user->pendingInvitations()->with('owner:id,name')->get()->map(fn (Calendar $c) => [
            'id' => $c->id,
            'name' => $c->name,
            'color' => $c->color,
            'role' => $c->pivot->role,
            'invited_by' => User::find($c->pivot->invited_by)?->name ?? $c->owner->name,
        ]);

        return view('livewire.sidebar', [
            'calendars' => $calendars,
            'invitations' => $invitations,
            'pendingCount' => $user->is_admin ? User::pending()->count() + PasswordResetRequest::pending()->count() : 0,
            'colors' => Calendar::COLORS,
        ]);
    }
}
