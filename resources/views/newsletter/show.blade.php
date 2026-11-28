<x-layouts.public :title="__('newsletter.title')">
    <div class="container py-5" style="max-width: 40rem">
        <h1 class="h2">{{ __('newsletter.title') }}</h1>
        <p class="text-body-secondary">{{ __('newsletter.intro') }}</p>
        <x-flash />
        @include('newsletter._form', ['suffix' => 'page'])
    </div>
</x-layouts.public>
