<x-layouts.public :title="__('newsletter.confirmed.title')">
    <div class="container py-5 text-center" style="max-width: 40rem">
        <i class="bi bi-envelope-check fs-1 text-success" aria-hidden="true"></i>
        <h1 class="h2 mt-2">{{ __('newsletter.confirmed.title') }}</h1>
        <p class="text-body-secondary">{{ __('newsletter.confirmed.text') }}</p>
        <a href="{{ route('courses.index') }}" class="btn btn-primary">{{ __('public.errors.courses') }}</a>
    </div>
</x-layouts.public>
