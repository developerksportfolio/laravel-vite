@props(['title', 'subtitle' => null, 'trail' => [], 'crumb' => null])
@php
    // Gleicher Look wie die Startseite: deren Hintergrundbild (falls gesetzt) mit dunklem Verlauf, sonst heller Verlauf.
    $heroImage = $site['home_hero_image'] ?? null;
    $heroImageUrl = is_string($heroImage) && $heroImage !== '' ? Storage::disk('public')->url($heroImage) : null;
@endphp
<section @class(['hero hero--home', 'hero--media' => $heroImageUrl])
         @if ($heroImageUrl) style="--hero-image: url('{{ $heroImageUrl }}')" @endif>
    @if ($heroImageUrl)<div class="hero-overlay" aria-hidden="true"></div>@endif
    <div class="container position-relative">
        {{ $slot }}
        <h1 class="display-6 fw-bold mb-1">{{ $title }}</h1>
        @if ($subtitle)
            <p class="lead hero-lead mb-0">{{ $subtitle }}</p>
        @endif
    </div>
</section>
{{-- Brotkrumen zwischen Seitenkopf und Inhalt: Home / … / aktuelle Seite --}}
<div class="container pt-4">
    <x-breadcrumb :items="[[__('public.nav.home'), route('home')], ...$trail, [$crumb ?? $title, null]]" />
</div>
