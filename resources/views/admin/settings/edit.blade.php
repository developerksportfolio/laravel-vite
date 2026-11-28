<x-layouts.admin :title="__('admin.settings.title')">
    <x-admin.page-header :title="__('admin.settings.title')" />
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <h3 class="h6 text-body-secondary">{{ __('admin.settings.branding') }}</h3>
                    <x-form.input name="site_name" :label="__('admin.settings.fields.name')" :value="$values['site_name']" required />
                    <x-form.translated name="tagline" :label="__('admin.settings.fields.tagline')" :values="$translations['tagline']" type="input" />
                    <div class="mb-3">
                        <label for="accent_color" class="form-label">{{ __('admin.settings.fields.accent_color') }}</label>
                        <div class="input-group has-validation">
                            <input type="color" class="form-control form-control-color" value="{{ old('accent_color', $values['accent_color']) }}"
                                   aria-label="{{ __('admin.settings.color_picker') }}" oninput="document.getElementById('accent_color').value = this.value">
                            <input type="text" id="accent_color" name="accent_color" value="{{ old('accent_color', $values['accent_color']) }}"
                                   class="form-control @error('accent_color') is-invalid @enderror" pattern="#[0-9a-fA-F]{6}">
                            @error('accent_color')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <x-form.image name="logo" :label="__('admin.settings.fields.logo')" :current="$values['logo_path']" />
                </div></div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100"><div class="card-body">
                    <h3 class="h6 text-body-secondary">{{ __('admin.settings.contact') }}</h3>
                    <x-form.input name="contact_email" :label="__('admin.settings.fields.contact_email')" type="email" :value="$values['contact_email']" />
                    <x-form.input name="contact_phone" :label="__('admin.settings.fields.phone')" :value="$values['contact_phone']" />
                    <x-form.input name="contact_address" :label="__('admin.settings.fields.address')" :value="$values['contact_address']" />
                    <x-form.input name="contact_website" :label="__('admin.settings.fields.website')" type="url" :value="$values['contact_website']" />
                </div></div>
            </div>
            <div class="col-12">
                <div class="card border-0 shadow-sm"><div class="card-body">
                    <h3 class="h6 text-body-secondary">{{ __('admin.settings.home_seo') }}</h3>
                    <x-form.translated name="home_title" :label="__('admin.settings.fields.home_title')" :values="$translations['home_title']" type="input" />
                    <x-form.translated name="home_text" :label="__('admin.settings.fields.home_text')" :values="$translations['home_text']" type="editor" />
                    <div class="row g-3">
                        <div class="col-md-6"><x-form.image name="home_hero_image" :label="__('admin.settings.fields.home_hero_image')" :current="$values['home_hero_image'] ?? null" /></div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="home_hero_video" class="form-label">{{ __('admin.settings.fields.home_hero_video') }}</label>
                                @if (! empty($values['home_hero_video']))
                                    <div class="d-flex flex-wrap align-items-center gap-3 mb-2 small">
                                        <span>{{ __('admin.settings.fields.home_hero_video_current') }} <a href="{{ Storage::disk('public')->url($values['home_hero_video']) }}" target="_blank" rel="noopener">{{ basename($values['home_hero_video']) }}</a></span>
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" name="home_hero_video_remove" value="1" id="home_hero_video_remove">
                                            <label class="form-check-label" for="home_hero_video_remove">{{ __('admin.settings.fields.home_hero_video_remove') }}</label>
                                        </div>
                                    </div>
                                @endif
                                <input type="file" id="home_hero_video" name="home_hero_video" accept="video/mp4,video/x-m4v,video/webm,.mp4,.m4v,.webm" @class(['form-control', 'is-invalid' => $errors->has('home_hero_video')])>
                                <div class="form-text">{{ __('admin.settings.fields.home_hero_video_hint') }}</div>
                                @error('home_hero_video')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6"><x-form.input name="seo_city" :label="__('admin.settings.fields.seo_city')" :value="$values['seo_city']" /></div>
                        <div class="col-md-6"><x-form.input name="seo_keywords" :label="__('admin.settings.fields.seo_keywords')" :value="$values['seo_keywords']" /></div>
                    </div>
                </div></div>
            </div>
            <div class="col-12">
                <div class="card border-0 shadow-sm"><div class="card-body">
                    <h3 class="h6 text-body-secondary">{{ __('admin.settings.bookings') }}</h3>
                    <x-form.input name="payment_methods" :label="__('admin.settings.fields.payment_methods')" :value="$values['payment_methods']" />
                    <h3 class="h6 text-body-secondary mt-4">{{ __('admin.settings.vouchers') }}</h3>
                    <x-form.translated name="voucher_payment_info" :label="__('admin.settings.fields.voucher_payment_info')" :values="$translations['voucher_payment_info']" type="textarea" rows="3" />
                    <x-form.input name="voucher_valid_years" :label="__('admin.settings.fields.voucher_valid_years')" type="number" min="1" max="30" :value="$values['voucher_valid_years']" />
                    <fieldset class="mt-4 mb-3">
                        <legend class="form-label fs-6 mb-1">{{ __('admin.settings.active_locales') }}</legend>
                        <input type="hidden" name="active_locales[]" value="{{ \App\Support\Locale::DEFAULT }}">
                        @php $activeLocales = old('active_locales', $activeLocales); @endphp
                        @foreach (\App\Support\Locale::SUPPORTED as $l)
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" name="active_locales[]" value="{{ $l }}" id="active_locales_{{ $l }}"
                                       @checked(in_array($l, (array) $activeLocales, true)) @disabled($l === \App\Support\Locale::DEFAULT)>
                                <label class="form-check-label" for="active_locales_{{ $l }}">{{ \App\Support\Locale::label($l) }}</label>
                            </div>
                        @endforeach
                        <div class="form-text">{{ __('admin.settings.active_locales_hint') }}</div>
                    </fieldset>
                    <h3 class="h6 text-body-secondary mt-4">{{ __('admin.settings.mail_heading') }}</h3>
                    <x-form.select name="team_locale" :label="__('admin.settings.team_locale')" :value="$values['team_locale'] ?? 'de'"
                        :options="collect(\App\Support\Locale::SUPPORTED)->mapWithKeys(fn ($l) => [$l => \App\Support\Locale::label($l)])->all()" />
                </div></div>
            </div>
        </div>
        <button class="btn btn-primary mt-4">{{ __('common.save') }}</button>
    </form>
</x-layouts.admin>
