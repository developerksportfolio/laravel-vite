@php $accent = \App\Support\Color::isHex($site['accent_color']) ? $site['accent_color'] : '#0e7490'; @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $newsletter->subject }}</title></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f5f9;padding:24px 0;">
        <tr><td align="center">
            <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;">
                <tr><td style="padding:20px 28px;border-bottom:3px solid {{ $accent }};font-weight:bold;font-size:20px;color:{{ $accent }};">{{ $site['site_name'] }}</td></tr>
                <tr><td style="padding:24px 28px;font-size:15px;line-height:1.6;">
                    <h1 style="font-size:22px;margin:0 0 16px;">{{ $newsletter->subject }}</h1>
                    {!! $newsletter->body !!}
                    @if ($voucher)
                        <div style="margin-top:24px;padding:16px;border:2px dashed {{ $accent }};border-radius:8px;text-align:center;">
                            <div style="font-size:13px;color:#475569;">{{ __('pdf.newsletter.voucher') }}</div>
                            <div style="font-size:26px;font-weight:bold;color:{{ $accent }};">{{ \App\Support\Money::format($voucher->value_cents) }}</div>
                            <div style="font-size:20px;letter-spacing:3px;margin-top:6px;">{{ $voucher->code }}</div>
                            @if ($voucher->valid_until)<div style="font-size:12px;color:#475569;margin-top:6px;">{{ __('pdf.newsletter.valid_until', ['date' => $voucher->valid_until->isoFormat(__('formats.date_numeric'))]) }}</div>@endif
                        </div>
                    @endif
                </td></tr>
                <tr><td style="padding:16px 28px;font-size:12px;color:#64748b;border-top:1px solid #e2e8f0;">
                    {{ $site['site_name'] }} · {{ $site['contact_address'] }}<br>
                    {{ __('pdf.newsletter.why') }}
                    <a href="{{ $unsubscribeUrl }}" style="color:#64748b;">{{ __('pdf.newsletter.unsubscribe') }}</a>.
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
