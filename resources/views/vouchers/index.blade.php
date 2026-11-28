<x-layouts.public :title="__('vouchers.index.title')">
    <x-page-header :title="__('vouchers.index.title')" :subtitle="__('vouchers.index.subtitle')" />
    <div class="container py-4">
        @if ($templates->isNotEmpty())<h2 class="h4 mb-3">{{ __('vouchers.index.heading') }}</h2>@endif
        <div class="row g-4">
            @forelse ($templates as $template)
                <div class="col-sm-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <x-image :path="$template->image_path" :alt="$template->title" class="card-img-top" />
                        <div class="card-body">
                            <h2 class="h5"><a href="{{ route('vouchers.show', $template) }}" class="stretched-link text-body">{{ $template->title }}</a></h2>
                            <p class="small text-body-secondary mb-0">{{ __('vouchers.index.from', ['amount' => \App\Support\Money::format(min($template->values))]) }}</p>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12"><x-empty-state icon="gift" :text="__('vouchers.index.none')" /></div>
            @endforelse
        </div>
    </div>
</x-layouts.public>
