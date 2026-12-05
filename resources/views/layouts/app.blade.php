@props(['title' => null, 'back' => null, 'bare' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ auth()->user()?->theme }}" data-accent="{{ auth()->user()?->accent }}">
    <head>
        @include('partials.head')
    </head>
    <body class="antialiased">
        <div
            x-data="{
                drawer: false,
                sidebar: localStorage.getItem('fk:sidebar') !== 'closed',
                toggleMenu() {
                    if (window.matchMedia('(min-width: 1024px)').matches) {
                        this.sidebar = !this.sidebar;
                        try { localStorage.setItem('fk:sidebar', this.sidebar ? 'open' : 'closed') } catch (e) {}
                        setTimeout(() => window.dispatchEvent(new Event('resize')), 220);
                    } else {
                        this.drawer = true;
                    }
                },
            }"
            @close-drawer.window="drawer = false"
            class="flex h-dvh flex-col bg-slate-50 dark:bg-slate-900"
        >
            @if ($bare)
                {{ $slot }}
            @else
                <x-topbar :back="$back">
                    <h1 class="min-w-0 flex-1 truncate px-1 text-lg font-normal sm:text-[1.375rem]">{{ $title }}</h1>
                </x-topbar>
                <div class="flex min-h-0 flex-1">
                    <x-desktop-sidebar />
                    <main class="min-w-0 flex-1 overflow-y-auto">
                        <div class="mx-auto w-full max-w-3xl space-y-4 p-3 pb-24 sm:p-6">
                            {{ $slot }}
                        </div>
                    </main>
                </div>
            @endif

            <div class="lg:hidden">
                <div x-show="drawer" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-slate-950/50" @click="drawer = false"></div>
                <aside
                    x-show="drawer"
                    x-cloak
                    x-transition:enter="transition duration-250 ease-out"
                    x-transition:enter-start="-translate-x-full"
                    x-transition:leave="transition duration-200 ease-in"
                    x-transition:leave-end="-translate-x-full"
                    class="safe-top fixed inset-y-0 left-0 z-50 flex w-[85vw] max-w-xs flex-col overflow-y-auto rounded-r-3xl bg-slate-50 shadow-2xl dark:bg-slate-900"
                >
                    <livewire:sidebar />
                </aside>
            </div>
        </div>
        <x-toast />
        @livewireScriptConfig
    </body>
</html>
