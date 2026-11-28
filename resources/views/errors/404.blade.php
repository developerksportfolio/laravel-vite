<x-layouts.public :title="__('public.errors.404_title')">
    <div class="container py-5 text-center" style="max-width: 36rem;">
        <i class="bi bi-signpost-split fs-1 text-primary d-block mb-3" aria-hidden="true"></i>
        <h1 class="h2">{{ __('public.errors.404_title') }}</h1>
        <p class="text-body-secondary">{{ __('public.errors.404_text') }}</p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ route('home') }}" class="btn btn-outline-primary">{{ __('public.errors.home') }}</a>
            <a href="{{ route('courses.index') }}" class="btn btn-primary">{{ __('public.errors.courses') }}</a>
        </div>
    </div>
</x-layouts.public>
