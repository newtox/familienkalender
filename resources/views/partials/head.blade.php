<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#1f1f1f">
<meta name="robots" content="noindex, nofollow">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
<title>{{ isset($title) && $title ? $title.' · '.config('app.name') : config('app.name') }}</title>
<meta name="description" content="{{ __('common.meta_description') }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:title" content="{{ config('app.name') }}">
<meta property="og:description" content="{{ __('common.meta_description') }}">
<meta property="og:url" content="{{ url('/') }}">
<meta property="og:image" content="{{ url('/og-image.png') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="{{ config('app.name') }}">
<meta property="og:locale" content="{{ app()->getLocale() === 'de' ? 'de_DE' : 'en_US' }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ config('app.name') }}">
<meta name="twitter:description" content="{{ __('common.meta_description') }}">
<meta name="twitter:image" content="{{ url('/og-image.png') }}">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/favicon.ico" sizes="32x32">
<link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
<script>
    (function () {
        var root = document.documentElement, theme = root.dataset.theme, accent = root.dataset.accent;
        try {
            theme = theme || localStorage.getItem('fk:theme') || 'system';
            accent = accent || localStorage.getItem('fk:accent') || 'neutral';
        } catch (e) {
            theme = theme || 'system';
            accent = accent || 'neutral';
        }
        var dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        root.classList.toggle('dark', dark);
        root.dataset.accent = accent;
        document.querySelector('meta[name="theme-color"]').setAttribute('content', dark ? '#1e1f20' : '#f8f9fa');
    })();
</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
