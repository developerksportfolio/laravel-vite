<x-layouts.auth :title="__('auth_pages.forgot.title')">
    <p class="text-body-secondary small">{{ __('auth_pages.forgot.text') }}</p>
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <x-form.input name="email" :label="__('auth_pages.email')" type="email" autocomplete="email" required autofocus />
        <button type="submit" class="btn btn-primary w-100">{{ __('auth_pages.forgot.send') }}</button>
    </form>
    <p class="text-center small mt-3 mb-0"><a href="{{ route('login') }}">{{ __('auth_pages.forgot.back') }}</a></p>
</x-layouts.auth>
