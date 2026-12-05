<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#ffffff">
<meta name="robots" content="noindex, nofollow">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
<title>{{ isset($title) && $title ? $title.' · '.config('app.name') : config('app.name') }}</title>
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
<script>
    (function () {
        var root = document.documentElement, theme = root.dataset.theme, accent = root.dataset.accent;
        try {
            theme = theme || localStorage.getItem('fk:theme') || 'system';
            accent = accent || localStorage.getItem('fk:accent') || 'blue';
        } catch (e) {
            theme = theme || 'system';
            accent = accent || 'blue';
        }
        var dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        root.classList.toggle('dark', dark);
        root.dataset.accent = accent;
        document.querySelector('meta[name="theme-color"]').setAttribute('content', dark ? '#020617' : '#ffffff');
    })();
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
