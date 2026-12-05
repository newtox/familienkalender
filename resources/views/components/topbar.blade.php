@props(['back' => null])
<header class="safe-top shrink-0 bg-slate-50 dark:bg-slate-900">
    <div class="flex h-16 items-center gap-1 px-2 sm:gap-2 sm:px-3">
        @if ($back)
            <a href="{{ $back }}" wire:navigate class="icon-btn lg:hidden" aria-label="{{ __('common.back') }}"><x-icon name="back" /></a>
            <button type="button" class="icon-btn hidden lg:inline-flex" aria-label="{{ __('common.menu') }}" @click="toggleMenu()"><x-icon name="menu" /></button>
        @else
            <button type="button" class="icon-btn" aria-label="{{ __('common.menu') }}" @click="toggleMenu()"><x-icon name="menu" /></button>
        @endif
        <a href="{{ route('home') }}" wire:navigate class="mr-2 hidden shrink-0 items-center gap-2.5 pr-2 lg:flex lg:w-52">
            <x-app-logo class="size-9" />
            <span class="text-[1.375rem] tracking-tight text-slate-700 dark:text-slate-200">{{ config('app.name') }}</span>
        </a>
        {{ $slot }}
    </div>
</header>
