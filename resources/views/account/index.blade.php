<x-layouts.public :title="__('account.index.title')">
    <div class="container py-5">
        <h1 class="h2 mb-1">{{ __('account.index.welcome', ['name' => $user->name]) }}</h1>
        <p class="text-body-secondary">{{ $user->email }}</p>
        <x-account-nav />
        <x-flash />

        @if ($upcoming->isEmpty() && $past->isEmpty() && $cancelled->isEmpty())
            <x-empty-state icon="journal-check" :text="__('account.index.empty')">
                <div class="mt-3"><a href="{{ route('courses.index') }}" class="btn btn-primary">{{ __('account.index.discover') }}</a></div>
            </x-empty-state>
        @else
            <section class="mb-5">
                <h2 class="h4 mb-3">{{ __('account.index.upcoming') }}</h2>
                @forelse ($upcoming as $booking)
                    @include('account.partials.booking-card', ['booking' => $booking, 'actions' => true])
                @empty
                    <p class="text-body-secondary">{{ __('account.index.no_upcoming') }} <a href="{{ route('courses.index') }}">{{ __('account.index.discover') }}</a></p>
                @endforelse
            </section>

            @if ($past->isNotEmpty())
                <section class="mb-5">
                    <details>
                        <summary class="h4 mb-3">{{ __('account.index.past') }}</summary>
                        @foreach ($past as $booking)
                            @include('account.partials.booking-card', ['booking' => $booking])
                        @endforeach
                    </details>
                </section>
            @endif

            @if ($cancelled->isNotEmpty())
                <section>
                    <h2 class="h5 mb-3 text-body-secondary">{{ __('account.index.cancelled') }}</h2>
                    @foreach ($cancelled as $booking)
                        @include('account.partials.booking-card', ['booking' => $booking, 'muted' => true])
                    @endforeach
                </section>
            @endif
        @endif
    </div>

</x-layouts.public>
