<x-layouts.public :title="__('public.galleries.title')">
    <x-page-header :title="__('public.galleries.title')" :subtitle="__('public.galleries.subtitle')" />
    <div class="container py-4">
        @if ($galleries->isEmpty())
            <x-empty-state icon="images" :text="__('public.galleries.none')" />
        @else
            <h2 class="h4 mb-3">{{ __('public.galleries.heading') }}</h2>
            <div class="row g-4">
                @foreach ($galleries as $gallery)
                    <div class="col-sm-6 col-lg-4">
                        <article class="card h-100 border-0 shadow-sm overflow-hidden">
                            <x-image :path="$gallery->cover?->path" :alt="$gallery->title" class="card-img-top" />
                            <div class="card-body">
                                <h2 class="h5 card-title"><a href="{{ route('galleries.show', $gallery) }}" class="stretched-link text-body">{{ $gallery->title }}</a></h2>
                                <div class="small text-body-secondary">
                                    @if ($gallery->taken_on){{ $gallery->taken_on->isoFormat(__('formats.date')) }} · @endif
                                    {{ trans_choice('public.galleries.items', (int) $gallery->items_count) }}
                                </div>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $galleries->links() }}</div>
        @endif
    </div>
</x-layouts.public>
