<x-layouts.public :title="__('newsletter.confirm.title')">
    <div class="container py-5 text-center" style="max-width: 40rem">
        <h1 class="h2">{{ __('newsletter.confirm.heading') }}</h1>
        <p class="text-body-secondary">{{ __('newsletter.confirm.question', ['email' => $subscriber->email]) }}</p>
        <form method="POST" action="{{ route('newsletter.confirm.store', $subscriber->token) }}">
            @csrf<button class="btn btn-primary">{{ __('newsletter.confirm.title') }}</button>
        </form>
    </div>
</x-layouts.public>
