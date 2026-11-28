@php
    $accent = \App\Support\Color::isHex($site['accent_color']) ? $site['accent_color'] : '#0e7490';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('pdf.voucher.title', ['code' => $voucher->code]) }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; color: #0f172a; margin: 0; }
        .card { border: 3px solid {{ $accent }}; border-radius: 12pt; padding: 24pt; height: 330pt; }
        .site { color: {{ $accent }}; font-weight: bold; font-size: 14pt; }
        h1 { font-size: 26pt; margin: 12pt 0 4pt; }
        .value { font-size: 34pt; font-weight: bold; color: {{ $accent }}; }
        .code { font-size: 20pt; letter-spacing: 3pt; border: 1px dashed #94a3b8; display: inline-block; padding: 6pt 12pt; margin-top: 10pt; }
        .muted { color: #475569; font-size: 9pt; }
        .message { font-style: italic; margin-top: 10pt; }
    </style>
</head>
<body>
    <div class="card">
        <div class="site">{{ $site['site_name'] }}</div>
        <h1>{{ $voucher->template?->title ?? __('pdf.voucher.voucher') }}</h1>
        @if ($voucher->recipient_name)<div>{{ __('pdf.voucher.for', ['name' => $voucher->recipient_name]) }}</div>@endif
        <div class="value">{{ \App\Support\Money::format($voucher->value_cents) }}</div>
        @if ($voucher->message)<div class="message">„{{ $voucher->message }}“</div>@endif
        <div class="code">{{ $voucher->code }}</div>
        <p class="muted">
            {{ $voucher->valid_until ? __('pdf.voucher.valid_until', ['date' => $voucher->valid_until->isoFormat(__('formats.date_numeric'))]) : __('pdf.voucher.unlimited') }} ·
            {{ __('pdf.voucher.redeem', ['site' => parse_url(config('app.url'), PHP_URL_HOST) ?: $site['site_name']]) }}
            {{ $site['contact_phone'] }} {{ $site['contact_email'] }}
        </p>
    </div>
</body>
</html>
