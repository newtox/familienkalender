<div>
    <h2 class="mb-1 text-lg font-semibold">{{ __('auth_pages.create_account') }}</h2>
    <p class="mb-4 text-sm text-slate-500">
        {{ $firstUser ? __('auth_pages.first_user_register') : __('auth_pages.approval_required') }}
    </p>
    <form class="space-y-4" wire:submit="register">
        <div>
            <label class="label" for="name">{{ __('common.name') }}</label>
            <input id="name" wire:model="name" type="text" class="input" autocomplete="name" required autofocus />
            @error('name') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="email">{{ __('common.email') }}</label>
            <input id="email" wire:model="email" type="email" class="input" autocomplete="email" required />
            @error('email') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="password">{{ __('common.password') }}</label>
            <input id="password" wire:model="password" type="password" class="input" autocomplete="new-password" required />
            @error('password') <p class="error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">{{ __('common.confirm_password') }}</label>
            <input id="password_confirmation" wire:model="password_confirmation" type="password" class="input" autocomplete="new-password" required />
        </div>
        <button type="submit" class="btn-primary w-full" wire:loading.attr="disabled">{{ __('auth_pages.register') }}</button>
    </form>
    <p class="mt-5 text-center text-sm text-slate-500">
        {{ __('auth_pages.already_registered') }}
        <a href="{{ route('login') }}" wire:navigate class="font-semibold text-brand-600 hover:underline">{{ __('auth_pages.sign_in') }}</a>
    </p>
</div>
