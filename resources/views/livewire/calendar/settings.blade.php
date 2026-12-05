<div class="space-y-4">
    @if ($isOwner)
        <section class="card">
            <h2 class="mb-4 font-semibold">{{ __('calendars.general') }}</h2>
            <form class="space-y-4" wire:submit="save">
                <div>
                    <label class="label" for="name">{{ __('common.name') }}</label>
                    <input id="name" wire:model="name" type="text" class="input" maxlength="60" required />
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="description">{{ __('common.description') }}</label>
                    <textarea id="description" wire:model="description" rows="2" class="input" maxlength="500"></textarea>
                </div>
                <div>
                    <span class="label">{{ __('common.color') }}</span>
                    <x-color-picker :colors="$colors" model="color" />
                </div>
                <label class="flex cursor-pointer items-start gap-3 rounded-2xl bg-slate-50 p-3 dark:bg-slate-800/50">
                    <input type="checkbox" wire:model="memberColors" class="mt-0.5 size-5 shrink-0 accent-brand-600" />
                    <span>
                        <span class="block text-sm font-medium">{{ __('calendars.member_colors') }}</span>
                        <span class="block text-xs text-slate-500">{{ __('calendars.member_colors_hint') }}</span>
                    </span>
                </label>
                <div class="flex justify-end">
                    <button type="submit" class="btn-primary" wire:loading.attr="disabled">{{ __('common.save') }}</button>
                </div>
            </form>
        </section>
    @else
        <section class="card space-y-3">
            <p class="text-sm text-slate-600 dark:text-slate-300">
                {{ __('calendars.belongs_to', ['name' => $calendar->owner->name, 'role' => __('calendars.roles.'.$role)]) }}
            </p>
            @if ($calendar->description)
                <p class="text-sm text-slate-500">{{ $calendar->description }}</p>
            @endif
            <div>
                <span class="label">{{ __('calendars.your_color') }}</span>
                <x-color-picker :colors="$colors" model="personalColor" live />
            </div>
        </section>
    @endif

    <section class="card">
        <h2 class="mb-1 flex items-center gap-2 font-semibold"><x-icon name="users" :size="18" /> {{ __('calendars.members') }}</h2>
        <p class="mb-4 text-sm text-slate-500">{{ __('calendars.members_hint') }}</p>

        @if ($isOwner)
            <div class="mb-4 rounded-2xl bg-slate-50 p-3 dark:bg-slate-800/50">
                <label class="label" for="invite">{{ __('calendars.invite_people') }}</label>
                <div class="flex gap-2">
                    <div class="relative min-w-0 flex-1">
                        <input id="invite" wire:model.live.debounce.250ms="search" type="search" class="input" placeholder="{{ __('calendars.name_or_email') }}" autocomplete="off" />
                        @if ($results->isNotEmpty())
                            <ul class="absolute inset-x-0 top-full z-20 mt-1 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl dark:border-slate-700 dark:bg-slate-800">
                                @foreach ($results as $result)
                                    <li wire:key="result-{{ $result->id }}">
                                        <button type="button" class="flex w-full items-center gap-3 px-3 py-2.5 text-left text-sm hover:bg-slate-50 dark:hover:bg-slate-700" wire:click="invite({{ $result->id }})">
                                            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-brand-100 font-semibold text-brand-700 dark:bg-brand-600/20 dark:text-brand-100">{{ mb_strtoupper(mb_substr($result->name, 0, 1)) }}</span>
                                            <span class="min-w-0">
                                                <span class="block truncate font-medium">{{ $result->name }}</span>
                                                <span class="block truncate text-xs text-slate-500">{{ $result->email }}</span>
                                            </span>
                                            <span class="ml-auto text-xs font-semibold text-brand-600">{{ __('common.invite') }}</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        @elseif (mb_strlen(trim($search)) >= 2)
                            <p class="mt-1 text-xs text-slate-500">{{ __('calendars.only_approved_hint') }}</p>
                        @endif
                    </div>
                    <select wire:model="inviteRole" class="input w-auto">
                        <option value="editor">{{ __('calendars.roles.editor') }}</option>
                        <option value="viewer">{{ __('calendars.roles.viewer') }}</option>
                    </select>
                </div>
            </div>
        @endif

        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach ($members as $member)
                <li wire:key="member-{{ $member->id }}" class="flex items-center gap-3 py-3">
                    @if ($member->color && $calendar->member_colors)
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full font-semibold text-white" style="background: {{ $member->color }}">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                    @else
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-100 font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ mb_strtoupper(mb_substr($member->name, 0, 1)) }}</span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">
                            {{ $member->name }}
                            @if ($member->id === auth()->id())
                                <span class="text-slate-400">({{ __('common.you') }})</span>
                            @endif
                        </p>
                        <p class="truncate text-xs text-slate-500">
                            @if ($member->pivot->status === 'pending')
                                <span class="font-semibold text-amber-600">{{ __('calendars.invited') }}</span>@if ($isOwner) · @endif
                            @endif
                            @if ($isOwner) {{ $member->email }} @endif
                        </p>
                    </div>
                    @if ($isOwner && $member->pivot->role !== 'owner')
                        <select class="input w-auto py-1.5 text-sm" wire:change="changeRole({{ $member->id }}, $event.target.value)">
                            <option value="editor" @selected($member->pivot->role === 'editor')>{{ __('calendars.roles.editor') }}</option>
                            <option value="viewer" @selected($member->pivot->role === 'viewer')>{{ __('calendars.roles.viewer') }}</option>
                        </select>
                        <button
                            type="button"
                            class="icon-btn size-9 text-red-600"
                            aria-label="{{ __('common.remove') }}"
                            wire:click="removeMember({{ $member->id }})"
                            wire:confirm="{{ $member->pivot->status === 'pending' ? __('calendars.withdraw_confirm', ['name' => $member->name]) : __('calendars.remove_confirm', ['name' => $member->name]) }}"
                        >
                            <x-icon name="close" :size="18" />
                        </button>
                    @else
                        <span class="text-xs font-medium text-slate-500">{{ __('calendars.roles.'.$member->pivot->role) }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    @php
        $icsUrl = route('ics', ['token' => $calendar->ics_token]);
        $webcalUrl = preg_replace('/^https?:/', 'webcal:', $icsUrl);
    @endphp
    <section class="card" x-data="{ copied: false, async copy() { try { await navigator.clipboard.writeText(@js($icsUrl)) } catch (e) { window.prompt(@js(__('calendars.copy_link_prompt')), @js($icsUrl)) } this.copied = true; setTimeout(() => this.copied = false, 2000) } }">
        <h2 class="mb-1 flex items-center gap-2 font-semibold"><x-icon name="link" :size="18" /> {{ __('calendars.subscribe_title') }}</h2>
        <p class="mb-4 text-sm text-slate-500">{{ __('calendars.subscribe_text') }}</p>
        <div class="flex gap-2">
            <input value="{{ $icsUrl }}" type="text" readonly class="input font-mono text-xs" @focus="$el.select()" />
            <button type="button" class="btn-secondary shrink-0" @click="copy()">
                <span x-show="!copied" class="flex items-center gap-2"><x-icon name="copy" :size="16" /> {{ __('common.copy') }}</span>
                <span x-show="copied" x-cloak class="flex items-center gap-2"><x-icon name="check" :size="16" /> {{ __('common.copied') }}</span>
            </button>
        </div>
        <div class="mt-3 flex flex-wrap gap-3">
            <a href="{{ $webcalUrl }}" class="btn-secondary text-xs">{{ __('calendars.open_in_app') }}</a>
            <a href="https://calendar.google.com/calendar/r?cid={{ urlencode($webcalUrl) }}" target="_blank" rel="noopener" class="btn-secondary text-xs">{{ __('calendars.add_to_google') }}</a>
            @if ($isOwner)
                <button type="button" class="btn-ghost text-xs" wire:click="regenerateToken" wire:confirm="{{ __('calendars.new_link_confirm') }}">{{ __('calendars.new_link') }}</button>
            @endif
        </div>
    </section>

    <section class="card">
        <h2 class="mb-4 flex items-center gap-2 font-semibold"><x-icon name="swap" :size="18" /> {{ __('calendars.import_export') }}</h2>
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <span class="text-sm">{{ __('calendars.export_text') }}</span>
                <a href="{{ route('calendars.export', $calendar) }}" class="btn-secondary" download><x-icon name="download" :size="16" /> {{ __('calendars.export') }}</a>
            </div>
            @if ($canEdit)
                <form wire:submit="import" class="space-y-2 border-t border-slate-200 pt-4 dark:border-slate-800">
                    <label class="label" for="import-file">{{ __('calendars.import_text') }}</label>
                    <div class="flex flex-wrap items-center gap-3">
                        <input id="import-file" type="file" wire:model="importFile" accept=".ics,text/calendar" class="min-w-0 flex-1 text-sm file:mr-3 file:rounded-full file:border-0 file:bg-slate-100 file:px-4 file:py-2 file:text-sm file:font-medium dark:file:bg-slate-800 dark:file:text-slate-200" />
                        <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="importFile,import"><x-icon name="upload" :size="16" /> {{ __('calendars.import') }}</button>
                    </div>
                    <p class="text-xs text-slate-500">{{ __('calendars.import_hint') }}</p>
                    @error('importFile') <p class="error">{{ $message }}</p> @enderror
                </form>
            @endif
        </div>
    </section>

    <section class="card border-red-200 dark:border-red-500/30">
        @if ($isOwner)
            <h2 class="mb-1 font-semibold text-red-600">{{ __('calendars.delete_title') }}</h2>
            <p class="mb-3 text-sm text-slate-500">{{ __('calendars.delete_text') }}</p>
            <button type="button" class="btn-danger" wire:click="delete" wire:confirm="{{ __('calendars.delete_confirm', ['name' => $calendar->name]) }}">
                <x-icon name="trash" :size="16" /> {{ __('calendars.delete_title') }}
            </button>
        @else
            <h2 class="mb-1 font-semibold text-red-600">{{ __('calendars.leave_title') }}</h2>
            <p class="mb-3 text-sm text-slate-500">{{ __('calendars.leave_text') }}</p>
            <button type="button" class="btn-danger" wire:click="leave" wire:confirm="{{ __('calendars.leave_confirm', ['name' => $calendar->name]) }}">
                <x-icon name="logout" :size="16" /> {{ __('calendars.leave_title') }}
            </button>
        @endif
    </section>
</div>
