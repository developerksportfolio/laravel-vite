@php
    $tabs = [
        ['account', __('account.nav.bookings'), 'journal-check'],
        ['account.participants.index', __('account.nav.participants'), 'people'],
        ['account.vouchers.index', __('account.nav.vouchers'), 'gift'],
        ['account.profile.edit', __('account.nav.profile'), 'person-gear'],
    ];
@endphp
<ul class="nav nav-underline mb-4">
    @foreach ($tabs as [$route, $label, $icon])
        @if (\App\Routing\LocalizedRoutes::has($route))
            <li class="nav-item">
                <a class="nav-link @if(\App\Routing\LocalizedRoutes::is($route === 'account' ? 'account' : str_replace(['.index', '.edit'], '.*', $route))) active @endif" href="{{ route($route) }}">
                    <i class="bi bi-{{ $icon }} me-1" aria-hidden="true"></i>{{ $label }}
                </a>
            </li>
        @endif
    @endforeach
</ul>
