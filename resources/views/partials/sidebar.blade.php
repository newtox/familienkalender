<div class="flex min-h-full flex-col gap-6 p-4">
    <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3 px-1">
        <x-app-logo class="size-9" />
        <span class="text-lg font-bold tracking-tight">{{ config('app.name') }}</span>
    </a>

    <nav class="mt-auto space-y-0.5 border-t border-slate-200 pt-4 dark:border-slate-800">
        <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
            <x-icon name="calendar" :size="18" /> {{ __('menu.calendar') }}
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
                <x-icon name="logout" :size="18" /> {{ __('menu.sign_out') }}
            </button>
        </form>
        <div class="flex items-center gap-3 px-3 pt-3 text-xs text-slate-500">
            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-brand-100 font-semibold text-brand-700 dark:bg-brand-600/20 dark:text-brand-100">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <span class="min-w-0">
                <span class="block truncate font-medium text-slate-700 dark:text-slate-200">{{ auth()->user()->name }}</span>
                <span class="block truncate">{{ auth()->user()->email }}</span>
            </span>
        </div>
    </nav>
</div>
