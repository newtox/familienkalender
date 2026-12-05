<div>
    <h2 class="mb-4 text-lg font-semibold">{{ __('auth_pages.sign_in') }}</h2>
    @if ($firstUser)
        <div class="mb-4 rounded-xl bg-brand-50 p-3 text-sm text-brand-700 dark:bg-brand-600/15 dark:text-brand-100">
            {{ __('auth_pages.first_user_login') }}
        </div>
    @endif
    <form class="space-y-4" wire:submit="login">
        <div>
            <label class="label" for="email">{{ __('common.email') }}</label>
            <input id="email" wire:model="email" type="email" class="input" autocomplete="username" required autofocus />
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <div class="flex items-baseline justify-between">
                <label class="label" for="password">{{ __('common.password') }}</label>
                <a href="{{ route('password.request') }}" wire:navigate class="text-xs font-medium text-brand-600 hover:underline">{{ __('auth_pages.forgot_link') }}</a>
            </div>
            <input id="password" wire:model="password" type="password" class="input" autocomplete="current-password" required />
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400">
            <input wire:model="remember" type="checkbox" class="size-4 rounded accent-brand-600" />
            {{ __('auth_pages.remember_me') }}
        </label>
        <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">{{ __('auth_pages.sign_in') }}</button>
    </form>
    <p class="mt-5 text-center text-sm text-slate-500">
        {{ __('auth_pages.no_account') }}
        <a href="{{ route('register') }}" wire:navigate class="font-semibold text-brand-600 hover:underline">{{ __('auth_pages.register') }}</a>
    </p>
</div>
