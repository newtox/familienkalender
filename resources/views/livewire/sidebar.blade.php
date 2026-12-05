<div class="flex min-h-full flex-col gap-6 p-4" x-data="{ creating: $wire.entangle('creating') }">
    <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3 px-1">
        <x-app-logo class="size-9" />
        <span class="text-lg font-bold tracking-tight">{{ config('app.name') }}</span>
    </a>

    @if ($invitations->isNotEmpty())
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-3 dark:border-amber-500/30 dark:bg-amber-500/10">
            <h3 class="mb-2 flex items-center gap-2 text-sm font-semibold text-amber-800 dark:text-amber-200">
                <x-icon name="mail" :size="16" /> {{ __('menu.invitations') }}
            </h3>
            @foreach ($invitations as $invitation)
                <div class="mb-2 last:mb-0" wire:key="invitation-{{ $invitation['id'] }}">
                    <p class="text-sm">
                        <span class="mr-1 inline-block size-2.5 rounded-full" style="background: {{ $invitation['color'] }}"></span>
                        <strong>{{ $invitation['name'] }}</strong>
                    </p>
                    <p class="text-xs text-slate-600 dark:text-slate-400">
                        {{ __('menu.invited_you', ['name' => $invitation['invited_by'], 'role' => __('calendars.roles.'.$invitation['role'])]) }}
                    </p>
                    <div class="mt-2 flex gap-2">
                        <button type="button" class="btn-primary px-3 py-1.5 text-xs" wire:click="accept({{ $invitation['id'] }})">{{ __('common.accept') }}</button>
                        <button type="button" class="btn-secondary px-3 py-1.5 text-xs" wire:click="decline({{ $invitation['id'] }})">{{ __('common.decline') }}</button>
                    </div>
                </div>
            @endforeach
        </section>
    @endif

    <section>
        <div class="mb-1 flex items-center justify-between px-1">
            <h3 class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ __('menu.my_calendars') }}</h3>
            <button type="button" class="icon-btn size-8" aria-label="{{ __('menu.new_calendar') }}" title="{{ __('menu.new_calendar') }}" @click="creating = true; $dispatch('close-drawer')">
                <x-icon name="plus" :size="18" />
            </button>
        </div>
        <ul class="space-y-0.5">
            @foreach ($calendars as $calendar)
                @php($color = $calendar->pivot->color ?? $calendar->color)
                <li wire:key="calendar-{{ $calendar->id }}" class="group flex items-center rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800">
                    <button type="button" class="flex min-w-0 flex-1 items-center gap-3 px-2 py-2 text-left" wire:click="toggle({{ $calendar->id }})">
                        <span class="flex size-5 shrink-0 items-center justify-center rounded-md border-2" style="border-color: {{ $color }}; background: {{ $calendar->pivot->visible ? $color : 'transparent' }}">
                            @if ($calendar->pivot->visible)
                                <x-icon name="check" :size="14" class="text-white" />
                            @endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm">{{ $calendar->name }}</span>
                            @if ($calendar->pivot->role !== 'owner')
                                <span class="block truncate text-xs text-slate-500">{{ $calendar->owner->name }} · {{ __('calendars.roles.'.$calendar->pivot->role) }}</span>
                            @endif
                        </span>
                    </button>
                    <a href="{{ route('calendars.show', $calendar) }}" wire:navigate class="icon-btn size-9 shrink-0 opacity-60 group-hover:opacity-100" aria-label="{{ __('menu.calendar_settings') }}">
                        <x-icon name="settings" :size="17" />
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    <nav class="mt-auto space-y-0.5 border-t border-slate-200 pt-4 dark:border-slate-800">
        @if (! request()->routeIs('home'))
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
                <x-icon name="calendar" :size="18" /> {{ __('menu.calendar') }}
            </a>
        @endif
        @if (auth()->user()->is_admin && Route::has('admin.users'))
            <a href="{{ route('admin.users') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
                <x-icon name="shield" :size="18" />
                <span class="flex-1">{{ __('menu.users') }}</span>
                @if ($pendingCount)
                    <span class="rounded-full bg-red-500 px-2 py-0.5 text-xs font-bold text-white">{{ $pendingCount }}</span>
                @endif
            </a>
        @endif
        @if (Route::has('settings'))
            <a href="{{ route('settings') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
                <x-icon name="settings" :size="18" /> {{ __('menu.settings') }}
            </a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
                <x-icon name="logout" :size="18" /> {{ __('menu.sign_out') }}
            </button>
        </form>
        <div class="flex items-center gap-3 px-3 pt-3 text-xs text-slate-500">
            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand-100 font-semibold text-brand-700 dark:bg-brand-600/20 dark:text-brand-100">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="min-w-0">
                <span class="block truncate font-medium text-slate-700 dark:text-slate-200">{{ auth()->user()->name }}</span>
                <span class="block truncate">{{ auth()->user()->email }}</span>
            </span>
        </div>
    </nav>

    <x-sheet show="creating" close="creating = false" :title="__('menu.new_calendar')">
        <form class="space-y-4" wire:submit="createCalendar">
            <div>
                <label class="label">{{ __('common.name') }}</label>
                <input wire:model="name" type="text" class="input" maxlength="60" required placeholder="{{ __('calendar.name_placeholder') }}" />
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <span class="label">{{ __('common.color') }}</span>
                <x-color-picker :colors="$colors" model="color" />
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-ghost" @click="creating = false">{{ __('common.cancel') }}</button>
                <button type="submit" class="btn-primary">{{ __('common.create') }}</button>
            </div>
        </form>
    </x-sheet>
</div>
