<?php

namespace App\Livewire\Admin;

use App\Models\PasswordResetRequest;
use App\Models\User;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Users extends Component
{
    public bool $settingPassword = false;

    public ?int $passwordUserId = null;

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

    public function toggleAdmin(int $userId): void
    {
        if ($userId === auth()->id()) {
            $this->dispatch('toast', message: __('admin.messages.cannot_remove_own_admin'), type: 'error');

            return;
        }

        $user = User::findOrFail($userId);
        $user->forceFill(['is_admin' => ! $user->is_admin])->save();

        $this->dispatch('toast', message: __('common.saved'));
    }

    public function openPassword(int $userId): void
    {
        $this->resetErrorBag();
        $this->reset('password');
        $this->passwordUserId = $userId;
        $this->settingPassword = true;
    }

    public function savePassword(): void
    {
        $this->validate(['password' => ['required', Password::defaults()]]);

        User::findOrFail($this->passwordUserId)
            ->forceFill(['password' => $this->password, 'remember_token' => null])
            ->save();

        $this->reset('password', 'settingPassword', 'passwordUserId');
        $this->dispatch('toast', message: __('common.password_changed'));
    }

    public function delete(int $userId): void
    {
        if ($userId === auth()->id()) {
            $this->dispatch('toast', message: __('admin.messages.cannot_delete_self'), type: 'error');

            return;
        }

        User::findOrFail($userId)->delete();

        $this->dispatch('calendars-changed');
        $this->dispatch('toast', message: __('admin.messages.user_deleted'));
    }

    public function render()
    {
        return view('livewire.admin.users', [
            'pending' => User::pending()->orderBy('created_at')->get(),
            'users' => User::approved()->orderBy('name')->get(),
            'resets' => PasswordResetRequest::active()->with('user:id,name,email')->orderBy('created_at')->get(),
            'passwordUser' => $this->passwordUserId ? User::find($this->passwordUserId) : null,
        ])->title(__('menu.users'));
    }
}
