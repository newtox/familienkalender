<div class="flex flex-col items-center gap-3 py-2 text-center">
    <div class="flex size-12 items-center justify-center rounded-full bg-amber-100 text-amber-600 dark:bg-amber-500/15">
        <x-icon name="clock" :size="24" />
    </div>
    <h2 class="text-lg font-semibold">{{ __('auth_pages.waiting_title') }}</h2>
    <p class="text-sm text-slate-500">{{ __('auth_pages.waiting_text') }}</p>
    <a href="{{ route('login') }}" wire:navigate class="btn-secondary mt-2 w-full">{{ __('auth_pages.back_to_sign_in') }}</a>
</div>
