@php
    $link = fn (string $route, string $label, mixed $param = null) => \App\Routing\LocalizedRoutes::has($route)
        ? '<li><a class="text-body-secondary link-underline-opacity-0 link-underline-opacity-100-hover" href="'.e(route($route, $param)).'">'.e($label).'</a></li>'
        : '';
    $phone = $site['contact_phone'] ? preg_replace('/[^+\d]/', '', $site['contact_phone']) : null;
@endphp
<footer class="site-footer border-top mt-5 pt-5 pb-4 small">
    <div class="container">
        {{-- Spalten so breit wie ihr Inhalt, freier Platz gleichmäßig dazwischen (ab lg). --}}
        <div class="row g-4 justify-content-lg-between">
            <div class="col-md-6 col-lg-auto">
                <a href="{{ route('home') }}" class="fs-5 fw-bold text-body d-inline-block mb-2">
                    {{ $site['site_name'] }}
                </a>
                <p class="text-body-secondary">{{ $site['tagline'] }}</p>
                <ul class="list-unstyled text-body-secondary mb-0">
                    @if ($site['contact_address'])
                        <li><i class="bi bi-geo-alt me-2" aria-hidden="true"></i>{{ $site['contact_address'] }}</li>
                    @endif
                    @if ($phone)
                        <li><i class="bi bi-telephone me-2" aria-hidden="true"></i><a class="text-body-secondary link-underline-opacity-0 link-underline-opacity-100-hover" href="tel:{{ $phone }}">{{ $site['contact_phone'] }}</a></li>
                    @endif
                    @if ($site['contact_email'])
                        <li><i class="bi bi-envelope me-2" aria-hidden="true"></i><a class="text-body-secondary link-underline-opacity-0 link-underline-opacity-100-hover" href="mailto:{{ $site['contact_email'] }}">{{ $site['contact_email'] }}</a></li>
                    @endif
                </ul>
            </div>
            <div class="col-6 col-md-3 col-lg-auto">
                <h2 class="h6 fw-bold">{{ __('public.footer.offer') }}</h2>
                <ul class="list-unstyled d-grid gap-1">
                    {!! $link('courses.index', __('public.nav.courses')) !!}
                    {!! $link('events.index', __('public.nav.events')) !!}
                    {!! $link('news.index', __('public.nav.news')) !!}
                    {!! $link('jobs.index', __('public.footer.jobs')) !!}
                    {!! $link('galleries.index', __('public.nav.gallery')) !!}
                    {!! $link('vouchers.index', __('public.nav.vouchers')) !!}
                </ul>
            </div>
            <div class="col-6 col-md-3 col-lg-auto">
                <h2 class="h6 fw-bold">{{ __('public.footer.info') }}</h2>
                <ul class="list-unstyled d-grid gap-1">
                    @foreach (array_intersect(['ueber-uns', 'downloads', 'partner', 'links', 'impressum', 'agb', 'datenschutz'], \App\Support\VisiblePages::slugs()) as $slug)
                        {!! $link('pages.show', __('public.pages.'.$slug), $slug) !!}
                    @endforeach
                </ul>
            </div>
            <div class="col-md-6 col-lg-3">
                <h2 class="h6 fw-bold">{{ __('public.footer.newsletter') }}</h2>
                <p class="text-body-secondary">{{ __('public.footer.newsletter_text') }}</p>
                @include('newsletter._form', ['suffix' => 'footer'])
            </div>
        </div>
        <div class="border-top mt-4 pt-3 text-body-secondary">&copy; {{ date('Y') }} {{ $site['site_name'] }}</div>
    </div>
</footer>
