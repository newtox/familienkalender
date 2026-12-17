<?php

namespace App\Livewire\Auth;

use App\Models\PasswordResetRequest;
use App\Support\ResetCookie;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::guest')]
class ResetStatus extends Component
{
    public string $password = '';

    public string $password_confirmation = '';

    /**
     * Goes back to the request form if this browser has no open request.
     */
    public function mount()
    {
        if (! ResetCookie::current()) {
            ResetCookie::forget();

            return $this->redirectRoute('password.request', navigate: true);
        }
    }

    /**
     * Sets the new password once an admin has approved the request.
     * Logs the user out everywhere else and in here.
     */
    public function savePassword()
    {
        $resetRequest = ResetCookie::current();
        abort_unless($resetRequest?->isApproved(), 403);

        $this->validate(['password' => ['required', 'confirmed', Password::defaults()]]);

        $user = $resetRequest->user;
        $user->forceFill(['password' => $this->password, 'remember_token' => Str::random(60)])->save();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        PasswordResetRequest::where('user_id', $user->id)->delete();
        ResetCookie::forget();

        Auth::login($user);
        session()->regenerate();
        session()->flash('success', __('auth_pages.reset_done'));

        return $this->redirectRoute('home');
    }

    /**
     * Withdraws the request and forgets it in this browser.
     */
    public function cancel()
    {
        ResetCookie::current()?->delete();
        ResetCookie::forget();

        return $this->redirectRoute('login', navigate: true);
    }

    public function render()
    {
        $resetRequest = ResetCookie::current();

        return view('livewire.auth.reset-status', [
            'approved' => (bool) $resetRequest?->isApproved(),
            'email' => $resetRequest?->user->email,
            'expiresAt' => $resetRequest?->expires_at,
        ])->title(__('auth_pages.forgot_title'));
    }
}
