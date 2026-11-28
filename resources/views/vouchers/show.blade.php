<x-layouts.public :title="$template->title">
    @unless ($template->is_published)<x-admin.draft-banner />@endunless
    <x-page-header :title="$template->title" :trail="[[__('vouchers.index.title'), route('vouchers.index')]]" />
    <div class="container py-4">
        <div class="row g-5">
            <div class="col-lg-6">
                @if ($template->image_path)<x-image :path="$template->image_path" :alt="$template->title" class="img-fluid rounded mb-3" />@endif
                <div class="content">{!! $template->description !!}</div>
                @if ($template->course)<p class="small text-body-secondary">{{ __('vouchers.show.fits') }} <a href="{{ route('courses.show', $template->course) }}">{{ $template->course->title }}</a></p>@endif
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm"><div class="card-body">
                    <h2 class="h5">{{ __('vouchers.show.order') }}</h2>
                    @guest
                        <p>{!! __('vouchers.show.login_first', ['login' => '<a href="'.e(route('login')).'">'.e(__('vouchers.show.login')).'</a>', 'register' => '<a href="'.e(route('register')).'">'.e(__('vouchers.show.register')).'</a>']) !!}</p>
                    @endguest
                    <form method="POST" action="{{ route('vouchers.store', $template) }}">
                        @csrf
                        <fieldset class="mb-3">
                            <legend class="form-label fs-6">{{ __('vouchers.show.value') }}</legend>
                            @foreach ($template->values as $cents)
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="value_cents" id="v{{ $cents }}" value="{{ $cents }}" @checked((int) old('value_cents', $template->values[0]) === $cents)>
                                    <label class="form-check-label" for="v{{ $cents }}">{{ \App\Support\Money::format($cents) }}</label>
                                </div>
                            @endforeach
                            @error('value_cents')<div class="text-danger small">{{ $message }}</div>@enderror
                        </fieldset>
                        <x-form.input name="recipient_name" :label="__('vouchers.show.recipient')" :placeholder="__('vouchers.show.recipient_placeholder')" />
                        <x-form.textarea name="message" :label="__('vouchers.show.message')" rows="2" maxlength="500" />
                        <div class="form-check mb-3">
                            <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" name="terms" id="terms" value="1">
                            <label class="form-check-label" for="terms">{!! __('booking.create.terms', ['link' => '<a href="'.e(route('pages.show', 'agb')).'" target="_blank" rel="noopener">'.e(__('booking.create.terms_link')).'</a>']) !!}</label>
                            @error('terms')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <button class="btn btn-primary" @guest disabled @endguest>{{ __('vouchers.show.submit') }}</button>
                        <p class="small text-body-secondary mt-2 mb-0">{{ __('vouchers.show.hint') }}</p>
                    </form>
                </div></div>
            </div>
        </div>
    </div>
</x-layouts.public>
