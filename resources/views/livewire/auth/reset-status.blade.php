<div>
    @if (! $approved)
        <div class="flex flex-col items-center gap-3 py-2 text-center" wire:poll.15s.visible>
            <div class="flex size-12 items-center justify-center rounded-full bg-amber-100 text-amber-600 dark:bg-amber-500/15">
                <x-icon name="clock" :size="24" />
            </div>
            <h2 class="text-lg font-semibold">{{ __('auth_pages.waiting_title') }}</h2>
            <p class="text-sm text-slate-500">{{ __('auth_pages.reset_waiting_text', ['email' => $email]) }}</p>
            <button type="button" class="btn-primary mt-2 w-full" wire:click="$refresh">{{ __('auth_pages.check_again') }}</button>
            <button type="button" class="btn-ghost w-full" wire:click="cancel">{{ __('auth_pages.cancel_request') }}</button>
        </div>
    @else
        <h2 class="mb-1 text-lg font-semibold">{{ __('auth_pages.set_new_password') }}</h2>
        <p class="mb-4 text-sm text-slate-500">
            {{ __('auth_pages.reset_approved_text', ['email' => $email, 'time' => $expiresAt->translatedFormat('j. M Y, H:i')]) }}
        </p>
        <form class="space-y-4" wire:submit="savePassword">
            <input type="text" value="{{ $email }}" autocomplete="username" class="hidden" readonly />
            <div>
                <label class="label" for="password">{{ __('common.new_password') }}</label>
                <input id="password" wire:model="password" type="password" class="input" autocomplete="new-password" required autofocus />
                @error('password') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label" for="password_confirmation">{{ __('common.confirm_password') }}</label>
                <input id="password_confirmation" wire:model="password_confirmation" type="password" class="input" autocomplete="new-password" required />
            </div>
            <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">{{ __('auth_pages.save_and_sign_in') }}</button>
        </form>
    @endif
</div>
