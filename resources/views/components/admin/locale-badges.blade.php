@props(['model', 'field' => 'title'])
@php
    // Je Sprache: übersetzt (grün) · sichtbar, zeigt Deutsch (hell) · ausgeblendet (grau, durchgestrichen).
    $hasVisibility = method_exists($model, 'isVisibleIn');
@endphp
<span class="d-inline-flex gap-1 align-middle">
    @foreach (\App\Support\Locale::SUPPORTED as $l)
        @php
            $state = match (true) {
                $hasVisibility && ! $model->isVisibleIn($l) => 'hidden',
                filled($model->getTranslation($field, $l, false)) => 'translated',
                default => 'fallback',
            };
            $name = __('admin.translations.language_names.'.$l);
        @endphp
        <span data-locale-badge="{{ $l }}" data-state="{{ $state }}" title="{{ __('admin.translations.state_'.$state, ['language' => $name]) }}"
              @class(['badge text-uppercase fw-semibold',
                  'text-bg-success' => $state === 'translated',
                  'bg-body-secondary text-body-secondary border' => $state === 'fallback',
                  'bg-body-tertiary text-body-tertiary text-decoration-line-through' => $state === 'hidden'])>
            {{ $l }}<span class="visually-hidden"> – {{ __('admin.translations.state_'.$state, ['language' => $name]) }}</span>
        </span>
    @endforeach
</span>
