@props(['menuAlign' => 'dropdown-menu-end'])
<div class="dropdown">
    <button class="btn btn-link nav-link px-2 dropdown-toggle" type="button" data-bs-toggle="dropdown"
            aria-expanded="false" aria-label="{{ __('public.theme.choose') }}">
        <i class="bi bi-circle-half" aria-hidden="true"></i>
    </button>
    <ul class="dropdown-menu {{ $menuAlign }}">
        <li><button type="button" class="dropdown-item" data-theme-value="light"><i class="bi bi-sun me-2"></i>{{ __('public.theme.light') }}</button></li>
        <li><button type="button" class="dropdown-item" data-theme-value="dark"><i class="bi bi-moon-stars me-2"></i>{{ __('public.theme.dark') }}</button></li>
        <li><button type="button" class="dropdown-item" data-theme-value="auto"><i class="bi bi-circle-half me-2"></i>{{ __('public.theme.auto') }}</button></li>
    </ul>
</div>
