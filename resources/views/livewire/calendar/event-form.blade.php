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
                <input wire:model="location_name" type="text" class="input" placeholder="{{ __('events.location_add') }}" maxlength="255" />
                @error('location_name') <p class="error">{{ $message }}</p> @enderror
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
