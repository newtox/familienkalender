<?php

namespace App\Livewire\Admin;

use App\Models\Calendar;
use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Users extends Component
{
    public bool $editing = false;

    public ?int $userId = null;

    public string $name = '';

    public string $email = '';

    public ?string $color = null;

    public string $locale = 'de';

    public bool $isAdmin = false;

    public string $password = '';

    public function boot(): void
    {
        abort_unless(auth()->user()?->is_admin, 403);
    }

    public function approve(int $userId): void
    {
        $user = User::pending()->findOrFail($userId);
        $user->forceFill(['approved_at' => now()])->save();

        $this->dispatch('toast', message: __('admin.messages.approved', ['name' => $user->name]));
    }

    public function approveReset(int $resetId): void
    {
        $reset = PasswordResetRequest::active()->with('user')->findOrFail($resetId);
        $reset->approve(auth()->user());

        $this->dispatch('toast', message: __('admin.messages.reset_approved', ['name' => $reset->user->name]));
    }

    public function declineReset(int $resetId): void
    {
        PasswordResetRequest::findOrFail($resetId)->delete();

        $this->dispatch('toast', message: __('admin.messages.request_declined'));
    }

    public function edit(int $userId): void
    {
        $user = User::approved()->findOrFail($userId);

        $this->resetErrorBag();
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->color = $user->color;
        $this->locale = $user->locale ?? config('app.locale');
        $this->isAdmin = (bool) $user->is_admin;
        $this->password = '';
        $this->editing = true;
    }

    public function save(): void
    {
        $user = User::approved()->findOrFail($this->userId);
        $this->email = mb_strtolower(trim($this->email));

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'locale' => ['required', Rule::in(['de', 'en'])],
            'isAdmin' => ['boolean'],
            'password' => ['nullable', Password::defaults()],
        ]);

        $user->forceFill([
            'name' => $this->name,
            'email' => $this->email,
            'color' => $this->color ? strtolower($this->color) : null,
            'locale' => $this->locale,
            'is_admin' => $user->id === auth()->id() ? true : $this->isAdmin,
        ]);

        if ($this->password !== '') {
            $user->forceFill(['password' => $this->password, 'remember_token' => null]);
        }

        $user->save();

        $this->editing = false;
        $this->dispatch('calendars-changed');
        $this->dispatch('toast', message: __('common.saved'));
    }

    public function delete(int $userId): void
    {
        if ($userId === auth()->id()) {
            $this->dispatch('toast', message: __('admin.messages.cannot_delete_self'), type: 'error');

            return;
        }

        User::findOrFail($userId)->delete();

        $this->editing = false;
        $this->dispatch('calendars-changed');
        $this->dispatch('toast', message: __('admin.messages.user_deleted'));
    }

    public function render()
    {
        return view('livewire.admin.users', [
            'pending' => User::pending()->orderBy('created_at')->get(),
            'users' => User::approved()->orderBy('name')->get(),
            'resets' => PasswordResetRequest::active()->with('user:id,name,email')->orderBy('created_at')->get(),
            'colors' => Calendar::COLORS,
        ])->title(__('menu.users'));
    }
}
