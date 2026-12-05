<?php

namespace App\Livewire\Auth;

use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::guest')]
class Pending extends Component
{
    public function render()
    {
        return view('livewire.auth.pending')->title(__('auth_pages.waiting_title'));
    }
}
