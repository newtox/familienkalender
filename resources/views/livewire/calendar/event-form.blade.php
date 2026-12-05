<div x-data="{ open: $wire.entangle('open') }">
    <x-sheet show="open" close="open = false" :title="$eventId ? __('calendar.edit_event') : __('calendar.new_event')">
        <form class="space-y-4" wire:submit="save">
            <div>
                <input
                    wire:model="title"
                    type="text"
                    class="w-full border-0 border-b-2 border-slate-200 bg-transparent px-0 py-2 text-xl font-medium outline-none placeholder:text-slate-400 focus:border-brand-600 focus:ring-0 dark:border-slate-700"
                    placeholder="{{ __('events.add_title') }}"
                    maxlength="200"
                    required
                />
                @error('title') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div class="flex items-center gap-3">
                <span class="size-4 shrink-0 rounded-full" style="background: {{ $calendars->firstWhere('id', $calendar_id)?->color ?? '#94a3b8' }}"></span>
                <select wire:model.live="calendar_id" class="input" required>
                    @foreach ($calendars as $calendar)
                        <option value="{{ $calendar->id }}">{{ $calendar->name }}</option>
                    @endforeach
                </select>
            </div>
            @error('calendar_id') <p class="error">{{ $message }}</p> @enderror

            <div>
                <p class="label flex items-center gap-2"><x-icon name="palette" :size="16" class="text-slate-500" /> {{ __('events.color') }}</p>
                <x-color-picker :colors="$colors" model="color" :default-label="__('events.color_auto')" :default-color="$calendars->firstWhere('id', $calendar_id)?->auto_color" />
                @error('color') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-2xl bg-slate-50 p-3 dark:bg-slate-800/50">
                <label class="mb-3 flex cursor-pointer items-center justify-between">
                    <span class="flex items-center gap-2 text-sm font-medium"><x-icon name="clock" :size="18" class="text-slate-500" /> {{ __('events.all_day') }}</span>
                    <span class="relative inline-flex">
                        <input wire:model.live="all_day" type="checkbox" class="peer sr-only" />
                        <span class="h-6 w-11 rounded-full bg-slate-300 transition peer-checked:bg-brand-600 dark:bg-slate-600"></span>
                        <span class="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow transition peer-checked:translate-x-5"></span>
                    </span>
                </label>
                <div class="grid grid-cols-[1fr_auto] gap-2">
                    <input wire:model.live="start_date" type="date" class="input" required aria-label="{{ __('events.start_date') }}" />
                    @unless ($all_day)
                        <input wire:model.live="start_time" type="time" class="input w-32" required aria-label="{{ __('events.start_time') }}" />
                    @endunless
                    <input wire:model="end_date" type="date" class="input" min="{{ $start_date }}" required aria-label="{{ __('events.end_date') }}" />
                    @unless ($all_day)
                        <input wire:model="end_time" type="time" class="input w-32" required aria-label="{{ __('events.end_time') }}" />
                    @endunless
                </div>
                @error('end_date') <p class="error">{{ $message }}</p> @enderror
                @error('end_time') <p class="error">{{ $message }}</p> @enderror
                @error('start_time') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label flex items-center gap-2"><x-icon name="pin" :size="16" class="text-slate-500" /> {{ __('events.location') }}</label>
                <div class="relative" x-data="placeInput({ apiKey: @js(config('services.google_maps.key')), locale: @js(app()->getLocale()) })" @click.outside="open = false">
                    <div class="relative">
                        <input
                            x-model="name"
                            @input="onInput()"
                            @keydown="onKeydown($event)"
                            @focus="open = suggestions.length > 0"
                            type="text"
                            class="input pr-10"
                            placeholder="{{ config('services.google_maps.key') ? __('events.location_search') : __('events.location_add') }}"
                            maxlength="255"
                            autocomplete="off"
                            role="combobox"
                            :aria-expanded="open"
                        />
                        <button type="button" x-show="name" class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-slate-400 hover:text-slate-600" aria-label="{{ __('events.location_remove') }}" @click="clear()">
                            <x-icon name="close" :size="16" />
                        </button>
                    </div>
                    <p x-show="placeId && address" class="mt-1 flex items-center gap-1 truncate text-xs text-slate-500">
                        <x-icon name="pin" :size="12" class="shrink-0 text-brand-600" />
                        <span class="truncate" x-text="address"></span>
                    </p>
                    <p x-show="failed && !placeId" class="mt-1 text-xs text-amber-600">{{ __('events.location_unavailable') }}</p>
                    <ul x-show="open" x-cloak class="absolute inset-x-0 top-full z-20 mt-1 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-800" role="listbox">
                        <template x-for="(suggestion, index) in suggestions" :key="suggestion.id">
                            <li
                                role="option"
                                class="flex cursor-pointer items-start gap-3 px-3 py-2.5 text-sm"
                                :class="index === highlighted ? 'bg-slate-100 dark:bg-slate-700' : 'hover:bg-slate-50 dark:hover:bg-slate-700/60'"
                                @mousedown.prevent="choose(suggestion)"
                            >
                                <x-icon name="pin" :size="16" class="mt-0.5 shrink-0 text-slate-400" />
                                <span class="min-w-0">
                                    <span class="block truncate font-medium" x-text="suggestion.main"></span>
                                    <span class="block truncate text-xs text-slate-500" x-text="suggestion.secondary"></span>
                                </span>
                            </li>
                        </template>
                        <li class="px-3 py-1.5 text-right text-[10px] text-slate-400">powered by Google</li>
                    </ul>
                </div>
                @error('location_name') <p class="error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label flex items-center gap-2"><x-icon name="bell" :size="16" class="text-slate-500" /> {{ __('notifications.reminder') }}</label>
                <select wire:model="reminder" class="input">
                    <option value="default">{{ __('notifications.reminders.default', ['value' => $defaultReminder]) }}</option>
                    <option value="none">{{ __('notifications.reminders.none') }}</option>
                    @foreach ($reminderOptions as $minutes)
                        <option value="{{ $minutes }}">{{ __('notifications.reminders.options.'.$minutes) }}</option>
                    @endforeach
                </select>
            </div>

            @unless ($showDetails)
                <button type="button" class="btn-ghost -ml-2 px-2 text-brand-600" wire:click="$set('showDetails', true)">
                    <x-icon name="plus" :size="16" /> {{ __('events.more_options') }}
                </button>
            @else
                <div>
                    <label class="label flex items-center gap-2"><x-icon name="repeat" :size="16" class="text-slate-500" /> {{ __('events.repeat') }}</label>
                    <select wire:model.live="repeat" class="input">
                        <option value="none">{{ __('events.repeat_none') }}</option>
                        @foreach (\App\Models\Event::FREQUENCIES as $frequency)
                            <option value="{{ $frequency }}">{{ __('events.frequencies.'.$frequency) }}</option>
                        @endforeach
                    </select>
                    @if ($repeat !== 'none')
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 text-sm">
                                <span class="shrink-0">{{ __('events.every') }}</span>
                                <input wire:model.live="interval" type="number" min="1" max="99" class="input w-16 text-center" />
                                <span class="truncate">{{ __('events.units.'.$repeat.'.'.((int) $interval === 1 ? 'one' : 'other')) }}</span>
                            </label>
                            <label class="flex items-center gap-2 text-sm">
                                <span class="shrink-0">{{ __('events.until') }}</span>
                                <input wire:model="repeat_until" type="date" class="input" min="{{ $start_date }}" />
                            </label>
                        </div>
                    @endif
                    @error('repeat_until') <p class="error">{{ $message }}</p> @enderror
                    @error('interval') <p class="error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="label flex items-center gap-2"><x-icon name="text" :size="16" class="text-slate-500" /> {{ __('common.description') }}</label>
                    <textarea wire:model="description" rows="3" class="input" maxlength="5000" placeholder="{{ __('events.description_placeholder') }}"></textarea>
                </div>
            @endunless

            @if ($askScope)
                <div class="rounded-2xl border border-brand-200 bg-brand-50 p-3 dark:border-brand-600/40 dark:bg-brand-600/10">
                    <p class="mb-2 text-sm font-medium">{{ __('events.recurring_question') }}</p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" class="btn-secondary" wire:click="save('single')">{{ __('events.only_this') }}</button>
                        <button type="button" class="btn-primary" wire:click="save('all')">{{ __('events.all_events') }}</button>
                    </div>
                </div>
            @else
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" class="btn-ghost" @click="open = false">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn-primary min-w-28" wire:loading.attr="disabled">{{ __('common.save') }}</button>
                </div>
            @endif
        </form>
    </x-sheet>
</div>
