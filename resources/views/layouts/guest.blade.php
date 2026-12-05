<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="antialiased">
        <div class="safe-top flex min-h-dvh flex-col bg-slate-50 dark:bg-slate-900">
            <main class="flex flex-1 flex-col items-center justify-center px-4 py-10">
                <div class="mb-6 flex flex-col items-center gap-3 text-center">
                    <x-app-logo class="size-14" />
                    <h1 class="text-2xl font-bold tracking-tight">{{ config('app.name') }}</h1>
                </div>
                <div class="card w-full max-w-sm shadow-sm">
                    {{ $slot }}
                </div>
            </main>
        </div>
        <x-toast />
        @livewireScriptConfig
    </body>
</html>
