<x-layouts.auth :title="__('auth_pages.register.title')">
    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf
        <x-form.input name="name" :label="__('auth_pages.name')" autocomplete="name" required autofocus />
        <x-form.input name="email" :label="__('auth_pages.email')" type="email" autocomplete="email" required />
        <x-form.input name="password" :label="__('auth_pages.password')" type="password" autocomplete="new-password" required />
        <x-form.input name="password_confirmation" :label="__('auth_pages.password_repeat')" type="password" autocomplete="new-password" required />
        <button type="submit" class="btn btn-primary w-100">{{ __('auth_pages.register.title') }}</button>
    </form>
    <p class="text-center small mt-3 mb-0">{{ __('auth_pages.register.has_account') }} <a href="{{ route('login') }}">{{ __('auth_pages.login.title') }}</a></p>
</x-layouts.auth>
