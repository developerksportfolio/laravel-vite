@props(['course'])
@php
    $date = $course->nextDate;
    $availability = $date?->availability();
    $free = $date?->freeSpots();
    $badge = match ($availability) {
        \App\Enums\Availability::Free => trans_choice('public.spots_free', (int) $free),
        \App\Enums\Availability::AlmostFull => trans_choice('public.spots_free', (int) $free).' · '.$availability->label(),
        null => null,
        default => $availability->label(),
    };
@endphp
<article class="card h-100 border-0 shadow-sm overflow-hidden">
    <x-image :path="$course->coverImagePath()" :alt="$course->title" class="card-img-top" />
    <div class="card-body d-flex flex-column">
        @if ($course->category)
            <div class="small text-body-secondary mb-1">{{ $course->category->name }}</div>
        @endif
        <h3 class="h5 card-title mb-2">
            <a href="{{ route('courses.show', $course) }}" class="stretched-link text-body">{{ $course->title }}</a>
        </h3>
        @if ($date)
            <p class="small text-body-secondary mb-3">
                <i class="bi bi-calendar-event me-1" aria-hidden="true"></i>{{ __('public.card.from', ['date' => $date->starts_on->isoFormat(__('formats.date_weekday_day_month'))]) }}
                @if ($date->time_from) · {{ substr($date->time_from, 0, 5) }} @endif
                @if ($date->location) · {{ $date->location->city }} @endif
            </p>
            <div class="mt-auto d-flex justify-content-between align-items-center gap-2">
                <span class="badge {{ $availability->badgeClass() }} fw-semibold">{{ $badge }}</span>
                @if ($date->price_cents !== null)
                    <span class="fw-semibold">{{ \App\Support\Money::format($date->price_cents) }}</span>
                @endif
            </div>
        @endif
    </div>
</article>
