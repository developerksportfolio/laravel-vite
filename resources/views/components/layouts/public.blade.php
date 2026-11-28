@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title, 'description' => $description])
    @foreach (\App\Support\Locale::available() as $alternate)
        @if (\App\Routing\LocalizedRoutes::isAvailableIn($alternate))
            <link rel="alternate" hreflang="{{ $alternate }}" href="{{ \App\Routing\LocalizedRoutes::switchUrl($alternate) }}">
        @endif
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ \App\Routing\LocalizedRoutes::switchUrl(\App\Support\Locale::DEFAULT) }}">
</head>
<body class="d-flex flex-column min-vh-100">
    <a class="visually-hidden-focusable" href="#main">{{ __('public.nav.skip') }}</a>
    <x-navbar />

    <main id="main" class="flex-grow-1 site-main">
        {{ $slot }}
    </main>

    @include('partials.footer')
    @include('partials.confirm-modal')
</body>
</html>
