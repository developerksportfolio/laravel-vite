<x-layouts.public :title="__('public.events.title')">
    <x-page-header :title="__('public.events.title')" :subtitle="__('public.events.subtitle')" />
    <div class="container py-4">
        <h2 class="h4 mb-3">{{ __('public.events.upcoming') }}</h2>
        @if ($upcoming->isEmpty())
            <x-empty-state icon="calendar-heart" :text="__('public.events.none')" class="mb-5" />
        @else
            <div class="row g-4 mb-5">
                @foreach ($upcoming as $post)
                    <div class="col-sm-6 col-lg-4"><x-post-card :post="$post" /></div>
                @endforeach
            </div>
        @endif

        @if ($past->isNotEmpty())
            <h2 class="h4 mb-3">{{ __('public.events.past') }}</h2>
            <div class="row g-4">
                @foreach ($past as $post)
                    <div class="col-sm-6 col-lg-4"><x-post-card :post="$post" /></div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.public>
