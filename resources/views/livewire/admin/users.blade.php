<div class="space-y-4" x-data="{ settingPassword: $wire.entangle('settingPassword') }">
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
        <h2 class="mb-3 font-semibold">{{ __('admin.all_users') }}</h2>
        <ul class="divide-y divide-slate-100 dark:divide-slate-800">
            @foreach ($users as $user)
                <li wire:key="user-{{ $user->id }}" class="flex flex-wrap items-center gap-2 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="flex items-center gap-2 truncate font-medium">
                            {{ $user->name }}
                            @if ($user->is_admin)
                                <span class="rounded-full bg-brand-100 px-2 py-0.5 text-[10px] font-bold text-brand-700 uppercase dark:bg-brand-600/20 dark:text-brand-100">Admin</span>
                            @endif
                        </p>
                        <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                    </div>
                    @if ($user->id !== auth()->id())
                        <div class="flex gap-1">
                            <button type="button" class="icon-btn size-9" title="{{ $user->is_admin ? __('admin.remove_admin') : __('admin.make_admin') }}" wire:click="toggleAdmin({{ $user->id }})">
                                <x-icon name="shield" :size="17" @class(['text-brand-600' => $user->is_admin]) />
                            </button>
                            <button type="button" class="icon-btn size-9" title="{{ __('admin.set_password') }}" wire:click="openPassword({{ $user->id }})"><x-icon name="key" :size="17" /></button>
                            <button type="button" class="icon-btn size-9 text-red-600" title="{{ __('common.delete') }}" wire:click="delete({{ $user->id }})" wire:confirm="{{ __('admin.delete_confirm', ['name' => $user->name]) }}"><x-icon name="trash" :size="17" /></button>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    <x-sheet show="settingPassword" close="settingPassword = false" :title="__('admin.set_password_for', ['name' => $passwordUser?->name ?? ''])">
        <form class="space-y-4" wire:submit="savePassword">
            <div>
                <label class="label" for="admin-password">{{ __('common.new_password') }}</label>
                <input id="admin-password" wire:model="password" type="text" class="input" autocomplete="off" required />
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn-ghost" @click="settingPassword = false">{{ __('common.cancel') }}</button>
                <button type="submit" class="btn-primary">{{ __('common.save') }}</button>
            </div>
        </form>
    </x-sheet>
</div>
