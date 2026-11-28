<x-layouts.public :title="__('account.nav.profile')">
    <div class="container py-5">
        <h1 class="h2 mb-3">{{ __('account.index.title') }}</h1>
        <x-account-nav />
        <x-flash />

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">{{ __('account.profile.personal') }}</h2>
                        <form method="POST" action="{{ route('account.profile.update') }}" novalidate>
                            @csrf
                            @method('PUT')
                            <x-form.input name="name" :label="__('account.profile.name')" :value="$user->name" autocomplete="name" required />
                            <x-form.input name="email" :label="__('account.profile.email')" type="email" :value="$user->email" autocomplete="email" required />
                            <div class="mb-3">
                                <label for="profile_current_password" class="form-label">{{ __('account.profile.current_password') }} <span class="text-body-secondary small">{{ __('account.profile.current_password_hint') }}</span></label>
                                <input type="password" id="profile_current_password" name="current_password" autocomplete="current-password"
                                       class="form-control @error('current_password') is-invalid @enderror">
                                @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <x-form.input name="phone" :label="__('account.profile.phone')" type="tel" :value="$user->phone" autocomplete="tel" />
                            <x-form.input name="street" :label="__('account.profile.street')" :value="$user->street" autocomplete="street-address" />
                            <div class="row g-3">
                                <div class="col-4"><x-form.input name="zip_code" :label="__('account.profile.zip')" :value="$user->zip_code" autocomplete="postal-code" /></div>
                                <div class="col-8"><x-form.input name="city" :label="__('account.profile.city')" :value="$user->city" autocomplete="address-level2" /></div>
                            </div>
                            @php $profileLocales = $user->selectableLocales(); @endphp
                            {{-- Nur eine wählbare Sprache: kein Feld – eine abgeschaltete Kontosprache bleibt so gespeichert. --}}
                            @if (count($profileLocales) > 1)
                            <x-form.select name="locale" :label="__('common.language')" :value="in_array($user->locale, $profileLocales, true) ? $user->locale : app()->getLocale()"
                                :options="collect($profileLocales)->mapWithKeys(fn ($l) => [$l => \App\Support\Locale::label($l)])->all()" />
                            @endif
                            <x-form.checkbox name="newsletter" :checked="$newsletterStatus !== null"
                                :label="__('account.profile.newsletter').($newsletterStatus ? ' ('.$newsletterStatus.')' : '')" />
                            <button type="submit" class="btn btn-primary">{{ __('common.save') }}</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">{{ __('account.profile.change_password') }}</h2>
                        <form method="POST" action="{{ route('account.password.update') }}" novalidate>
                            @csrf
                            @method('PUT')
                            @foreach (['current_password' => [__('account.profile.current_password'), 'current-password'], 'password' => [__('account.profile.new_password'), 'new-password'], 'password_confirmation' => [__('account.profile.new_password_repeat'), 'new-password']] as $field => [$label, $autocomplete])
                                <div class="mb-3">
                                    <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                                    <input type="password" id="{{ $field }}" name="{{ $field }}" autocomplete="{{ $autocomplete }}"
                                           class="form-control @error($field) is-invalid @enderror">
                                    @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endforeach
                            <button type="submit" class="btn btn-outline-primary">{{ __('account.profile.change_password') }}</button>
                        </form>
                    </div>
                </div>
            </div>
            @unless (auth()->user()->hasRole(\App\Enums\Role::Admin, \App\Enums\Role::Mitarbeiter))
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h2 class="h5 mb-2">{{ __('account.profile.delete_title') }}</h2>
                            <p class="small text-body-secondary">
                                {{ __('account.profile.delete_text') }}
                            </p>
                            <form method="POST" action="{{ route('account.destroy') }}" class="row g-2 align-items-end" data-confirm="{{ __('account.profile.delete_confirm') }}">
                                @csrf
                                @method('DELETE')
                                <div class="col-sm-6">
                                    <label for="delete_password" class="form-label">{{ __('account.profile.delete_password') }}</label>
                                    <input type="password" id="delete_password" name="password" autocomplete="current-password"
                                           class="form-control @error('password', 'deleteAccount') is-invalid @enderror">
                                    @error('password', 'deleteAccount')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-sm-6"><button type="submit" class="btn btn-outline-danger">{{ __('account.profile.delete_title') }}</button></div>
                            </form>
                        </div>
                    </div>
                </div>
            @endunless
        </div>
    </div>
</x-layouts.public>
