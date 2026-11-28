@props(['booking'])
@php $status = $booking->paymentStatus(); @endphp
<span class="badge text-bg-{{ $status->badge() }}">{{ $status->label() }}</span>
@if ($booking->openCents() > 0)
    <span class="small text-body-secondary text-nowrap">{{ \App\Support\Money::format($booking->openCents()) }}</span>
@endif
