@php
    $strings = [
        'allDay' => __('calendar.all_day'),
        'noEvents' => __('calendar.no_events'),
        'moveFailed' => __('calendar.move_failed'),
        'untilDate' => __('events.until_date'),
        'frequencies' => __('events.frequencies'),
        'everyN' => __('events.every_n'),
    ];
    $views = [
        'dayGridMonth' => __('calendar.views.month'),
        'timeGridWeek' => __('calendar.views.week'),
        'timeGridDay' => __('calendar.views.day'),
        'listAgenda' => __('calendar.views.agenda'),
    ];
@endphp
<div
    class="flex h-full min-h-0 flex-col"
    x-data="calendar({ locale: @js(app()->getLocale()), strings: @js($strings), routes: { events: @js(route('events.index')), move: @js(route('events.move', '__ID__')) } })"
    @events-changed.window="refetch()"
    @calendar-goto.window="goto($event.detail.date)"
    @new-event.window="openForm({ start: defaultStart() })"
    @calendars-changed.window="refetch()"
>
    <x-topbar>
        <button type="button" class="btn-secondary hidden px-5 py-2 sm:inline-flex" @click="calendar.today()">{{ __('calendar.today') }}</button>
        <div class="hidden items-center sm:flex">
            <button type="button" class="icon-btn" aria-label="{{ __('calendar.previous') }}" @click="calendar.prev()"><x-icon name="left" /></button>
            <button type="button" class="icon-btn" aria-label="{{ __('calendar.next') }}" @click="calendar.next()"><x-icon name="right" /></button>
        </div>
        <h1 class="min-w-0 flex-1 truncate px-1 text-lg font-normal capitalize sm:text-[1.375rem]" x-text="title"></h1>
        <button type="button" class="icon-btn sm:hidden" aria-label="{{ __('calendar.today') }}" @click="calendar.today()"><x-icon name="today" /></button>
        <div x-data="{ searching: false }" @close-search.window="searching = false">
            <button type="button" class="icon-btn" aria-label="{{ __('common.search') }}" @click="searching = true; $wire.set('search', '')"><x-icon name="search" /></button>
            <x-sheet show="searching" close="searching = false" :title="__('calendar.search_title')">
                <div class="relative mb-3">
                    <x-icon name="search" :size="18" class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-slate-400" />
                    <input wire:model.live.debounce.300ms="search" type="search" class="input pl-10" placeholder="{{ __('calendar.search_placeholder') }}" x-init="$watch('searching', v => v && $nextTick(() => $el.focus()))" />
                </div>
                @if (mb_strlen(trim($search)) >= 2 && empty($results))
                    <p class="py-6 text-center text-sm text-slate-500">{{ __('common.nothing_found') }}</p>
                @endif
                <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach ($results as $result)
                        <li wire:key="result-{{ $result['id'] }}">
                            <button type="button" class="flex w-full items-start gap-3 py-3 text-left" @click="showResult(@js($result))">
                                <span class="mt-1.5 size-2.5 shrink-0 rounded-full" style="background: {{ $result['color'] }}"></span>
                                <span class="min-w-0">
                                    <span class="block truncate font-medium">{{ $result['title'] }}</span>
                                    <span class="block truncate text-xs text-slate-500">
                                        <span x-text="resultDate(@js($result))"></span>@if ($result['extendedProps']['location_name']) · {{ $result['extendedProps']['location_name'] }}@endif
                                    </span>
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </x-sheet>
        </div>
        <div class="relative">
            <button type="button" class="btn-ghost gap-1 px-3 py-2 sm:border sm:border-slate-300 sm:dark:border-slate-600" @click="viewMenu = !viewMenu">
                <span x-text="@js($views)[currentView] ?? ''"></span>
                <x-icon name="chevronDown" :size="16" />
            </button>
            <div x-show="viewMenu" x-cloak class="fixed inset-0 z-30" @click="viewMenu = false"></div>
            <div x-show="viewMenu" x-cloak x-transition class="absolute right-0 z-40 mt-1 w-44 overflow-hidden rounded-xl bg-white py-2 shadow-xl ring-1 ring-slate-200 dark:bg-slate-800 dark:ring-slate-700">
                @foreach ($views as $id => $label)
                    <button type="button" class="block w-full px-4 py-2.5 text-left text-sm hover:bg-slate-100 dark:hover:bg-slate-700" :class="{ 'bg-slate-100 font-medium dark:bg-slate-700': currentView === '{{ $id }}' }" @click="changeView('{{ $id }}')">{{ $label }}</button>
                @endforeach
            </div>
        </div>
        <a href="{{ route('settings') }}" wire:navigate class="icon-btn hidden sm:inline-flex" aria-label="{{ __('menu.settings') }}"><x-icon name="settings" /></a>
        <a href="{{ route('settings') }}" wire:navigate class="ml-1 hidden size-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold lg:flex {{ auth()->user()->color ? 'text-white' : 'bg-brand-600 text-brand-fg' }}" @if (auth()->user()->color) style="background: {{ auth()->user()->color }}" @endif title="{{ auth()->user()->name }}">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</a>
    </x-topbar>

    <div class="flex min-h-0 flex-1">
        <x-desktop-sidebar />
        <div class="relative min-w-0 flex-1 lg:pr-3 lg:pb-3">
            <div class="h-full overflow-hidden bg-white p-1 sm:p-2 lg:rounded-3xl dark:bg-slate-950" wire:ignore @touchstart.passive="onTouchStart($event)" @touchend.passive="onTouchEnd($event)">
                <div x-ref="calendar" class="h-full"></div>
            </div>
        </div>
    </div>


    @if ($canCreate)
        <button
            type="button"
            class="fixed right-5 bottom-[max(1.25rem,env(safe-area-inset-bottom))] z-30 flex size-15 items-center justify-center rounded-2xl bg-white text-slate-800 shadow-lg ring-1 ring-slate-200 transition hover:bg-slate-50 active:scale-95 sm:right-8 sm:bottom-8 lg:hidden dark:bg-slate-800 dark:text-slate-100 dark:ring-slate-700 dark:hover:bg-slate-700"
            aria-label="{{ __('calendar.new_event') }}"
            @click="openForm({ start: defaultStart() })"
        >
            <x-icon name="plus" :size="28" />
        </button>
    @endif

    <x-sheet show="detail" close="detail = null" title="">
        <template x-if="detail">
            <div class="space-y-4">
                <div class="flex items-start gap-3">
                    <span class="mt-2 size-3.5 shrink-0 rounded" :style="{ background: detail.color }"></span>
                    <div class="min-w-0">
                        <h3 class="text-xl leading-snug font-semibold break-words" x-text="detail.title"></h3>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300" x-text="whenText()"></p>
                        <p class="mt-0.5 flex items-center gap-1 text-sm text-slate-500" x-show="repeatText()"><x-icon name="repeat" :size="14" /> <span x-text="repeatText()"></span></p>
                    </div>
                </div>

                <template x-if="detail.location_name">
                    <div class="space-y-2" x-data="{ get place() { return { name: detail.location_name, address: detail.location_address, placeId: detail.location_place_id, lat: detail.location_lat, lng: detail.location_lng } }, apiKey: @js(config('services.google_maps.key')) }">
                        <a :href="maps.searchUrl(place)" target="_blank" rel="noopener" class="flex items-start gap-3 rounded-xl p-1 hover:bg-slate-50 dark:hover:bg-slate-800">
                            <x-icon name="pin" :size="18" class="mt-0.5 shrink-0 text-slate-500" />
                            <span class="min-w-0 text-sm">
                                <span class="block font-medium" x-text="detail.location_name"></span>
                                <span class="block text-slate-500" x-show="detail.location_address && detail.location_address !== detail.location_name" x-text="detail.location_address"></span>
                            </span>
                        </a>
                        <template x-if="apiKey && (place.placeId || place.lat != null)">
                            <iframe :src="maps.embedUrl(apiKey, place, @js(app()->getLocale()))" class="h-44 w-full rounded-2xl border-0 bg-slate-100 dark:bg-slate-800" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen :title="detail.location_name"></iframe>
                        </template>
                        <div class="grid grid-cols-2 gap-2">
                            <a :href="maps.directionsUrl(place)" target="_blank" rel="noopener" class="btn-primary"><x-icon name="route" :size="16" /> {{ __('events.directions') }}</a>
                            <a :href="maps.searchUrl(place)" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="external" :size="16" /> Google Maps</a>
                        </div>
                    </div>
                </template>

                <template x-if="detail.description">
                    <div class="flex items-start gap-3">
                        <x-icon name="text" :size="18" class="mt-0.5 shrink-0 text-slate-500" />
                        <p class="min-w-0 text-sm whitespace-pre-wrap break-words" x-html="descriptionHtml()"></p>
                    </div>
                </template>

                <div class="flex items-center gap-3 text-sm text-slate-500">
                    <x-icon name="calendar" :size="18" class="shrink-0" />
                    <span>
                        <span x-text="detail.calendar_name"></span><template x-if="detail.created_by"><span> · <span class="inline-block size-2 rounded-full align-middle" x-show="detail.created_by_color" :style="{ background: detail.created_by_color }"></span> <span x-text="@js(__('events.created_by')).replace(':name', detail.created_by)"></span></span></template>
                    </span>
                </div>

                <div class="flex items-center gap-3 text-sm" x-show="reminder">
                    <x-icon name="bell" :size="18" class="shrink-0 text-slate-500" />
                    <select class="input py-1.5 text-sm" :value="reminder?.value" @change="saveReminder($event.target.value)" aria-label="{{ __('notifications.reminder') }}">
                        <option value="default" x-text="@js(__('notifications.reminders.default')).replace(':value', reminder?.default ?? '')"></option>
                        <option value="none">{{ __('notifications.reminders.none') }}</option>
                        @foreach (\App\Models\EventReminder::OPTIONS as $minutes)
                            <option value="{{ $minutes }}">{{ __('notifications.reminders.options.'.$minutes) }}</option>
                        @endforeach
                    </select>
                </div>

                <template x-if="detail.can_edit">
                    <div>
                        <div x-show="confirming" class="rounded-2xl border border-red-200 bg-red-50 p-3 dark:border-red-500/30 dark:bg-red-500/10">
                            <p class="mb-2 text-sm font-medium" x-text="detail.repeat !== 'none' ? @js(__('events.delete_recurring')) : @js(__('events.delete_confirm'))"></p>
                            <div class="flex flex-wrap gap-2">
                                <template x-if="detail.repeat !== 'none'">
                                    <div class="contents">
                                        <button type="button" class="btn-secondary" @click="deleteDetail('single')">{{ __('events.only_this') }}</button>
                                        <button type="button" class="btn-secondary" @click="deleteDetail('following')">{{ __('events.this_and_following') }}</button>
                                        <button type="button" class="btn-danger" @click="deleteDetail('all')">{{ __('events.all_events') }}</button>
                                    </div>
                                </template>
                                <template x-if="detail.repeat === 'none'">
                                    <button type="button" class="btn-danger" @click="deleteDetail('all')">{{ __('common.delete') }}</button>
                                </template>
                                <button type="button" class="btn-ghost" @click="confirming = false">{{ __('common.cancel') }}</button>
                            </div>
                        </div>
                        <div x-show="!confirming" class="flex gap-2 pt-1">
                            <button type="button" class="btn-secondary flex-1" @click="confirming = true"><x-icon name="trash" :size="16" /> {{ __('common.delete') }}</button>
                            <button type="button" class="btn-primary flex-1" @click="editDetail()"><x-icon name="edit" :size="16" /> {{ __('common.edit') }}</button>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </x-sheet>

    <livewire:calendar.event-form />
</div>
