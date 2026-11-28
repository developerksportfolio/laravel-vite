@php
    $date = $booking->courseDate;
    $status = $booking->status === \App\Enums\BookingStatus::Waitlist
        ? __('pdf.booking.waitlist_status', ['position' => $booking->waitlist_position])
        : $booking->status->label();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('pdf.booking.title', ['id' => $booking->id]) }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 11pt; color: #0f172a; }
        h1 { font-size: 18pt; color: {{ \App\Support\Color::isHex($site['accent_color']) ? $site['accent_color'] : '#0e7490' }}; margin: 0 0 4pt; }
        .muted { color: #475569; font-size: 9pt; }
        table { width: 100%; border-collapse: collapse; margin-top: 14pt; }
        th { text-align: left; width: 35%; color: #475569; font-weight: normal; padding: 6pt 0; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        td { padding: 6pt 0; border-bottom: 1px solid #e2e8f0; }
        .footer { margin-top: 30pt; font-size: 9pt; color: #475569; }
    </style>
</head>
<body>
    <h1>{{ $site['site_name'] }}</h1>
    <div class="muted">{{ $site['contact_address'] }} {{ $site['contact_phone'] ? '· '.$site['contact_phone'] : '' }} {{ $site['contact_email'] ? '· '.$site['contact_email'] : '' }}</div>

    <h2 style="font-size: 14pt; margin-top: 24pt;">{{ $booking->status === \App\Enums\BookingStatus::Waitlist ? __('pdf.booking.waitlist_heading') : __('pdf.booking.heading') }} #{{ $booking->id }}</h2>

    <table>
        <tr><th>{{ __('pdf.booking.course') }}</th><td>{{ $date->course->title }}</td></tr>
        <tr><th>{{ __('pdf.booking.participant') }}</th><td>{{ $booking->participant->full_name }}</td></tr>
        <tr><th>{{ __('pdf.booking.status') }}</th><td>{{ $status }}</td></tr>
        <tr><th>{{ __('pdf.booking.period') }}</th><td>{{ $date->starts_on->isoFormat(__('formats.date')) }}@if ($date->ends_on) – {{ $date->ends_on->isoFormat(__('formats.date')) }}@endif</td></tr>
        <tr><th>{{ __('pdf.booking.schedule') }}</th><td>{{ $date->weekday_name ?? $date->starts_on->isoFormat(__('formats.weekday')) }}@if ($date->time_from), {{ substr($date->time_from, 0, 5) }}@if ($date->time_to)–{{ substr($date->time_to, 0, 5) }}@endif {{ __('formats.time_suffix') }} @endif</td></tr>
        @if ($date->location)
            <tr><th>{{ __('pdf.booking.location') }}</th><td>{{ $date->location->address }}</td></tr>
        @endif
        @if ($date->trainer)
            <tr><th>{{ __('pdf.booking.trainer') }}</th><td>{{ $date->trainer->full_name }}</td></tr>
        @endif
        @if ($date->price_cents !== null)
            <tr><th>{{ __('pdf.booking.price') }}</th><td>{{ \App\Support\Money::format($date->price_cents) }}</td></tr>
        @endif
        <tr><th>{{ __('pdf.booking.free_cancel') }}</th><td>{{ __('pdf.booking.until', ['date' => $date->cancellationDeadline()->copy()->subDay()->isoFormat(__('formats.date'))]) }}</td></tr>
    </table>

    <div class="footer">{{ __('pdf.booking.footer', ['date' => ($booking->terms_accepted_at ?? $booking->created_at)?->isoFormat(__('formats.datetime_long')), 'suffix' => __('formats.time_suffix')]) }}</div>
</body>
</html>
