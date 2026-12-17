<?php

namespace App\Livewire\Calendar;

use App\Models\Calendar;
use App\Models\CalendarMember;
use App\Models\User;
use App\Services\Ics\IcsImporter;
use App\Services\Push\Notifier;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

use function Illuminate\Support\defer;

class Settings extends Component
{
    use WithFileUploads;

    public $importFile = null;

    public Calendar $calendar;

    public string $name = '';

    public string $color = '';

    public string $description = '';

    public bool $memberColors = true;

    public string $personalColor = '';

    public string $search = '';

    public string $inviteRole = CalendarMember::EDITOR;

    public function mount(Calendar $calendar): void
    {
        $this->authorize('view', $calendar);

        $this->calendar = $calendar;
        $this->name = $calendar->name;
        $this->color = $calendar->color;
        $this->description = (string) $calendar->description;
        $this->memberColors = (bool) $calendar->member_colors;
        $this->personalColor = $calendar->membership(auth()->user())?->color ?? $calendar->color;
    }

    /**
     * Saves the calendar's name, color, description and whether events are colored by member.
     * Only the owner can do this.
     */
    public function save(): void
    {
        $this->authorize('manage', $this->calendar);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:60'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'memberColors' => ['boolean'],
        ]);

        $this->calendar->update([
            'name' => $data['name'],
            'color' => $data['color'],
            'description' => $data['description'],
            'member_colors' => $data['memberColors'],
        ]);

        $this->dispatch('calendars-changed');
        $this->dispatch('toast', message: __('calendars.messages.saved'));
    }

    /**
     * Saves the color the calendar has for this user only.
     */
    public function updatedPersonalColor(): void
    {
        $this->validate(['personalColor' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/']]);

        auth()->user()->calendars()->updateExistingPivot($this->calendar->id, ['color' => $this->personalColor]);

        $this->dispatch('calendars-changed');
    }

    /**
     * Invites a user to the calendar as editor or viewer and notifies them.
     * The user has to accept before they're a member.
     */
    public function invite(Notifier $notifier, int $userId): void
    {
        $this->authorize('manage', $this->calendar);

        $this->validate([
            'inviteRole' => ['required', Rule::in([CalendarMember::EDITOR, CalendarMember::VIEWER])],
        ]);

        $user = User::approved()->findOrFail($userId);

        if ($this->calendar->members()->whereKey($user->id)->exists()) {
            $this->dispatch('toast', message: __('calendars.messages.already_member'), type: 'error');

            return;
        }

        $this->calendar->members()->attach($user->id, [
            'role' => $this->inviteRole,
            'status' => 'pending',
            'invited_by' => auth()->id(),
        ]);

        $this->reset('search');
        $calendar = $this->calendar;
        $actor = auth()->user();
        defer(fn () => $notifier->invited($calendar, $user, $actor));
        $this->dispatch('toast', message: __('calendars.messages.invitation_sent'));
    }

    /**
     * Makes a member editor or viewer. The owner's role can't be changed.
     */
    public function changeRole(int $userId, string $role): void
    {
        $this->authorize('manage', $this->calendar);
        abort_if($this->calendar->owner_id === $userId || ! in_array($role, [CalendarMember::EDITOR, CalendarMember::VIEWER], true), 422);

        $this->calendar->members()->updateExistingPivot($userId, ['role' => $role]);

        $this->dispatch('toast', message: __('calendars.messages.role_updated'));
    }

    /**
     * Removes a member from the calendar. The owner can't be removed.
     */
    public function removeMember(int $userId): void
    {
        $this->authorize('manage', $this->calendar);
        abort_if($this->calendar->owner_id === $userId, 422);

        $this->calendar->members()->detach($userId);

        $this->dispatch('toast', message: __('calendars.messages.member_removed'));
    }

    /**
     * Imports an .ics file into the calendar, see IcsImporter::import().
     */
    public function import(IcsImporter $importer): void
    {
        abort_unless(auth()->user()->can('editEvents', $this->calendar), 403);

        $this->validate(['importFile' => ['required', 'file', 'max:5120', 'extensions:ics']]);

        $result = $importer->import($this->calendar, auth()->user(), (string) file_get_contents($this->importFile->getRealPath()));
        $this->importFile = null;

        if ($result['total'] === 0) {
            $this->dispatch('toast', message: __('calendars.messages.import_empty'), type: 'error');

            return;
        }

        $this->dispatch('calendars-changed');
        $this->dispatch('toast', message: __('calendars.messages.imported', ['count' => $result['created'] + $result['updated']]));
    }

    /**
     * Creates a new subscription link. Apps using the old one stop getting updates.
     */
    public function regenerateToken(): void
    {
        $this->authorize('manage', $this->calendar);
        $this->calendar->regenerateIcsToken();

        $this->dispatch('toast', message: __('calendars.messages.token_regenerated'));
    }

    /**
     * Leaves the calendar. The owner can't leave it, only delete it.
     */
    public function leave()
    {
        if ($this->calendar->roleOf(auth()->user()) === CalendarMember::OWNER) {
            $this->dispatch('toast', message: __('calendars.messages.owner_cannot_leave'), type: 'error');

            return null;
        }

        $this->calendar->members()->detach(auth()->id());
        session()->flash('success', __('calendars.messages.left'));

        return $this->redirectRoute('home', navigate: true);
    }

    /**
     * Deletes the calendar with all its events. Only the owner can do this.
     */
    public function delete()
    {
        $this->authorize('manage', $this->calendar);

        $this->calendar->delete();
        session()->flash('success', __('calendars.messages.deleted'));

        return $this->redirectRoute('home', navigate: true);
    }

    public function render()
    {
        $user = auth()->user();
        $role = $this->calendar->roleOf($user);
        $isOwner = $role === CalendarMember::OWNER;

        $members = $this->calendar->members()
            ->orderByRaw("case calendar_user.role when 'owner' then 0 when 'editor' then 1 else 2 end")
            ->orderBy('name')
            ->get();

        $results = collect();
        if ($isOwner && mb_strlen(trim($this->search)) >= 2) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($this->search)).'%';
            $results = User::approved()
                ->whereNotIn('id', $members->pluck('id'))
                ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like))
                ->orderBy('name')
                ->limit(8)
                ->get(['id', 'name', 'email']);
        }

        return view('livewire.calendar.settings', [
            'role' => $role,
            'isOwner' => $isOwner,
            'canEdit' => in_array($role, [CalendarMember::OWNER, CalendarMember::EDITOR], true),
            'members' => $members,
            'results' => $results,
            'colors' => Calendar::COLORS,
        ])->title($this->calendar->name)->layoutData(['back' => route('home')]);
    }
}
