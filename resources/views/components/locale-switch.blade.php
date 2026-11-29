@props(['menuAlign' => 'dropdown-menu-end'])
@php $current = app()->getLocale(); @endphp
<div class="dropdown">
    <button class="btn btn-link nav-link dropdown-toggle px-2 text-uppercase small fw-semibold" type="button" data-bs-toggle="dropdown" aria-expanded="false"
            aria-label="{{ __('common.language') }}">{{ $current }}</button>
    <ul class="dropdown-menu {{ $menuAlign }}">
        @foreach (\App\Support\Locale::available() as $locale)
            <li>
                <a href="{{ \App\Routing\LocalizedRoutes::switchUrl($locale) }}" @class(['dropdown-item', 'active' => $locale === $current])
                   hreflang="{{ $locale }}" lang="{{ $locale }}" @if ($locale === $current) aria-current="true" @endif>{{ \App\Support\Locale::label($locale) }}</a>
            </li>
        @endforeach
    </ul>
</div>
