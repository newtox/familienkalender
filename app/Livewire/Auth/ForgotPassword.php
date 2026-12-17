<?php

namespace App\Livewire\Auth;

use App\Models\PasswordResetRequest;
use App\Models\User;
use App\Support\ResetCookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::guest')]
class ForgotPassword extends Component
{
    public string $email = '';

    /**
     * Goes straight to the status page if this browser already has an open request.
     */
    public function mount()
    {
        if (ResetCookie::current()) {
            return $this->redirectRoute('password.status', navigate: true);
        }
    }

    /**
     * Creates a password reset request for an approved account. An admin has to approve it,
     * there is no email. The request is remembered in a cookie, which replaces any older request of the user.
     */
    public function send()
    {
        $this->validate(['email' => ['required', 'string', 'email']]);

        $key = 'password-request|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }
        RateLimiter::hit($key, 600);

        $user = User::approved()->where('email', Str::lower($this->email))->first();

        if (! $user) {
            throw ValidationException::withMessages(['email' => __('auth_pages.no_approved_account')]);
        }

        $token = Str::random(64);

        $resetRequest = DB::transaction(function () use ($user, $token) {
            PasswordResetRequest::where('user_id', $user->id)->delete();

            return PasswordResetRequest::create([
                'user_id' => $user->id,
                'token_hash' => hash('sha256', $token),
                'ip_address' => request()->ip(),
                'user_agent' => Str::limit((string) request()->userAgent(), 490, ''),
                'expires_at' => now()->addDays(PasswordResetRequest::REQUEST_DAYS),
            ]);
        });

        ResetCookie::store($resetRequest, $token);

        return $this->redirectRoute('password.status');
    }

    public function render()
    {
        return view('livewire.auth.forgot-password')->title(__('auth_pages.forgot_title'));
    }
}
