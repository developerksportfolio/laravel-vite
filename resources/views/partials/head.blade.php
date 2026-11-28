<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ? $title.' · ' : '' }}{{ $site['site_name'] }}</title>
<meta name="description" content="{{ $description ?? $site['tagline'] }}">
<meta property="og:title" content="{{ $title ?? $site['site_name'] }}">
<meta property="og:description" content="{{ $description ?? $site['tagline'] }}">
<link rel="canonical" href="{{ url()->current() }}">
<script>
    // Theme sofort setzen (vor dem Stylesheet), damit im Dunkelmodus nichts hell aufblitzt.
    (function () {
        var mode = 'auto';
        try { mode = localStorage.getItem('theme') || 'auto'; } catch (e) {}
        if (mode === 'auto') {
            mode = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-bs-theme', mode);
    })();
</script>
@vite(['resources/scss/app.scss', 'resources/js/app.js'])
@include('partials.theme-color')
