<?php

namespace App\Livewire\Settings;

use App\Http\Middleware\SetLocale;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Index extends Component
{
    public const TABS = ['account', 'password', 'language', 'appearance'];

    public string $tab = 'account';

    public string $name = '';

    public string $email = '';

    public string $account_password = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(?string $tab = null)
    {
        if ($tab !== null && ! in_array($tab, static::TABS, true)) {
            return $this->redirectRoute('settings', navigate: true);
        }

        $this->tab = $tab ?? 'account';
        $this->name = auth()->user()->name;
        $this->email = auth()->user()->email;
    }

    public function saveAccount(): void
    {
        $user = auth()->user();
        $this->email = mb_strtolower(trim($this->email));

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'account_password' => [Rule::requiredIf($this->email !== $user->email), 'nullable', 'current_password'],
        ], [], ['account_password' => __('common.current_password')]);

        $user->update(['name' => $this->name, 'email' => $this->email]);
        $this->reset('account_password');

        $this->dispatch('toast', message: __('settings.messages.account_saved'));
    }

    public function savePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        auth()->user()->update(['password' => $this->password]);
        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('toast', message: __('common.password_changed'));
    }

    public function setLocale(string $locale)
    {
        abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 422);

        auth()->user()->update(['locale' => $locale]);
        session()->put('locale', $locale);
        app()->setLocale($locale);
        session()->flash('success', __('settings.messages.language_changed'));

        return $this->redirectRoute('settings', ['tab' => 'language']);
    }

    public function setAppearance(?string $theme = null, ?string $accent = null): void
    {
        $user = auth()->user();
        $data = array_filter(['theme' => $theme, 'accent' => $accent]);

        validator($data, [
            'theme' => ['sometimes', Rule::in(User::THEMES)],
            'accent' => ['sometimes', Rule::in(User::ACCENTS)],
        ])->validate();

        $user->forceFill($data)->save();

        $this->dispatch('theme-changed', theme: $user->theme, accent: $user->accent);
    }

    public function render()
    {
        return view('livewire.settings.index', [
            'user' => auth()->user(),
            'tabs' => ['account' => 'user', 'password' => 'key', 'language' => 'globe', 'appearance' => 'eye'],
        ])->title(__('settings.title'));
    }
}
