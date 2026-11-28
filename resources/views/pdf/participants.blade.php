<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('pdf.participants.title') }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: #0f172a; }
        .site { color: #475569; font-size: 9pt; margin-bottom: 8pt; }
        h1 { font-size: 16pt; margin: 0 0 4pt; color: {{ \App\Support\Color::isHex($site['accent_color']) ? $site['accent_color'] : '#0e7490' }}; }
        h2 { font-size: 12pt; margin-top: 18pt; }
        .meta { color: #475569; font-size: 9pt; }
        table { width: 100%; border-collapse: collapse; margin-top: 8pt; }
        th, td { border: 1px solid #cbd5e1; padding: 5pt; text-align: left; }
        th { background: #f1f5f9; }
        .nr { width: 8%; } .sign { width: 25%; }
    </style>
</head>
<body>
    <div class="site">{{ $site['site_name'] }}</div>
    @include('admin.participants._list')
</body>
</html>
