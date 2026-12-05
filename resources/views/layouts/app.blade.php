@props(['title' => null, 'back' => null, 'bare' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ auth()->user()?->theme }}" data-accent="{{ auth()->user()?->accent }}">
    <head>
        @include('partials.head')
    </head>
    <body class="antialiased">
        <div x-data="{ drawer: false }" @close-drawer.window="drawer = false" class="flex min-h-dvh bg-slate-50 dark:bg-slate-950">
            <aside class="hidden w-72 shrink-0 border-r border-slate-200 bg-white lg:block dark:border-slate-800 dark:bg-slate-900">
                <div class="sticky top-0 h-dvh overflow-y-auto">
                    @include('partials.sidebar')
                </div>
            </aside>

            <template x-teleport="body">
                <div class="lg:hidden">
                    <div x-show="drawer" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/40" @click="drawer = false"></div>
                    <aside
                        x-show="drawer"
                        x-cloak
                        x-transition:enter="transition duration-250 ease-out"
                        x-transition:enter-start="-translate-x-full"
                        x-transition:leave="transition duration-200 ease-in"
                        x-transition:leave-end="-translate-x-full"
                        class="safe-top fixed inset-y-0 left-0 z-50 flex w-[85vw] max-w-xs flex-col overflow-y-auto bg-white shadow-2xl dark:bg-slate-900"
                    >
                        @include('partials.sidebar')
                    </aside>
                </div>
            </template>

            @if ($bare)
                <div class="flex h-dvh min-w-0 flex-1 flex-col">
                    {{ $slot }}
                </div>
            @else
                <div class="flex min-w-0 flex-1 flex-col">
                    <header class="safe-top sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur dark:border-slate-800 dark:bg-slate-900/90">
                        <div class="flex h-14 items-center gap-1 px-2 sm:px-4">
                            @if ($back)
                                <a href="{{ $back }}" wire:navigate class="icon-btn" aria-label="{{ __('common.back') }}"><x-icon name="back" /></a>
                            @else
                                <button type="button" class="icon-btn lg:hidden" aria-label="{{ __('common.menu') }}" @click="drawer = true"><x-icon name="menu" /></button>
                            @endif
                            <h1 class="min-w-0 flex-1 truncate px-1 text-lg font-semibold">{{ $title }}</h1>
                        </div>
                    </header>
                    <main class="mx-auto w-full max-w-3xl flex-1 space-y-4 p-3 pb-24 sm:p-6">
                        {{ $slot }}
                    </main>
                </div>
            @endif
        </div>
        <x-toast />
        @livewireScriptConfig
    </body>
</html>
