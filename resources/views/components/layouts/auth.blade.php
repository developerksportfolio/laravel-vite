@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="bg-body-tertiary d-flex flex-column min-vh-100">
    <div class="position-absolute top-0 end-0 p-2 d-flex gap-1"><x-locale-switch /><x-theme-toggle /></div>
    <main class="flex-grow-1 d-flex align-items-center py-5">
        <div class="container" style="max-width: 28rem;">
            <a href="{{ route('home') }}" class="d-block text-center fs-4 fw-bold mb-4 text-body">
                @if ($site['logo_path'])
                <img src="{{ Storage::disk('public')->url($site['logo_path']) }}" alt="{{ $site['site_name'] }}" height="32">
            @else
                {{ $site['site_name'] }}
            @endif
            </a>
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    @if ($title)
                        <h1 class="h4 mb-3">{{ $title }}</h1>
                    @endif
                    <x-flash />
                    {{ $slot }}
                </div>
            </div>
        </div>
    </main>
</body>
</html>
