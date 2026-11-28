@php
    use App\Enums\BookingStatus;
    $date = $booking->courseDate;
    $muted = $muted ?? false;
@endphp
<div class="card border-0 shadow-sm mb-3 @if($muted) opacity-75 @endif">
    <div class="card-body row g-2 align-items-center">
        <div class="col-md-6">
            <h3 class="h6 mb-1"><a href="{{ route('courses.show', $date->course) }}" class="text-body">{{ $date->course->title }}</a></h3>
            <div class="small text-body-secondary">
                <i class="bi bi-person me-1" aria-hidden="true"></i>{{ $booking->participant->full_name }}
                · {{ $date->starts_on->isoFormat(__('formats.date')) }}@if ($date->time_from), {{ substr($date->time_from, 0, 5) }} {{ __('formats.time_suffix') }} @endif
                @if ($date->location) · {{ $date->location->city }} @endif
            </div>
        </div>
        <div class="col-md-6 d-flex flex-wrap gap-2 justify-content-md-end align-items-center">
            @if ($booking->status === BookingStatus::Waitlist)
                <span class="badge badge-waitlist">{{ __('account.card.waitlist', ['position' => $booking->waitlist_position]) }}</span>
            @elseif ($booking->status === BookingStatus::Cancelled)
                <span class="badge text-bg-secondary">{{ \App\Enums\BookingStatus::Cancelled->label() }}</span>
            @else
                <span class="badge badge-free">{{ \App\Enums\BookingStatus::Confirmed->label() }}</span>
            @endif

            @if ($actions ?? false)
                <a href="{{ route('account.bookings.pdf', $booking) }}" class="btn btn-sm btn-outline-primary" target="_blank"><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>PDF</a>
                @if ($booking->isCancellableOnline())
                    <form method="POST" action="{{ route('account.bookings.cancel', $booking) }}"
                          data-confirm="{{ __('account.card.confirm_cancel', ['name' => $booking->participant->full_name]) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('account.card.cancel') }}</button>
                    </form>
                @else
                    <span class="small text-body-secondary">
                        {{ __('account.card.cancel_via_us') }}
                        @if ($site['contact_email'])
                            – <a href="mailto:{{ $site['contact_email'] }}">{{ $site['contact_email'] }}</a>
                        @endif
                    </span>
                @endif
            @endif
        </div>
    </div>
</div>
