<?php

namespace App\Livewire\Settings;

use App\Http\Middleware\SetLocale;
use App\Models\EventReminder;
use App\Models\User;
use App\Services\Push\PushService;
use App\Services\Push\VapidKeys;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Index extends Component
{
    public const TABS = ['account', 'password', 'notifications', 'language', 'appearance'];

    public string $tab = 'account';

    public string $name = '';

    public string $email = '';

    public string $account_password = '';

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public ?string $personColor = null;

    public function mount(?string $tab = null)
    {
        if ($tab !== null && ! in_array($tab, static::TABS, true)) {
            return $this->redirectRoute('settings', navigate: true);
        }

        $this->tab = $tab ?? 'account';
        $this->name = auth()->user()->name;
        $this->email = auth()->user()->email;
        $this->personColor = auth()->user()->color;
    }

    public function updatedPersonColor(): void
    {
        $this->validate(['personColor' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/']]);

        auth()->user()->forceFill(['color' => $this->personColor ? strtolower($this->personColor) : null])->save();

        $this->dispatch('toast', message: __('settings.messages.color_saved'));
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

    public function saveSubscription(array $subscription, ?string $userAgent = null): void
    {
        $data = validator($subscription, [
            'endpoint' => ['required', 'url', 'starts_with:https://', 'max:2000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
        ])->validate();

        auth()->user()->pushSubscriptions()->updateOrCreate(
            ['endpoint_hash' => hash('sha256', $data['endpoint'])],
            [
                'endpoint' => $data['endpoint'],
                'public_key' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => 'aes128gcm',
                'user_agent' => Str::limit((string) $userAgent, 490, ''),
            ],
        );

        $this->dispatch('toast', message: __('notifications.messages.enabled'));
    }

    public function removeSubscription(string $endpoint): void
    {
        auth()->user()->pushSubscriptions()->where('endpoint_hash', hash('sha256', $endpoint))->delete();

        $this->dispatch('toast', message: __('notifications.messages.disabled'));
    }

    public function sendTest(PushService $push): void
    {
        $user = auth()->user()->load('pushSubscriptions');
        $sent = $push->send($user, [
            'title' => __('push.test_title'),
            'body' => __('push.test_body'),
            'tag' => 'test',
        ]);

        $this->dispatch('toast', message: $sent ? __('notifications.messages.test_sent') : __('notifications.messages.test_failed'), type: $sent ? 'success' : 'error');
    }

    public function setInvitationNotifications(bool $enabled): void
    {
        auth()->user()->forceFill(['notify_invitations' => $enabled])->save();
    }

    public function setCalendarNotification(int $calendarId, string $field, mixed $value): void
    {
        abort_unless(in_array($field, ['remind_minutes', 'notify_created', 'notify_updated', 'notify_deleted'], true), 422);

        $calendar = auth()->user()->acceptedCalendars()->findOrFail($calendarId);

        if ($field === 'remind_minutes') {
            $value = $value === '' || $value === null ? null : (int) $value;
            abort_unless($value === null || in_array($value, EventReminder::OPTIONS, true), 422);
        } else {
            $value = (bool) $value;
        }

        auth()->user()->calendars()->updateExistingPivot($calendar->id, [$field => $value]);
    }

    public function render()
    {
        return view('livewire.settings.index', [
            'user' => auth()->user(),
            'colors' => \App\Models\Calendar::COLORS,
            'tabs' => ['account' => 'user', 'password' => 'key', 'notifications' => 'bell', 'language' => 'globe', 'appearance' => 'eye'],
            'calendars' => $this->tab === 'notifications' ? auth()->user()->acceptedCalendars()->orderBy('name')->get() : collect(),
            'vapidKey' => $this->tab === 'notifications' ? app(VapidKeys::class)->publicKey() : null,
        ])->title(__('settings.title'));
    }
}
