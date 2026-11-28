@props(['booking'])
@php
    $color = match ($booking->status) {
        \App\Enums\BookingStatus::Confirmed => 'success',
        \App\Enums\BookingStatus::Waitlist => 'warning',
        \App\Enums\BookingStatus::Cancelled => 'secondary',
    };
@endphp
<span class="badge text-bg-{{ $color }}">{{ $booking->status->label() }}@if ($booking->status === \App\Enums\BookingStatus::Waitlist && $booking->waitlist_position) · {{ __('admin.components.waitlist_position', ['position' => $booking->waitlist_position]) }}@endif</span>
