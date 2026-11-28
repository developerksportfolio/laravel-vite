@php use App\Support\Money; $open = $stats->openPayments(); @endphp
<x-layouts.admin :title="__('admin.dashboard.title')">
    <x-admin.page-header :title="__('admin.dashboard.title')" />
    @php
        $cards = [
            [__('admin.dashboard.bookings_today'), $stats->bookingsToday(), null, route('admin.bookings.index')],
            [__('admin.dashboard.bookings_week'), $stats->bookingsThisWeek(), null, route('admin.bookings.index')],
            [__('admin.dashboard.full_dates'), $stats->fullUpcomingDates(), __('admin.dashboard.upcoming'), null],
            [__('admin.dashboard.open_payments'), $open['count'], Money::format($open['cents']), route('admin.bookings.index', ['zahlung' => 'offen'])],
            [__('admin.dashboard.waitlist'), $stats->waitlistUpcoming(), __('admin.dashboard.in_upcoming'), route('admin.bookings.index', ['status' => 'waitlist'])],
        ];
        if (auth()->user()->can('manage-system')) {
            $cards[] = [__('admin.dashboard.submitted_billings'), $stats->submittedBillings(), __('admin.dashboard.trainers'), route('admin.payroll.index', ['status' => 'submitted'])];
        }
    @endphp
    <div class="row g-3 mb-4">
        @foreach ($cards as [$label, $value, $sub, $link])
            <div class="col-sm-6 col-xl-4 col-xxl-2">
                <div class="card border-0 shadow-sm h-100 position-relative">
                    <div class="card-body">
                        <div class="small text-body-secondary">{{ $label }}</div>
                        <div class="fs-3 fw-bold">{{ $value }}</div>
                        @if ($sub)<div class="small text-body-secondary">{{ $sub }}</div>@endif
                        @if ($link)<a href="{{ $link }}" class="stretched-link" aria-label="{{ __('admin.dashboard.view', ['label' => $label]) }}"></a>@endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="row g-4">
        <div class="col-lg-7">
            <h3 class="h6 text-body-secondary">{{ __('admin.dashboard.next_dates') }}</h3>
            <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
                <thead><tr><th>{{ __('admin.dashboard.col_date') }}</th><th>{{ __('admin.dashboard.col_location') }}</th><th>{{ __('admin.dashboard.col_booked') }}</th><th>{{ __('admin.dashboard.waitlist') }}</th></tr></thead>
                <tbody>
                    @forelse ($stats->nextDates() as $date)
                        <tr>
                            <td>
                                @can('manage-bookings')<a href="{{ route('admin.courses.dates.participants.index', [$date->course_id, $date]) }}" class="fw-semibold">{{ $date->course->title }}</a>@else {{ $date->course->title }} @endcan
                                <div class="small text-body-secondary">{{ $date->starts_on->isoFormat(__('formats.date_weekday_day_month_short')) }}@if ($date->time_from) · {{ substr($date->time_from, 0, 5) }} {{ __('formats.time_suffix') }} @endif</div>
                            </td>
                            <td class="small">{{ $date->location?->name ?? '–' }}</td>
                            <td>{{ $date->confirmedCount() }} / {{ $date->capacity }}@if ($date->capacity > 0 && $date->confirmedCount() >= $date->capacity) <span class="badge text-bg-danger">{{ __('admin.dashboard.full') }}</span>@endif</td>
                            <td>{{ $date->waitlistCount() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-body-secondary py-3">{{ __('admin.dashboard.no_dates') }}</td></tr>
                    @endforelse
                </tbody>
            </table></div></div>
        </div>
        <div class="col-lg-5">
            <h3 class="h6 text-body-secondary">{{ __('admin.dashboard.latest_bookings') }}</h3>
            <div class="card border-0 shadow-sm"><ul class="list-group list-group-flush">
                @forelse ($stats->latestBookings() as $booking)
                    <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                        <div>
                            @can('manage-bookings')<a href="{{ route('admin.bookings.show', $booking) }}" class="fw-semibold">{{ $booking->participant->full_name }}</a>@else {{ $booking->participant->full_name }} @endcan
                            <div class="small text-body-secondary">{{ $booking->courseDate->course->title }} · {{ $booking->created_at?->diffForHumans() }}</div>
                        </div>
                        <x-admin.booking-status :booking="$booking" />
                    </li>
                @empty
                    <li class="list-group-item text-body-secondary">{{ __('admin.dashboard.no_bookings') }}</li>
                @endforelse
            </ul></div>
        </div>
    </div>
</x-layouts.admin>
