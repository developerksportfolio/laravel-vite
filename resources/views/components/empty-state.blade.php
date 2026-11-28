@props(['icon' => 'calendar2-week', 'text'])
<div {{ $attributes->class(['text-center text-body-secondary border rounded-3 py-5 px-3']) }}>
    <i class="bi bi-{{ $icon }} fs-1 d-block mb-2" aria-hidden="true"></i>
    {{ $text }}
    {{ $slot }}
</div>
