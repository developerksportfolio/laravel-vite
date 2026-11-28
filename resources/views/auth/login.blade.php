<x-layouts.auth :title="__('auth_pages.login.title')">
    <form method="POST" action="{{ route('login') }}" novalidate>
        @csrf
        <x-form.input name="email" :label="__('auth_pages.email')" type="email" autocomplete="email" required autofocus />
        <x-form.input name="password" :label="__('auth_pages.password')" type="password" autocomplete="current-password" required />
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" @checked(old('remember'))>
                <label class="form-check-label" for="remember">{{ __('auth_pages.login.remember') }}</label>
            </div>
            <a href="{{ route('password.request') }}" class="small">{{ __('auth_pages.login.forgot') }}</a>
        </div>
        <button type="submit" class="btn btn-primary w-100">{{ __('auth_pages.login.title') }}</button>
    </form>
    <p class="text-center small mt-3 mb-0">{{ __('auth_pages.login.no_account') }} <a href="{{ route('register') }}">{{ __('auth_pages.register.title') }}</a></p>
</x-layouts.auth>
