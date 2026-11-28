<x-layouts.auth :title="__('auth_pages.verify.title')">
    <p>{{ __('auth_pages.verify.text') }}</p>
    <form method="POST" action="{{ route('verification.send') }}" class="mb-2">
        @csrf
        <button type="submit" class="btn btn-primary w-100">{{ __('auth_pages.verify.resend') }}</button>
    </form>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-link w-100">{{ __('common.logout') }}</button>
    </form>
</x-layouts.auth>
