<div class="space-y-4" x-data="{ editing: $wire.entangle('editing') }">
    <section class="card">
        <h2 class="mb-1 flex items-center gap-2 font-semibold">
            {{ __('auth_pages.waiting_title') }}
            @if ($pending->isNotEmpty())
                <span class="rounded-full bg-red-500 px-2 py-0.5 text-xs font-bold text-white">{{ $pending->count() }}</span>
            @endif
        </h2>
        @if ($pending->isEmpty())
            <p class="text-sm text-slate-500">{{ __('admin.no_pending') }}</p>
        @else
            <ul class="mt-3 divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($pending as $user)
                    <li wire:key="pending-{{ $user->id }}" class="flex flex-wrap items-center gap-3 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium">{{ $user->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $user->email }} · {{ __('admin.registered_at', ['date' => $user->created_at->translatedFormat('j. M Y, H:i')]) }}</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" class="btn-secondary px-3 py-1.5" wire:click="delete({{ $user->id }})" wire:confirm="{{ __('admin.reject_confirm', ['name' => $user->name]) }}">{{ __('common.reject') }}</button>
                            <button type="button" class="btn-primary px-3 py-1.5" wire:click="approve({{ $user->id }})"><x-icon name="check" :size="16" /> {{ __('common.approve') }}</button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($resets->isNotEmpty())
        <section class="card">
            <h2 class="mb-1 flex items-center gap-2 font-semibold"><x-icon name="key" :size="18" /> {{ __('admin.password_requests') }}</h2>
            <p class="text-sm text-slate-500">{{ __('admin.password_requests_hint') }}</p>
            <ul class="mt-3 divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($resets as $reset)
                    <li wire:key="reset-{{ $reset->id }}" class="flex flex-wrap items-center gap-x-3 gap-y-2 py-3">
                        <div class="min-w-0 flex-1 basis-full sm:basis-0">
                            <p class="truncate font-medium">{{ $reset->user->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $reset->user->email }} · {{ $reset->device() }} · {{ $reset->created_at->translatedFormat('j. M Y, H:i') }}</p>
                        </div>
                        @if ($reset->isApproved())
                            <div class="flex w-full items-center justify-between gap-2 sm:w-auto">
                                <span class="text-xs font-semibold text-emerald-600">{{ __('admin.approved_until', ['time' => $reset->expires_at->translatedFormat('j. M Y, H:i')]) }}</span>
                                <button type="button" class="btn-ghost px-3 py-1.5 text-xs" wire:click="declineReset({{ $reset->id }})">{{ __('admin.revoke') }}</button>
                            </div>
                        @else
                            <div class="flex gap-2">
                                <button type="button" class="btn-secondary px-3 py-1.5" wire:click="declineReset({{ $reset->id }})">{{ __('common.decline') }}</button>
                                <button type="button" class="btn-primary px-3 py-1.5" wire:click="approveReset({{ $reset->id }})" wire:confirm="{{ __('admin.approve_reset_confirm', ['name' => $reset->user->name]) }}"><x-icon name="check" :size="16" /> {{ __('common.approve') }}</button>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card">
        <h2 class="mb-2 font-semibold">{{ __('admin.all_users') }}</h2>
        <ul class="-mx-2">
            @foreach ($users as $user)
                <li wire:key="user-{{ $user->id }}">
                    <button type="button" class="flex w-full items-center gap-3 rounded-2xl px-2 py-2.5 text-left hover:bg-slate-100 dark:hover:bg-slate-800" wire:click="edit({{ $user->id }})">
                        <span @class(['flex size-9 shrink-0 items-center justify-center rounded-full font-semibold', 'bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-300' => ! $user->color, 'text-white' => $user->color]) @if ($user->color) style="background: {{ $user->color }}" @endif>{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2 truncate font-medium">
                                {{ $user->name }}
                                @if ($user->is_admin)
                                    <span class="rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold uppercase dark:bg-slate-800">Admin</span>
                                @endif
                            </span>
                            <span class="block truncate text-xs text-slate-500">{{ $user->email }}</span>
                        </span>
                        <x-icon name="edit" :size="17" class="shrink-0 text-slate-400" />
                    </button>
                </li>
            @endforeach
        </ul>
    </section>

    <x-sheet show="editing" close="editing = false" :title="__('admin.edit_user')">
        <form class="space-y-4" wire:submit="save">
            <div>
                <label class="label" for="admin-name">{{ __('common.name') }}</label>
                <input id="admin-name" wire:model="name" type="text" class="input" required />
                @error('name') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="admin-email">{{ __('common.email') }}</label>
                <input id="admin-email" wire:model="email" type="email" class="input" required />
                @error('email') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <span class="label">{{ __('common.color') }}</span>
                <x-color-picker :colors="$colors" model="color" :default-label="__('settings.person_color_none')" />
                @error('color') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="admin-locale">{{ __('settings.tabs.language') }}</label>
                    <select id="admin-locale" wire:model="locale" class="input">
                        <option value="de">Deutsch</option>
                        <option value="en">English</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="admin-password">{{ __('common.new_password') }}</label>
                    <input id="admin-password" wire:model="password" type="text" class="input" autocomplete="off" placeholder="{{ __('admin.password_unchanged') }}" />
                    @error('password') <p class="error">{{ $message }}</p> @enderror
                </div>
            </div>
            @if ($userId !== auth()->id())
                <label class="flex cursor-pointer items-center gap-3">
                    <input type="checkbox" wire:model="isAdmin" class="size-5 accent-brand-600" />
                    <span class="text-sm font-medium">Admin</span>
                </label>
            @endif
            <div class="flex items-center gap-2 pt-1">
                @if ($userId && $userId !== auth()->id())
                    <button type="button" class="btn-ghost text-red-600 dark:text-red-400" wire:click="delete({{ $userId }})" wire:confirm="{{ __('admin.delete_confirm', ['name' => $name]) }}"><x-icon name="trash" :size="16" /> {{ __('common.delete') }}</button>
                @endif
                <span class="flex-1"></span>
                <button type="button" class="btn-ghost" @click="editing = false">{{ __('common.cancel') }}</button>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled">{{ __('common.save') }}</button>
            </div>
        </form>
    </x-sheet>
</div>
