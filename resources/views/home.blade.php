@php
    // Hintergrund der Startseite (Einstellungen): Bild als Hintergrund/Vorschau, Video optional darüber.
    $heroImage = $site['home_hero_image'] ?? null;
    $heroVideo = $site['home_hero_video'] ?? null;
    $heroImageUrl = $heroImage ? Storage::disk('public')->url($heroImage) : null;
    $hasMedia = $heroImageUrl || $heroVideo;
@endphp
<x-layouts.public>
    <section @class(['hero hero--home', 'hero--media' => $hasMedia])
             @if ($heroImageUrl) style="--hero-image: url('{{ $heroImageUrl }}')" @endif>
        @if ($heroVideo)
            {{-- media: am Handy und bei „Bewegung reduzieren“ wird das Video gar nicht erst geladen. --}}
            <video class="hero-video" autoplay muted loop playsinline aria-hidden="true" @if ($heroImageUrl) poster="{{ $heroImageUrl }}" @endif>
                <source src="{{ Storage::disk('public')->url($heroVideo) }}" type="{{ str_ends_with($heroVideo, '.webm') ? 'video/webm' : 'video/mp4' }}"
                        media="(min-width: 768px) and (prefers-reduced-motion: no-preference)">
            </video>
            <button type="button" class="btn btn-sm btn-dark hero-video-toggle" data-hero-video-toggle
                    data-label-pause="{{ __('public.home.video_pause') }}" data-label-play="{{ __('public.home.video_play') }}"
                    aria-label="{{ __('public.home.video_pause') }}"><i class="bi bi-pause-fill" aria-hidden="true"></i></button>
        @endif
        @if ($hasMedia)<div class="hero-overlay" aria-hidden="true"></div>@endif
        <div class="container position-relative">
            <div class="row">
                <div class="col-lg-8">
                    <h1 class="fs-1 fw-bold mb-2">{{ $site['home_title'] }}<br>{{ __('public.home.title_suffix') }}</h1>
                    <div class="lead hero-lead mb-3">
                        @if ($homeText = \App\Support\Html::clean($site['home_text']))
                            {!! $homeText !!}
                        @else
                            {{ __('public.home.default_text') }}
                        @endif
                    </div>
                    <form method="GET" action="{{ route('courses.index') }}" role="search" class="d-flex flex-column flex-sm-row gap-2">
                        <label for="q" class="visually-hidden">{{ __('public.home.search_label') }}</label>
                        <input type="search" id="q" name="q" class="form-control form-control-lg" placeholder="{{ __('public.home.search_placeholder') }}">
                        <button type="submit" class="btn btn-primary btn-lg px-4">{{ __('common.search') }}</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <section class="container pt-4 pb-5">
        <div class="d-flex justify-content-between align-items-baseline mb-3">
            <h2 class="h4 mb-0">{{ __('public.home.popular') }}</h2>
            @if ($courses->isNotEmpty())
                <a href="{{ route('courses.index') }}">{{ __('public.home.all_courses') }} <i class="bi bi-arrow-right"></i></a>
            @endif
        </div>
        @if ($courses->isEmpty())
            <x-empty-state :text="__('public.home.no_courses')" />
        @else
            <div class="row g-4">
                @foreach ($courses as $course)
                    <div class="col-sm-6 col-lg-4"><x-course-card :course="$course" /></div>
                @endforeach
            </div>
        @endif
    </section>

    @if ($news->isNotEmpty())
        <section class="container pb-5">
            <div class="d-flex justify-content-between align-items-baseline mb-4">
                <h2 class="h4 mb-0">{{ __('public.home.news') }}</h2>
                <a href="{{ route('news.index') }}">{{ __('public.home.all_news') }} <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="row g-4">
                @foreach ($news as $post)
                    <div class="col-sm-6 col-lg-4"><x-post-card :post="$post" /></div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($events->isNotEmpty())
        <section class="container pb-5">
            <div class="d-flex justify-content-between align-items-baseline mb-4">
                <h2 class="h4 mb-0">{{ __('public.home.events') }}</h2>
                <a href="{{ route('events.index') }}">{{ __('public.home.all_events') }} <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="row g-4">
                @foreach ($events as $post)
                    <div class="col-sm-6 col-lg-4"><x-post-card :post="$post" /></div>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.public>
