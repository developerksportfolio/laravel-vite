{{-- Lightbox: alle Fotos der Galerie als Slider im Vollbild. Ohne JavaScript öffnen die Vorschaulinks das Bild im neuen Tab. --}}
@php $total = $photos->count(); @endphp
<div class="modal fade lightbox" id="galleryLightbox" tabindex="-1" aria-labelledby="galleryLightboxTitle" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content text-white">
            <div class="modal-header border-0">
                <h2 class="modal-title h6 text-truncate" id="galleryLightboxTitle">{{ $title }}</h2>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('public.galleries.lightbox_close') }}"></button>
            </div>
            <div class="modal-body d-flex flex-column justify-content-center p-0">
                <div id="galleryCarousel" class="carousel slide" data-bs-touch="true" data-bs-interval="false" data-bs-keyboard="false">
                    <div class="carousel-inner">
                        @foreach ($photos as $i => $photo)
                            <div class="carousel-item @if ($i === 0) active @endif" data-caption="{{ $photo->caption }}">
                                @if ($photo->path)
                                    <img src="{{ Storage::disk('public')->url($photo->path) }}" alt="{{ $photo->caption ?? $title }}" loading="lazy" class="lightbox-image d-block mx-auto">
                                @else
                                    {{-- Video: lädt erst beim Abspielen (preload none) --}}
                                    <video class="lightbox-video lightbox-image d-block mx-auto" controls playsinline preload="none">
                                        <source src="{{ $photo->url }}" type="{{ str_ends_with(strtolower((string) parse_url((string) $photo->url, PHP_URL_PATH)), '.webm') ? 'video/webm' : 'video/mp4' }}">
                                    </video>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    @if ($total > 1)
                        <button class="carousel-control-prev" type="button" data-bs-target="#galleryCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">{{ __('public.galleries.lightbox_prev') }}</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#galleryCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">{{ __('public.galleries.lightbox_next') }}</span>
                        </button>
                    @endif
                </div>
            </div>
            <div class="modal-footer border-0 justify-content-center text-center small">
                <span data-lightbox-caption>{{ $photos->first()?->caption }}</span>
                @if ($total > 1)
                    <span class="text-white-50" aria-live="polite" data-lightbox-counter data-template="{{ __('public.galleries.lightbox_counter') }}" data-total="{{ $total }}">{{ __('public.galleries.lightbox_counter', ['current' => 1, 'total' => $total]) }}</span>
                @endif
            </div>
        </div>
    </div>
</div>
