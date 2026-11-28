@php
    $accent = $site['accent_color'] ?? null;
@endphp
@if (\App\Support\Color::isHex($accent) && strtolower($accent) !== \App\Support\Settings::DEFAULTS['accent_color'])
    @php
        $rgb = \App\Support\Color::rgb($accent);
        $hover = \App\Support\Color::shade($accent, 0.15);
        $active = \App\Support\Color::shade($accent, 0.25);
    @endphp
    <style>
        :root, [data-bs-theme] {
            --bs-primary: {{ $accent }};
            --bs-primary-rgb: {{ $rgb }};
            --bs-link-color: {{ $accent }};
            --bs-link-color-rgb: {{ $rgb }};
            --bs-link-hover-color: {{ $hover }};
        }
        .btn-primary {
            --bs-btn-bg: {{ $accent }}; --bs-btn-border-color: {{ $accent }};
            --bs-btn-hover-bg: {{ $hover }}; --bs-btn-hover-border-color: {{ $hover }};
            --bs-btn-active-bg: {{ $active }}; --bs-btn-active-border-color: {{ $active }};
            --bs-btn-disabled-bg: {{ $accent }}; --bs-btn-disabled-border-color: {{ $accent }};
        }
        .btn-outline-primary {
            --bs-btn-color: {{ $accent }}; --bs-btn-border-color: {{ $accent }};
            --bs-btn-hover-bg: {{ $accent }}; --bs-btn-hover-border-color: {{ $accent }}; --bs-btn-hover-color: #fff;
            --bs-btn-active-bg: {{ $active }}; --bs-btn-active-border-color: {{ $active }}; --bs-btn-active-color: #fff;
        }
    </style>
@endif
