{{-- Weg zurück im Seitenkopf: [['Label', 'URL'], …] – letzter Eintrag ohne URL = aktuelle Seite. --}}
@props(['items'])
<nav aria-label="{{ __('public.courses.breadcrumb') }}" {{ $attributes->class(['small']) }}>
    <ol class="breadcrumb mb-0">
        @foreach ($items as [$label, $url])
            @if ($url)
                <li class="breadcrumb-item"><a href="{{ $url }}">{{ $label }}</a></li>
            @else
                <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
            @endif
        @endforeach
    </ol>
</nav>
