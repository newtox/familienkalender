<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::guest')]
class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    /**
     * Creates an account with its own calendar. The very first account becomes an approved admin,
     * all others have to wait for an admin's approval.
     */
    public function register()
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($data) {
            $isFirst = User::lockForUpdate()->count() === 0;

            $user = User::create([...$data, 'locale' => app()->getLocale()]);

            if ($isFirst) {
                $user->forceFill(['is_admin' => true, 'approved_at' => now()])->save();
            }

            $user->createPersonalCalendar();

            return $user;
        });

        if (! $user->isApproved()) {
            return $this->redirectRoute('pending', navigate: true);
        }

        Auth::login($user);
        session()->regenerate();

        return $this->redirectRoute('home', navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.register', ['firstUser' => User::count() === 0])
            ->title(__('auth_pages.register'));
    }
}
