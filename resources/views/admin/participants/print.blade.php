<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('admin.participants.list_title', ['course' => $date->course->title]) }}</title>
    @vite(['resources/js/print.js'])
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #0f172a; margin: 24px; font-size: 14px; }
        h1 { font-size: 22px; margin: 0 0 4px; } h2 { font-size: 16px; margin-top: 24px; }
        .meta { color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; }
        .sign { width: 25%; }
        .toolbar { margin-bottom: 16px; display: flex; gap: 8px; }
        .toolbar button, .toolbar a { font: inherit; padding: 6px 12px; border: 1px solid #94a3b8; border-radius: 6px; background: #fff; color: inherit; text-decoration: none; cursor: pointer; }
        @media print { .toolbar { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" data-print>{{ __('admin.participants.print') }}</button>
        <a href="{{ route('admin.courses.dates.participants.index', [$date->course, $date]) }}">{{ __('common.back') }}</a>
    </div>
    @include('admin.participants._list')
</body>
</html>
