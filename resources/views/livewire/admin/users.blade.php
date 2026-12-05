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
