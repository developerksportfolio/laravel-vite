@props(['model' => null])
@php
    // Häkchen „In dieser Sprache anzeigen“ (EN/SQ). Deutsch ist immer sichtbar. Rechtsseiten haben kein Häkchen.
    $always = $model instanceof \App\Models\Page && in_array($model->slug, \App\Models\Page::ALWAYS_VISIBLE, true);
    $current = old('locales', $model?->visibleLocales() ?? \App\Support\Locale::SUPPORTED);
@endphp
@if ($always)
    <p class="form-text mb-3">{{ __('admin.translations.always_visible') }}</p>
@else
    <fieldset class="mb-3">
        <legend class="form-label fs-6 mb-1">{{ __('admin.translations.visible_in') }}</legend>
        <input type="hidden" name="locales[]" value="{{ \App\Support\Locale::DEFAULT }}">
        @foreach (array_diff(\App\Support\Locale::SUPPORTED, [\App\Support\Locale::DEFAULT]) as $l)
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" name="locales[]" value="{{ $l }}" id="locales_{{ $l }}" @checked(in_array($l, (array) $current, true))>
                <label class="form-check-label" for="locales_{{ $l }}">{{ __('admin.translations.show_in', ['language' => __('admin.translations.language_names.'.$l)]) }}</label>
            </div>
        @endforeach
        <div class="form-text">{{ __('admin.translations.visible_hint') }}</div>
    </fieldset>
@endif
