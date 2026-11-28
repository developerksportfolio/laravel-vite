<x-layouts.auth :title="__('auth_pages.reset.title')">
    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-form.input name="email" :label="__('auth_pages.email')" type="email" :value="$request->email" autocomplete="email" required />
        <x-form.input name="password" :label="__('auth_pages.new_password')" type="password" autocomplete="new-password" required autofocus />
        <x-form.input name="password_confirmation" :label="__('auth_pages.password_repeat')" type="password" autocomplete="new-password" required />
        <button type="submit" class="btn btn-primary w-100">{{ __('auth_pages.reset.save') }}</button>
    </form>
</x-layouts.auth>
