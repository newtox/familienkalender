<div class="flex min-h-full flex-col gap-4 p-3" x-data="{ creating: $wire.entangle('creating') }">
    <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3 px-2 pt-1 lg:hidden">
        <x-app-logo class="size-9" />
        <span class="text-xl tracking-tight">{{ config('app.name') }}</span>
    </a>

    @if (request()->routeIs('home'))
        <button type="button" class="flex h-14 w-fit items-center gap-3 rounded-2xl bg-white pr-6 pl-4 text-sm font-medium shadow-md ring-1 ring-slate-200/70 transition hover:bg-slate-100 hover:shadow-lg dark:bg-slate-800 dark:ring-0 dark:hover:bg-slate-700" @click="$dispatch('close-drawer'); $dispatch('new-event')">
            <x-icon name="plus" :size="24" /> {{ __('menu.create') }}
        </button>
    @else
        <a href="{{ route('home', ['new' => 1]) }}" wire:navigate class="flex h-14 w-fit items-center gap-3 rounded-2xl bg-white pr-6 pl-4 text-sm font-medium shadow-md ring-1 ring-slate-200/70 transition hover:bg-slate-100 hover:shadow-lg dark:bg-slate-800 dark:ring-0 dark:hover:bg-slate-700">
            <x-icon name="plus" :size="24" /> {{ __('menu.create') }}
        </a>
    @endif

    <div wire:ignore x-data="miniCalendar({ locale: @js(app()->getLocale() === 'en' ? 'en-GB' : 'de-DE'), homeUrl: @js(route('home')), onHome: @js(request()->routeIs('home')) })" @calendar-dates.window="follow($event.detail)" class="px-1">
        <div class="mb-1 flex items-center justify-between pl-2">
            <span class="text-sm font-medium capitalize" x-text="title"></span>
            <div class="flex">
                <button type="button" class="icon-btn size-8" aria-label="{{ __('calendar.previous') }}" @click="shift(-1)"><x-icon name="left" :size="18" /></button>
                <button type="button" class="icon-btn size-8" aria-label="{{ __('calendar.next') }}" @click="shift(1)"><x-icon name="right" :size="18" /></button>
            </div>
        </div>
        <div class="grid grid-cols-7 text-center text-[11px]">
            <template x-for="(day, i) in weekdays" :key="i">
                <span class="py-1 font-medium text-slate-500" x-text="day"></span>
            </template>
            <template x-for="day in days" :key="day.key">
                <button
                    type="button"
                    class="mx-auto flex size-7 items-center justify-center rounded-full text-xs transition"
                    :class="day.today ? 'bg-brand-600 font-semibold text-brand-fg' : (day.inRange ? 'bg-slate-200 dark:bg-slate-700' : 'hover:bg-slate-200 dark:hover:bg-slate-800') + (day.outside ? ' text-slate-400 dark:text-slate-500' : '')"
                    x-text="day.label"
                    @click="pick(day.key)"
                ></button>
            </template>
        </div>
    </div>

    @if ($invitations->isNotEmpty())
        <section class="rounded-3xl border border-amber-200 bg-amber-50 p-3 dark:border-amber-500/30 dark:bg-amber-500/10">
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

    @php
        $groups = [
            'mine' => [__('menu.my_calendars'), $calendars->filter(fn ($c) => $c->pivot->role === 'owner')],
            'shared' => [__('menu.other_calendars'), $calendars->filter(fn ($c) => $c->pivot->role !== 'owner')],
        ];
    @endphp
    @foreach ($groups as $key => [$label, $items])
        @continue($key === 'shared' && $items->isEmpty())
        <section x-data="{ open: true }" wire:key="group-{{ $key }}">
            <div class="flex items-center gap-1 pl-3">
                <button type="button" class="flex min-w-0 flex-1 items-center justify-between py-2 text-left text-sm font-medium" @click="open = !open">
                    {{ $label }}
                    <x-icon name="chevronDown" :size="18" class="transition" ::class="open ? 'rotate-180' : ''" />
                </button>
                @if ($key === 'mine')
                    <button type="button" class="icon-btn size-8" aria-label="{{ __('menu.new_calendar') }}" title="{{ __('menu.new_calendar') }}" @click="creating = true; $dispatch('close-drawer')">
                        <x-icon name="plus" :size="18" />
                    </button>
                @endif
            </div>
            <ul x-show="open" x-collapse class="space-y-px">
                @foreach ($items as $calendar)
                    @php($color = $calendar->pivot->color ?? $calendar->color)
                    <li wire:key="calendar-{{ $calendar->id }}" class="group flex items-center rounded-full hover:bg-slate-200/60 dark:hover:bg-slate-800">
                        <button type="button" class="flex min-w-0 flex-1 items-center gap-3 py-1.5 pr-1 pl-3 text-left" wire:click="toggle({{ $calendar->id }})">
                            <span class="flex size-[18px] shrink-0 items-center justify-center rounded-[3px] border-2" style="border-color: {{ $color }}; background: {{ $calendar->pivot->visible ? $color : 'transparent' }}">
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
                        <a href="{{ route('calendars.show', $calendar) }}" wire:navigate class="icon-btn size-8 shrink-0 opacity-100 lg:opacity-0 lg:group-hover:opacity-100 lg:focus:opacity-100" aria-label="{{ __('menu.calendar_settings') }}">
                            <x-icon name="settings" :size="16" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    <nav class="mt-auto space-y-px border-t border-slate-200 pt-3 dark:border-slate-800">
        @if (! request()->routeIs('home'))
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3 rounded-full px-3 py-2 text-sm hover:bg-slate-200/60 dark:hover:bg-slate-800">
                <x-icon name="calendar" :size="18" /> {{ __('menu.calendar') }}
            </a>
        @endif
        @if (auth()->user()->is_admin && Route::has('admin.users'))
            <a href="{{ route('admin.users') }}" wire:navigate class="flex items-center gap-3 rounded-full px-3 py-2 text-sm hover:bg-slate-200/60 dark:hover:bg-slate-800">
                <x-icon name="shield" :size="18" />
                <span class="flex-1">{{ __('menu.users') }}</span>
                @if ($pendingCount)
                    <span class="rounded-full bg-red-500 px-2 py-0.5 text-xs font-bold text-white">{{ $pendingCount }}</span>
                @endif
            </a>
        @endif
        @if (Route::has('settings'))
            <a href="{{ route('settings') }}" wire:navigate class="flex items-center gap-3 rounded-full px-3 py-2 text-sm hover:bg-slate-200/60 dark:hover:bg-slate-800">
                <x-icon name="settings" :size="18" /> {{ __('menu.settings') }}
            </a>
        @endif
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-full px-3 py-2 text-sm hover:bg-slate-200/60 dark:hover:bg-slate-800">
                <x-icon name="logout" :size="18" /> {{ __('menu.sign_out') }}
            </button>
        </form>
        <div class="flex items-center gap-3 px-3 pt-3 text-xs text-slate-500">
            <span @class(["flex size-7 shrink-0 items-center justify-center rounded-full font-semibold", "bg-brand-600 text-brand-fg" => ! auth()->user()->color, "text-white" => auth()->user()->color]) @if (auth()->user()->color) style="background: {{ auth()->user()->color }}" @endif>{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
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
            <div>
                <label class="label" for="new-calendar-file-{{ $this->getId() }}">{{ __('calendars.import_file') }}</label>
                <input id="new-calendar-file-{{ $this->getId() }}" type="file" wire:model="importFile" accept=".ics,text/calendar" class="w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-medium dark:file:bg-slate-800 dark:file:text-slate-200" />
                @error('importFile') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end gap-3">
                <button type="button" class="btn-ghost" @click="creating = false">{{ __('common.cancel') }}</button>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="importFile,createCalendar">{{ __('common.create') }}</button>
            </div>
        </form>
    </x-sheet>
</div>
