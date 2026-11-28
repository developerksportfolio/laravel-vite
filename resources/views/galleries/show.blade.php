@php
    use App\Enums\GalleryItemType;

    // Nur darstellbare Einträge: Fotos mit Datei, Videos nur mit https-Link.
    $items = $gallery->items->filter(fn ($item) => $item->type === GalleryItemType::Photo
        ? (bool) $item->path
        : str_starts_with((string) $item->url, 'https://'));
    // Direkt verlinkte Videodateien (MP4/WebM) spielen in der Lightbox; YouTube & Co. bleiben Links (keine Einbettung).
    $isVideoFile = fn ($item) => $item->type !== GalleryItemType::Photo
        && (bool) preg_match('~\.(mp4|webm|m4v)$~i', (string) parse_url((string) $item->url, PHP_URL_PATH));
    // Einträge der Lightbox – ihr Index ist die Position im Slider.
    $photos = $items->filter(fn ($item) => $item->type === GalleryItemType::Photo || $isVideoFile($item))->values();
    $photoIndex = $photos->pluck('id')->flip();
@endphp
<x-layouts.public :title="$gallery->title">
    <x-admin.draft-banner :published="$gallery->is_published" />
    <x-page-header :title="$gallery->title" :subtitle="$gallery->taken_on?->isoFormat(__('formats.date'))"
        :trail="[[__('public.galleries.title'), route('galleries.index')]]" />
    <div class="container py-4">
        @if ($gallery->description)
            <div class="content mb-4">{!! $gallery->description !!}</div>
        @endif

        @if ($items->isEmpty())
            <x-empty-state icon="images" :text="__('public.galleries.empty')" />
        @else
            <div class="row g-3">
                @foreach ($items as $item)
                    <div class="col-6 col-md-4 col-lg-3">
                        @if ($item->type === GalleryItemType::Photo)
                            <a href="{{ Storage::disk('public')->url($item->path) }}" target="_blank" rel="noopener" class="d-block rounded-3 overflow-hidden" data-lightbox-index="{{ $photoIndex[$item->id] }}">
                                <x-image :path="$item->path" :alt="$item->caption ?? $gallery->title" ratio="1x1" />
                            </a>
                        @else
                            @php
                                // Direkt verlinkte Videodatei (MP4/WebM): erstes Bild als Vorschau, Abspielen in der Lightbox; sonst (YouTube …) Symbol
                                $isFile = $isVideoFile($item);
                            @endphp
                            <a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer" @if ($isFile) data-lightbox-index="{{ $photoIndex[$item->id] }}" @endif
                               @class(['ratio ratio-1x1 rounded-3 overflow-hidden text-decoration-none gallery-video', 'image-placeholder' => ! $isFile])>
                                @if ($isFile)
                                    <video class="gallery-video-preview" src="{{ $item->url }}#t=0.1" preload="metadata" muted playsinline aria-hidden="true"></video>
                                @endif
                                <span @class(['d-flex flex-column align-items-center justify-content-center', 'gallery-video-play' => $isFile])>
                                    <i class="bi bi-play-circle fs-1" aria-hidden="true"></i>
                                    <span class="small mt-1">{{ __('public.galleries.video') }}</span>
                                </span>
                            </a>
                        @endif
                        @if ($item->caption)
                            <div class="small text-body-secondary mt-1">{{ $item->caption }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
            @if ($photos->isNotEmpty())
                @include('galleries._lightbox', ['photos' => $photos, 'title' => $gallery->title])
            @endif
        @endif
    </div>
</x-layouts.public>
