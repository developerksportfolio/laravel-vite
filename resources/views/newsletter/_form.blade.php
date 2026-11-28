@php
    // Auch auf Fehlerseiten nutzbar, die ohne Session-Middleware laufen (dort gibt es kein $errors).
    $nlErrors = isset($errors) ? $errors->getBag('newsletter') : new \Illuminate\Support\MessageBag;
    $id = 'nl_consent_'.($suffix ?? 'f');
@endphp
@if (! session()->isStarted())
    {{-- Fehlerseiten laufen ohne Session: ein Formular würde mit „Seite abgelaufen“ enden. --}}
    <a href="{{ route('newsletter.show') }}" class="btn btn-outline-primary btn-sm">{{ __('newsletter.form.link') }}</a>
@else
<form method="POST" action="{{ route('newsletter.subscribe') }}">
    @csrf
    <div class="visually-hidden" aria-hidden="true"><label>{{ __('newsletter.form.honeypot') }} <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    <div class="input-group mb-2">
        <input type="email" name="email" @class(['form-control', 'is-invalid' => $nlErrors->has('email')]) placeholder="{{ __('newsletter.form.placeholder') }}" aria-label="{{ __('newsletter.form.aria') }}" required value="{{ $nlErrors->any() ? old('email') : '' }}">
        <button class="btn btn-primary">{{ __('newsletter.form.submit') }}</button>
    </div>
    @if ($nlErrors->has('email'))<div class="text-danger small">{{ $nlErrors->first('email') }}</div>@endif
    <div class="form-check small">
        <input @class(['form-check-input', 'is-invalid' => $nlErrors->has('consent')]) type="checkbox" name="consent" value="1" id="{{ $id }}" required>
        <label class="form-check-label" for="{{ $id }}">{!! __('newsletter.form.consent', ['link' => '<a href="'.e(route('pages.show', 'datenschutz')).'">'.e(__('public.pages.datenschutz')).'</a>']) !!}</label>
    </div>
    @if ($nlErrors->has('consent'))<div class="text-danger small">{{ $nlErrors->first('consent') }}</div>@endif
</form>
@endif
