@props(['title'])
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h2 class="h4 mb-0">{{ $title }}</h2>
    <div class="d-flex gap-2">{{ $slot }}</div>
</div>
