@php
    use App\Enums\Availability;
    use App\Support\Money;
@endphp
<x-layouts.public :title="$course->title" :description="$course->summary">
    <x-admin.draft-banner :published="$course->is_published" />
    <x-page-header :title="$course->title" :subtitle="$course->summary"
        :trail="array_values(array_filter([[__('public.courses.title'), route('courses.index')], $course->category ? [$course->category->name, route('courses.index', ['kategorie' => $course->category->slug])] : null]))" />

    <div class="container py-4">
        <div class="row g-5">
            <div class="col-lg-6">
                <x-image :path="$course->coverImagePath()" :alt="$course->title" class="rounded-3" />

            </div>

            <aside class="col-lg-6">
                {{-- Innenabstand wie die Bestellkarte bei Gutscheinen: erster Text auf Höhe des Bildes --}}
                <div class="card border-0 shadow-sm py-2">
                    <ul class="list-group list-group-flush">
                        @if ($course->age_group)
                            <li class="list-group-item"><i class="bi bi-people me-2 text-primary"></i><span class="text-body-secondary">{{ __('public.courses.age_label') }}</span> {{ $course->age_group }}</li>
                        @endif
                        @if ($course->duration)
                            <li class="list-group-item"><i class="bi bi-hourglass-split me-2 text-primary"></i><span class="text-body-secondary">{{ __('public.courses.duration') }}</span> {{ $course->duration }}</li>
                        @endif
                        @if ($course->certificate)
                            <li class="list-group-item"><i class="bi bi-award me-2 text-primary"></i><span class="text-body-secondary">{{ __('public.courses.certificate') }}</span> {{ $course->certificate }}</li>
                        @endif
                    </ul>
                </div>

                {{-- Kursinhalte rechts unter den Kurzinfos --}}
                @foreach (['description' => __('public.courses.description'), 'goal' => __('public.courses.goal'), 'requirements' => __('public.courses.requirements')] as $field => $heading)
                    @if ($course->{$field})
                        <section class="mt-4">
                            <h2 class="h5">{{ $heading }}</h2>
                            <div class="content">{!! $course->{$field} !!}</div>
                        </section>
                    @endif
                @endforeach
            </aside>
        </div>

        <section class="mt-4" id="termine">
            <h2 class="h4 mb-3">{{ __('public.courses.dates') }}</h2>
            @forelse ($course->upcomingDates as $date)
                @php
                    $availability = $date->availability();
                    $free = $date->freeSpots();
                @endphp
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body row g-3 align-items-center">
                        <div class="col-md-4">
                            <div class="fw-semibold">
                                {{ $date->starts_on->isoFormat(__('formats.date_day_month')) }}@if ($date->ends_on) – {{ $date->ends_on->isoFormat(__('formats.date')) }}@else {{ $date->starts_on->year }}@endif
                            </div>
                            <div class="small text-body-secondary">
                                {{ $date->weekday_name ?? $date->starts_on->isoFormat(__('formats.weekday')) }}
                                @if ($date->time_from) · {{ substr($date->time_from, 0, 5) }}@if ($date->time_to)–{{ substr($date->time_to, 0, 5) }}@endif {{ __('formats.time_suffix') }} @endif
                            </div>
                        </div>
                        <div class="col-md-4 small">
                            @if ($date->location)
                                <div><i class="bi bi-geo-alt me-1"></i>{{ $date->location->address }}</div>
                            @endif
                            @if ($date->trainer)
                                <div><i class="bi bi-person me-1"></i>{{ $date->trainer->full_name }}</div>
                            @endif
                        </div>
                        <div class="col-md-4 d-flex flex-wrap align-items-center justify-content-md-end gap-2">
                            @if ($date->price_cents !== null)
                                <span class="fw-semibold">{{ Money::format($date->price_cents) }}</span>
                            @endif
                            <span class="badge {{ $availability->badgeClass() }}">
                                {{ in_array($availability, [Availability::Free, Availability::AlmostFull], true) ? trans_choice('public.spots_free', (int) $free) : $availability->label() }}
                            </span>
                            @if (! $date->is_bookable_online)
                                <span class="small text-body-secondary">{{ __('public.courses.on_site_only') }}</span>
                            @elseif ($availability === Availability::Full)
                                <button type="button" class="btn btn-secondary" disabled>{{ __('public.courses.full') }}</button>
                            @elseif ($availability === Availability::Waitlist)
                                <a href="{{ route('bookings.create', $date) }}" class="btn btn-outline-primary">{{ __('public.courses.waitlist') }}</a>
                            @else
                                <a href="{{ route('bookings.create', $date) }}" class="btn btn-primary">{{ __('public.courses.book') }}</a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <x-empty-state :text="__('public.courses.no_dates')" />
            @endforelse
        </section>
    </div>
</x-layouts.public>
