@props(['code', 'title', 'text'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#1f1f1f">
    <title>{{ $code }} · {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    {{-- Not partials.head: it needs a session for the CSRF token, which error pages may not have. --}}
    <script>
        (function () {
            var root = document.documentElement, theme = 'system', accent = 'neutral';
            try {
                theme = localStorage.getItem('fk:theme') || theme;
                accent = localStorage.getItem('fk:accent') || accent;
            } catch (e) {}
            root.classList.toggle('dark', theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches));
            root.dataset.accent = accent;
        })();
    </script>
    @vite(['resources/css/app.css'])
</head>
<body class="antialiased">
    <main class="safe-top flex min-h-dvh flex-col items-center justify-center bg-slate-50 px-4 py-10 text-center dark:bg-slate-900">
        <x-app-logo class="mb-6 size-14" />
        <p class="text-7xl font-bold tracking-tight text-brand-600 tabular-nums">{{ $code }}</p>
        <h1 class="mt-4 text-2xl font-bold tracking-tight">{{ $title }}</h1>
        <p class="mt-2 max-w-sm text-slate-600 dark:text-slate-400">{{ $text }}</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ url('/') }}" class="btn-primary">{{ __('errors.home') }}</a>
            <button type="button" onclick="history.length > 1 ? history.back() : location.assign('{{ url('/') }}')" class="btn-secondary">{{ __('errors.back') }}</button>
        </div>
    </main>
</body>
</html>
