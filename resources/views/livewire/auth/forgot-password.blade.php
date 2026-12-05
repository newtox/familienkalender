<div>
    <h2 class="mb-1 text-lg font-semibold">{{ __('auth_pages.forgot_title') }}</h2>
    <p class="mb-4 text-sm text-slate-500">{{ __('auth_pages.forgot_intro') }}</p>
    <form class="space-y-4" wire:submit="send">
        <div>
            <label class="label" for="email">{{ __('common.email') }}</label>
            <input id="email" wire:model="email" type="email" class="input" autocomplete="username" required autofocus />
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">{{ __('auth_pages.send_request') }}</button>
    </form>
    <p class="mt-5 text-center text-sm">
        <a href="{{ route('login') }}" wire:navigate class="font-semibold text-brand-600 hover:underline">{{ __('auth_pages.back_to_sign_in') }}</a>
    </p>
</div>
