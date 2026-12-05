<?php

namespace App\Livewire\Calendar;

use Livewire\Component;

class Index extends Component
{
    public function render()
    {
        return view('livewire.calendar.index')->title(__('menu.calendar'));
    }
}
