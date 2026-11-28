<x-layouts.public :title="__('newsletter.unsubscribe.title')">
    <div class="container py-5 text-center" style="max-width: 40rem">
        @if ($done)
            <h1 class="h2">{{ __('newsletter.unsubscribe.done') }}</h1>
            <p class="text-body-secondary">{{ __('newsletter.unsubscribe.done_text', ['email' => $subscriber->email]) }}</p>
        @else
            <h1 class="h2">{{ __('newsletter.unsubscribe.title') }}</h1>
            <p class="text-body-secondary">{{ __('newsletter.unsubscribe.question', ['email' => $subscriber->email]) }}</p>
            <form method="POST" action="{{ route('newsletter.unsubscribe.store', $subscriber->token) }}">
                @csrf<button class="btn btn-primary">{{ __('newsletter.unsubscribe.submit') }}</button>
            </form>
        @endif
    </div>
</x-layouts.public>
