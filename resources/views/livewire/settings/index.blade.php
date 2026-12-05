@php
    $accentColors = ['neutral' => 'linear-gradient(135deg, #1f1f1f 50%, #e3e3e3 50%)', 'blue' => '#2563eb', 'green' => '#059669', 'red' => '#e11d48', 'orange' => '#ea580c', 'purple' => '#7c3aed', 'pink' => '#db2777', 'teal' => '#0d9488'];
@endphp
<div class="space-y-4">
    <nav class="grid grid-cols-5 gap-1 rounded-2xl bg-white p-1 sm:flex sm:w-fit sm:rounded-full dark:bg-slate-900" aria-label="{{ __('settings.title') }}">
        @foreach ($tabs as $id => $icon)
            <a
                href="{{ route('settings', $id) }}"
                wire:navigate
                @class([
                    'flex min-w-0 flex-col items-center gap-1 rounded-xl px-1 py-2 text-[11px] font-medium transition sm:flex-row sm:gap-2 sm:rounded-full sm:px-4 sm:text-sm',
                    'bg-brand-600 text-brand-fg shadow-sm' => $tab === $id,
                    'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' => $tab !== $id,
                ])
            >
                <x-icon :name="$icon" :size="18" class="shrink-0" />
                <span class="max-w-full truncate sm:hidden">{{ Lang::has('settings.tabs_short.'.$id) ? __('settings.tabs_short.'.$id) : __('settings.tabs.'.$id) }}</span>
                <span class="hidden max-w-full truncate sm:inline">{{ __('settings.tabs.'.$id) }}</span>
            </a>
        @endforeach
    </nav>

    @if ($tab === 'account')
        <section class="card">
            <h2 class="mb-1 font-semibold">{{ __('settings.tabs.account') }}</h2>
            <p class="mb-4 text-sm text-slate-500">{{ __('settings.account_hint') }}</p>
            <form class="space-y-4" wire:submit="saveAccount">
                <div>
                    <label class="label" for="name">{{ __('common.name') }}</label>
                    <input id="name" wire:model="name" type="text" class="input" required autocomplete="name" />
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="email">{{ __('common.email') }}</label>
                    <input id="email" wire:model.live.debounce.400ms="email" type="email" class="input" required autocomplete="email" />
                    @error('email') <p class="error">{{ $message }}</p> @enderror
                </div>
                @if (mb_strtolower(trim($email)) !== $user->email)
                    <div>
                        <label class="label" for="account_password">{{ __('common.current_password') }}</label>
                        <input id="account_password" wire:model="account_password" type="password" class="input" required autocomplete="current-password" />
                        <p class="mt-1 text-xs text-slate-500">{{ __('settings.email_change_hint') }}</p>
                        @error('account_password') <p class="error">{{ $message }}</p> @enderror
                    </div>
                @endif
                <div class="flex justify-end">
                    <button type="submit" class="btn-primary" wire:loading.attr="disabled">{{ __('common.save') }}</button>
                </div>
            </form>
        </section>
        <section class="card">
            <h2 class="mb-1 font-semibold">{{ __('settings.person_color') }}</h2>
            <p class="mb-4 text-sm text-slate-500">{{ __('settings.person_color_hint') }}</p>
            <x-color-picker :colors="$colors" model="personColor" live :default-label="__('settings.person_color_none')" />
        </section>
    @elseif ($tab === 'password')
        <section class="card">
            <h2 class="mb-1 font-semibold">{{ __('settings.change_password') }}</h2>
            <p class="mb-4 text-sm text-slate-500">{{ __('settings.password_hint') }}</p>
            <form class="space-y-4" wire:submit="savePassword">
                <input type="text" value="{{ $user->email }}" autocomplete="username" class="hidden" readonly />
                <div>
                    <label class="label" for="current_password">{{ __('common.current_password') }}</label>
                    <input id="current_password" wire:model="current_password" type="password" class="input" required autocomplete="current-password" />
                    @error('current_password') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="new_password">{{ __('common.new_password') }}</label>
                    <input id="new_password" wire:model="password" type="password" class="input" required autocomplete="new-password" />
                    @error('password') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="password_confirmation">{{ __('common.confirm_password') }}</label>
                    <input id="password_confirmation" wire:model="password_confirmation" type="password" class="input" required autocomplete="new-password" />
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="btn-primary" wire:loading.attr="disabled">{{ __('settings.change_password') }}</button>
                </div>
            </form>
            <p class="mt-4 rounded-xl bg-slate-50 p-3 text-sm text-slate-500 dark:bg-slate-800/50">{{ __('settings.forgot_hint') }}</p>
        </section>
    @elseif ($tab === 'notifications')
        <section class="card" x-data="pushDevice({ publicKey: @js($vapidKey), failedText: @js(__('notifications.messages.failed')) })">
            <h2 class="mb-1 flex items-center gap-2 font-semibold"><x-icon name="bell" :size="18" /> {{ __('notifications.device_title') }}</h2>
            <p class="mb-4 text-sm text-slate-500">{{ __('notifications.device_hint') }}</p>
            <template x-if="!supported">
                <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">{{ __('notifications.status_unsupported') }}</p>
            </template>
            <template x-if="supported && permission === 'denied'">
                <p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">{{ __('notifications.status_denied') }}</p>
            </template>
            <div x-show="supported && permission !== 'denied'" class="space-y-3">
                <p class="flex items-center gap-2 text-sm font-medium">
                    <span class="size-2.5 rounded-full" :class="subscribed ? 'bg-emerald-500' : 'bg-slate-300 dark:bg-slate-600'"></span>
                    <span x-text="subscribed ? @js(__('notifications.status_on')) : @js(__('notifications.status_off'))"></span>
                </p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn-primary" x-show="!subscribed" :disabled="busy" @click="enable()"><x-icon name="bell" :size="16" /> {{ __('notifications.enable') }}</button>
                    <button type="button" class="btn-secondary" x-show="subscribed" :disabled="busy" wire:click="sendTest">{{ __('notifications.test') }}</button>
                    <button type="button" class="btn-ghost" x-show="subscribed" :disabled="busy" @click="disable()"><x-icon name="bellOff" :size="16" /> {{ __('notifications.disable') }}</button>
                </div>
                <p x-show="!standalone" class="text-xs text-slate-500">{{ __('notifications.install_hint') }}</p>
            </div>
        </section>

        <section class="card">
            <label class="flex cursor-pointer items-center justify-between gap-4">
                <span>
                    <span class="block font-semibold">{{ __('notifications.invitations') }}</span>
                    <span class="block text-sm text-slate-500">{{ __('notifications.invitations_hint') }}</span>
                </span>
                <span class="relative inline-flex shrink-0">
                            <input type="checkbox" class="peer sr-only" @checked($user->notify_invitations) wire:change="setInvitationNotifications($event.target.checked)" />
                            <span class="h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-brand-600 dark:bg-slate-600"></span>
                            <span class="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                        </span>
            </label>
        </section>

        <section class="card">
            <h2 class="mb-1 font-semibold">{{ __('notifications.calendars_title') }}</h2>
            <p class="mb-2 text-sm text-slate-500">{{ __('notifications.calendars_hint') }}</p>
            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($calendars as $calendar)
                    <li wire:key="notify-{{ $calendar->id }}" class="space-y-3 py-4">
                        <p class="flex items-center gap-2 font-medium">
                            <span class="size-3 rounded-full" style="background: {{ $calendar->pivot->color ?? $calendar->color }}"></span>
                            {{ $calendar->name }}
                        </p>
                        <label class="flex items-center justify-between gap-3 text-sm">
                            <span class="flex items-center gap-2 text-slate-600 dark:text-slate-300"><x-icon name="clock" :size="16" /> {{ __('notifications.reminder') }}</span>
                            <select class="input w-auto py-1.5 text-sm" wire:change="setCalendarNotification({{ $calendar->id }}, 'remind_minutes', $event.target.value)">
                                <option value="" @selected($calendar->pivot->remind_minutes === null)>{{ __('notifications.reminders.none') }}</option>
                                @foreach (\App\Models\EventReminder::OPTIONS as $minutes)
                                    <option value="{{ $minutes }}" @selected($calendar->pivot->remind_minutes === $minutes)>{{ __('notifications.reminders.options.'.$minutes) }}</option>
                                @endforeach
                            </select>
                        </label>
                        @foreach (['notify_created', 'notify_updated', 'notify_deleted'] as $field)
                            <label class="flex cursor-pointer items-center justify-between gap-3 text-sm">
                                <span class="text-slate-600 dark:text-slate-300">{{ __('notifications.'.$field) }}</span>
                                <span class="relative inline-flex shrink-0">
                            <input type="checkbox" class="peer sr-only" @checked($calendar->pivot->{$field}) wire:change="setCalendarNotification({{ $calendar->id }}, '{{ $field }}', $event.target.checked)" />
                            <span class="h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-brand-600 dark:bg-slate-600"></span>
                            <span class="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                        </span>
                            </label>
                        @endforeach
                    </li>
                @endforeach
            </ul>
            <p class="mt-2 text-xs text-slate-500">{{ __('notifications.reminders.all_day_hint') }}</p>
        </section>
    @elseif ($tab === 'language')
        <section class="card">
            <h2 class="mb-4 font-semibold">{{ __('common.language') }}</h2>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach (['de' => 'Deutsch', 'en' => 'English'] as $code => $label)
                    <button
                        type="button"
                        wire:click="setLocale('{{ $code }}')"
                        @class([
                            'flex items-center gap-3 rounded-2xl border-2 p-4 text-left transition',
                            'border-brand-600 bg-brand-50 dark:bg-brand-600/10' => $user->locale === $code,
                            'border-slate-200 hover:border-slate-300 dark:border-slate-700 dark:hover:border-slate-600' => $user->locale !== $code,
                        ])
                    >
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-bold uppercase dark:bg-slate-800">{{ $code }}</span>
                        <span class="min-w-0 flex-1 font-medium">{{ $label }}</span>
                        @if ($user->locale === $code)
                            <x-icon name="check" :size="20" class="shrink-0 text-brand-600" />
                        @endif
                    </button>
                @endforeach
            </div>
        </section>
    @elseif ($tab === 'appearance')
        <section class="card">
            <h2 class="mb-4 font-semibold">{{ __('settings.theme') }}</h2>
            <div class="grid grid-cols-3 gap-2 sm:gap-3">
                @foreach (\App\Models\User::THEMES as $theme)
                    <button
                        type="button"
                        wire:click="setAppearance('{{ $theme }}', null)"
                        @class([
                            'rounded-2xl border-2 p-2 text-center transition',
                            'border-brand-600' => $user->theme === $theme,
                            'border-slate-200 hover:border-slate-300 dark:border-slate-700' => $user->theme !== $theme,
                        ])
                    >
                        <span class="mb-2 flex h-16 overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                            @if ($theme !== 'dark')
                                <span class="flex flex-1 flex-col gap-1 bg-white p-1.5">
                                    <span class="h-1.5 w-2/3 rounded bg-slate-300"></span>
                                    <span class="h-2.5 w-full rounded bg-brand-500"></span>
                                    <span class="h-1.5 w-1/2 rounded bg-slate-200"></span>
                                </span>
                            @endif
                            @if ($theme !== 'light')
                                <span class="flex flex-1 flex-col gap-1 bg-slate-900 p-1.5">
                                    <span class="h-1.5 w-2/3 rounded bg-slate-600"></span>
                                    <span class="h-2.5 w-full rounded bg-brand-500"></span>
                                    <span class="h-1.5 w-1/2 rounded bg-slate-700"></span>
                                </span>
                            @endif
                        </span>
                        <span class="text-sm font-medium">{{ __('settings.themes.'.$theme) }}</span>
                    </button>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-slate-500">{{ __('settings.theme_hint') }}</p>
        </section>

        <section class="card">
            <h2 class="mb-1 font-semibold">{{ __('settings.accent') }}</h2>
            <p class="mb-4 text-sm text-slate-500">{{ __('settings.accent_hint') }}</p>
            <div class="flex flex-wrap gap-3">
                @foreach (\App\Models\User::ACCENTS as $accent)
                    <button
                        type="button"
                        wire:click="setAppearance(null, '{{ $accent }}')"
                        @class(['flex size-11 items-center justify-center rounded-full ring-offset-2 transition dark:ring-offset-slate-900', 'ring-2 ring-slate-400' => $user->accent === $accent])
                        style="background: {{ $accentColors[$accent] }}"
                        aria-label="{{ __('settings.accents.'.$accent) }}"
                        title="{{ __('settings.accents.'.$accent) }}"
                    >
                        @if ($user->accent === $accent)
                            <x-icon name="check" :size="20" class="text-white drop-shadow-[0_0_2px_rgba(0,0,0,0.8)]" />
                        @endif
                    </button>
                @endforeach
            </div>
        </section>
    @endif
</div>
