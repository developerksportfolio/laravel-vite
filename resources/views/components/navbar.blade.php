<nav class="navbar navbar-expand-lg site-header border-bottom sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}">
            @if ($site['logo_path'])
                <img src="{{ Storage::disk('public')->url($site['logo_path']) }}" alt="{{ $site['site_name'] }}" height="32">
            @else
                {{ $site['site_name'] }}
            @endif
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="{{ __('public.nav.toggle') }}">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link @if(\App\Routing\LocalizedRoutes::is('courses.*')) active @endif" href="{{ route('courses.index') }}">{{ __('public.nav.courses') }}</a></li>
                <li class="nav-item"><a class="nav-link @if(\App\Routing\LocalizedRoutes::is('events.*')) active @endif" href="{{ route('events.index') }}">{{ __('public.nav.events') }}</a></li>
                <li class="nav-item"><a class="nav-link @if(\App\Routing\LocalizedRoutes::is('news.*')) active @endif" href="{{ route('news.index') }}">{{ __('public.nav.news') }}</a></li>
                <li class="nav-item"><a class="nav-link @if(\App\Routing\LocalizedRoutes::is('galleries.*')) active @endif" href="{{ route('galleries.index') }}">{{ __('public.nav.gallery') }}</a></li>
                @if (\App\Models\VoucherTemplate::published()->exists())
                    <li class="nav-item"><a class="nav-link @if(\App\Routing\LocalizedRoutes::is('vouchers.*')) active @endif" href="{{ route('vouchers.index') }}">{{ __('public.nav.vouchers') }}</a></li>
                @endif
                @if (in_array('ueber-uns', \App\Support\VisiblePages::slugs(), true))
                <li class="nav-item"><a class="nav-link @if(\App\Routing\LocalizedRoutes::is('pages.show') && request()->route('page') === \App\Routing\LocalizedRoutes::segment('ueber-uns')) active @endif" href="{{ route('pages.show', 'ueber-uns') }}">{{ __('public.nav.about') }}</a></li>
                @endif
            </ul>
            <div class="d-flex align-items-center gap-2">
                {{-- Am Handy stehen die Knöpfe links im aufgeklappten Menü: dort linksbündig öffnen, sonst ragt das Menü aus dem Bild. --}}
                <x-locale-switch menu-align="dropdown-menu-lg-end" />
                <x-theme-toggle menu-align="dropdown-menu-lg-end" />
                @auth
                    <div class="dropdown">
                        <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1"></i>{{ auth()->user()->name }}
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            @if (\App\Routing\LocalizedRoutes::has('account'))
                                <li><a class="dropdown-item" href="{{ route('account') }}">{{ __('public.nav.account') }}</a></li>
                            @endif
                            @if (\App\Routing\LocalizedRoutes::has('admin.dashboard'))
                                @can('access-admin')
                                    <li><a class="dropdown-item" href="{{ \App\Routing\LocalizedRoutes::urlFor(auth()->user()?->preferredLocale() ?? app()->getLocale(), 'admin.dashboard') }}">{{ __('public.nav.admin') }}</a></li>
                                @endcan
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item">{{ __('common.logout') }}</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    @if (\App\Routing\LocalizedRoutes::has('login'))
                        <a class="btn btn-primary" href="{{ route('login') }}">{{ __('common.login') }}</a>
                    @endif
                @endauth
            </div>
        </div>
    </div>
</nav>
