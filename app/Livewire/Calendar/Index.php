<?php

namespace App\Livewire\Calendar;

use App\Models\Event;
use App\Services\EventService;
use Livewire\Component;

class Index extends Component
{
    public string $search = '';

    public function deleteEvent(EventService $events, int $eventId, string $scope = 'all', ?string $occurrenceDate = null): void
    {
        $events->delete(auth()->user(), Event::findOrFail($eventId), $scope, $occurrenceDate);

        $this->dispatch('events-changed');
        $this->dispatch('toast', message: __('events.messages.deleted'));
    }

    public function render(EventService $events)
    {
        $user = auth()->user();

        return view('livewire.calendar.index', [
            'results' => $events->search($user, $this->search),
            'canCreate' => $user->acceptedCalendars()->wherePivotIn('role', ['owner', 'editor'])->exists(),
        ])->title(__('menu.calendar'))->layoutData(['bare' => true]);
    }
}
