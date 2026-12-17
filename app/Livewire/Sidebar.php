<?php

namespace App\Livewire;

use App\Models\Calendar;
use App\Models\CalendarMember;
use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Services\Ics\IcsImporter;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class Sidebar extends Component
{
    use WithFileUploads;

    public $importFile = null;

    public bool $creating = false;

    public string $name = '';

    public string $color = '';

    public function mount(): void
    {
        $this->color = Calendar::COLORS[0];
    }

    /**
     * Shows or hides the calendar's events in the user's view.
     */
    public function toggle(int $calendarId): void
    {
        $user = auth()->user();
        $calendar = $user->acceptedCalendars()->findOrFail($calendarId);

        $user->calendars()->updateExistingPivot($calendar->id, ['visible' => ! $calendar->pivot->visible]);

        $this->dispatch('calendars-changed');
    }

    /**
     * Takes the calendar name from the chosen .ics file if the user hasn't typed one yet.
     */
    public function updatedImportFile(IcsImporter $importer): void
    {
        $this->validateOnly('importFile', ['importFile' => ['nullable', 'file', 'max:5120', 'extensions:ics']]);

        if ($this->importFile && trim($this->name) === '') {
            $this->name = mb_substr((string) $importer->name((string) file_get_contents($this->importFile->getRealPath())), 0, 60);
        }
    }

    /**
     * Creates a calendar owned by the user and imports the chosen .ics file into it, if there is one.
     * Picks the next color for the following calendar.
     */
    public function createCalendar(IcsImporter $importer): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:60'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'importFile' => ['nullable', 'file', 'max:5120', 'extensions:ics'],
        ]);

        $calendar = new Calendar(['name' => $data['name'], 'color' => $data['color']]);
        $calendar->owner()->associate(auth()->user());
        $calendar->save();
        $calendar->members()->attach(auth()->id(), ['role' => CalendarMember::OWNER, 'status' => 'accepted']);

        $imported = $this->importFile
            ? $importer->import($calendar, auth()->user(), (string) file_get_contents($this->importFile->getRealPath()))
            : null;

        $this->reset('name', 'creating', 'importFile');
        $this->color = Calendar::COLORS[auth()->user()->acceptedCalendars()->count() % count(Calendar::COLORS)];

        $this->dispatch('calendars-changed');
        $this->dispatch('toast', message: $imported
            ? __('calendars.messages.imported', ['count' => $imported['created'] + $imported['updated']])
            : __('calendars.messages.created'));
    }

    /**
     * Accepts the invitation to the calendar.
     */
    public function accept(int $calendarId): void
    {
        $calendar = auth()->user()->pendingInvitations()->findOrFail($calendarId);
        auth()->user()->calendars()->updateExistingPivot($calendar->id, ['status' => 'accepted']);

        $this->dispatch('calendars-changed');
        $this->dispatch('toast', message: __('calendars.messages.joined', ['name' => $calendar->name]));
    }

    /**
     * Declines the invitation and removes the user from the calendar.
     */
    public function decline(int $calendarId): void
    {
        $calendar = auth()->user()->pendingInvitations()->findOrFail($calendarId);
        auth()->user()->calendars()->detach($calendar->id);

        $this->dispatch('toast', message: __('calendars.messages.invitation_declined'));
    }

    #[On('calendars-changed')]
    /**
     * Re-renders the sidebar when calendars change elsewhere on the page.
     */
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
