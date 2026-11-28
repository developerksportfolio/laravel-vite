@props(['title' => null])
@php
    // Navigation: Gruppen mit Unterpunkten; Einträge späterer Etappen bleiben deaktiviert.
    $nav = [
        ['label' => __('admin.nav.dashboard'), 'icon' => 'speedometer2', 'route' => 'admin.dashboard'],
        ['label' => __('admin.nav.my_area'), 'id' => 'mein-bereich', 'icon' => 'person-badge', 'ability' => 'trainer-area', 'children' => [
            ['label' => __('admin.nav.my_dates'), 'route' => 'trainer.dates.index'],
            ['label' => __('admin.nav.my_billings'), 'route' => 'trainer.billings.index'],
            ['label' => __('admin.nav.bank'), 'route' => 'trainer.bank.edit'],
        ]],
        ['label' => __('admin.nav.courses'), 'icon' => 'calendar-event', 'route' => 'admin.courses.index', 'ability' => 'manage-content'],
        ['label' => __('admin.nav.master_data'), 'id' => 'stammdaten', 'icon' => 'diagram-3', 'ability' => 'manage-content', 'children' => [
            ['label' => __('admin.nav.sports'), 'route' => 'admin.sports.index'],
            ['label' => __('admin.nav.categories'), 'route' => 'admin.categories.index'],
            ['label' => __('admin.nav.locations'), 'route' => 'admin.locations.index'],
            ['label' => __('admin.nav.trainers'), 'route' => 'admin.trainers.index'],
        ]],
        ['label' => __('admin.nav.content'), 'id' => 'inhalte', 'icon' => 'file-richtext', 'ability' => 'manage-content', 'children' => [
            ['label' => __('admin.nav.pages'), 'route' => 'admin.pages.index'],
            ['label' => __('admin.nav.posts'), 'route' => 'admin.posts.index'],
            ['label' => __('admin.nav.galleries'), 'route' => 'admin.galleries.index'],
        ]],
        ['label' => __('admin.nav.bookings'), 'icon' => 'journal-check', 'route' => 'admin.bookings.index', 'ability' => 'manage-bookings'],
        ['label' => __('admin.nav.persons'), 'icon' => 'people', 'route' => 'admin.persons.index', 'ability' => 'manage-bookings'],
        ['label' => __('admin.nav.payroll'), 'icon' => 'cash-coin', 'route' => 'admin.payroll.index', 'ability' => 'manage-system'],
        ['label' => __('admin.nav.vouchers'), 'id' => 'gutscheine', 'icon' => 'gift', 'ability' => 'manage-bookings', 'children' => [
            ['label' => __('admin.nav.vouchers'), 'route' => 'admin.vouchers.index'],
            ['label' => __('admin.nav.voucher_templates'), 'route' => 'admin.voucher-templates.index'],
        ]],
        ['label' => __('admin.nav.newsletter'), 'id' => 'newsletter', 'icon' => 'envelope', 'ability' => 'manage-bookings', 'children' => [
            ['label' => __('admin.nav.newsletters'), 'route' => 'admin.newsletters.index'],
            ['label' => __('admin.nav.subscribers'), 'route' => 'admin.subscribers.index'],
        ]],
        ['label' => __('admin.nav.settings'), 'icon' => 'gear', 'route' => 'admin.settings.edit', 'ability' => 'manage-system'],
    ];
    $routePattern = fn (string $route) => preg_replace('/\.(index|edit)$/', '.*', $route);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
    @vite(['resources/scss/admin.scss', 'resources/js/admin.js'])
</head>
<body class="bg-body-tertiary">
    <div class="d-lg-flex">
        <aside class="admin-sidebar border-end p-3">
            <div class="d-flex justify-content-between align-items-center mb-lg-4">
            <a href="{{ route('home') }}" class="d-block fs-5 fw-bold text-body">
                {{ $site['site_name'] }}
            </a>
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav"
                        aria-controls="adminNav" aria-expanded="false" aria-label="{{ __('admin.layout.toggle_menu') }}"><i class="bi bi-list" aria-hidden="true"></i> {{ __('common.menu') }}</button>
            </div>
            <div class="collapse d-lg-block mt-3 mt-lg-0" id="adminNav">
            <ul class="nav nav-pills flex-column gap-1">
                @foreach ($nav as $item)
                    @continue(isset($item['ability']) && auth()->user()?->cannot($item['ability']))
                    <li class="nav-item">
                        @if (isset($item['children']))
                            @php
                                $groupId = 'nav-'.$item['id'];
                                $groupActive = collect($item['children'])->contains(fn ($c) => \App\Routing\LocalizedRoutes::has($c['route']) && \App\Routing\LocalizedRoutes::is($routePattern($c['route'])));
                            @endphp
                            <button type="button" @class(['nav-link admin-nav-group w-100 text-start d-flex align-items-center text-body-secondary small text-uppercase fw-semibold mt-2', 'collapsed' => ! $groupActive])
                                    data-bs-toggle="collapse" data-bs-target="#{{ $groupId }}" aria-controls="{{ $groupId }}" aria-expanded="{{ $groupActive ? 'true' : 'false' }}">
                                <i class="bi bi-{{ $item['icon'] }} me-2" aria-hidden="true"></i>
                                <span class="flex-grow-1">{{ $item['label'] }}</span>
                                <i class="bi bi-chevron-down admin-nav-chevron" aria-hidden="true"></i>
                            </button>
                            <ul id="{{ $groupId }}" @class(['nav flex-column ms-3 collapse', 'show' => $groupActive]) data-nav-group @if($groupActive) data-nav-active @endif>
                                @foreach ($item['children'] as $child)
                                    @if (\App\Routing\LocalizedRoutes::has($child['route']))
                                        <li class="nav-item">
                                            <a href="{{ route($child['route']) }}" class="nav-link py-1 @if(\App\Routing\LocalizedRoutes::is($routePattern($child['route']))) active @else text-body @endif">{{ $child['label'] }}</a>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        @elseif (isset($item['route']) && \App\Routing\LocalizedRoutes::has($item['route']))
                            <a href="{{ route($item['route']) }}" class="nav-link @if(\App\Routing\LocalizedRoutes::is($routePattern($item['route']))) active @else text-body @endif">
                                <i class="bi bi-{{ $item['icon'] }} me-2" aria-hidden="true"></i>{{ $item['label'] }}
                            </a>
                        @else
                            <span class="nav-link disabled" aria-disabled="true">
                                <i class="bi bi-{{ $item['icon'] }} me-2" aria-hidden="true"></i>{{ $item['label'] }}
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
            </div>
        </aside>
        <div class="flex-grow-1 admin-main">
            <header class="bg-body border-bottom px-4 py-2 d-flex justify-content-between align-items-center">
                <h1 class="h5 mb-0">{{ $title }}</h1>
                <div class="d-flex align-items-center gap-2">
                    <x-locale-switch />
                    <x-theme-toggle />
                    @auth
                        <span class="small text-body-secondary d-none d-sm-inline">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('common.logout') }}</button>
                        </form>
                    @endauth
                </div>
            </header>
            <main class="p-4">
                <x-flash />
                {{ $slot }}
            </main>
        </div>
    </div>
    @include('partials.confirm-modal')
</body>
</html>
