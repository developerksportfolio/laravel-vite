@props(['path' => null, 'alt' => '', 'ratio' => '16x9'])
@if ($path)
    <div {{ $attributes->class(["ratio ratio-{$ratio} overflow-hidden"]) }}>
        <img src="{{ Storage::disk('public')->url($path) }}" alt="{{ $alt }}" loading="lazy" class="object-fit-cover w-100 h-100">
    </div>
@else
    <div {{ $attributes->class(["ratio ratio-{$ratio} image-placeholder"]) }} role="img" aria-label="{{ $alt }}">
        <div class="d-flex align-items-center justify-content-center">
            <i class="bi bi-image fs-1" aria-hidden="true"></i>
        </div>
    </div>
@endif
