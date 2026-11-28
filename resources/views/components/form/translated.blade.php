@props(['name', 'label', 'model' => null, 'values' => null, 'type' => 'input', 'required' => false, 'rows' => 4])
@php
    // Ein Feld je Sprache in Reitern DE / EN / SQ: name="title[de]" usw. Deutsch ist Pflicht (falls required), EN/SQ optional.
    $locales = \App\Support\Locale::SUPPORTED;
    $stored = fn (string $l) => $values !== null ? ($values[$l] ?? null) : $model?->getTranslation($name, $l, false);
    $value = fn (string $l) => old("$name.$l", $stored($l));
    $errorLocale = collect($locales)->first(fn ($l) => $errors->has("$name.$l"));
    $active = $errorLocale ?? \App\Support\Locale::DEFAULT;
    $id = fn (string $l) => str_replace(['[', ']', '.'], '_', $name).'_'.$l;
@endphp
<div class="mb-3" data-translated="{{ $name }}">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-1">
        <label for="{{ $id($active) }}" class="form-label mb-0" id="{{ $id('label') }}">{{ $label }}@if ($required)<span class="text-danger" aria-hidden="true"> *</span>@endif</label>
        <ul class="nav nav-pills nav-sm small" role="tablist" aria-label="{{ $label }}">
            @foreach ($locales as $l)
                @php $filled = filled(is_string($value($l)) ? trim(strip_tags($value($l))) : $value($l)); @endphp
                <li class="nav-item" role="presentation">
                    <button type="button" role="tab" data-bs-toggle="tab" data-bs-target="#{{ $id($l) }}_pane" aria-controls="{{ $id($l) }}_pane"
                            aria-selected="{{ $l === $active ? 'true' : 'false' }}" lang="{{ $l }}"
                            @class(['nav-link py-0 px-2 text-uppercase', 'active' => $l === $active, 'text-danger' => $errors->has("$name.$l") && $l !== $active])>
                        {{ $l }}@if ($filled && $l !== \App\Support\Locale::DEFAULT)<span class="ms-1" title="{{ __('admin.translations.has_text') }}" aria-label="{{ __('admin.translations.has_text') }}">●</span>@endif
                    </button>
                </li>
            @endforeach
        </ul>
    </div>
    <div class="tab-content">
        @foreach ($locales as $l)
            <div @class(['tab-pane', 'show active' => $l === $active]) id="{{ $id($l) }}_pane" role="tabpanel" lang="{{ $l }}">
                @if ($type === 'editor')
                    <input type="hidden" name="{{ $name }}[{{ $l }}]" id="{{ $id($l) }}" value="{{ $value($l) }}">
                    <div class="editor-alert"></div>
                    <div data-editor data-input="{{ $id($l) }}" data-upload-url="{{ route('admin.uploads.store') }}"
                         aria-labelledby="{{ $id('label') }}" @class(['editor', 'is-invalid' => $errors->has("$name.$l")])></div>
                    @error("$name.$l")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                @elseif ($type === 'textarea')
                    <textarea id="{{ $id($l) }}" name="{{ $name }}[{{ $l }}]" rows="{{ $rows }}"
                              {{ $attributes->class(['form-control', 'is-invalid' => $errors->has("$name.$l")]) }}>{{ $value($l) }}</textarea>
                    @error("$name.$l")<div class="invalid-feedback">{{ $message }}</div>@enderror
                @else
                    <input type="text" id="{{ $id($l) }}" name="{{ $name }}[{{ $l }}]" value="{{ $value($l) }}"
                           {{ $attributes->class(['form-control', 'is-invalid' => $errors->has("$name.$l")]) }}
                           @if ($l !== \App\Support\Locale::DEFAULT) placeholder="{{ $stored(\App\Support\Locale::DEFAULT) }}" @endif>
                    @error("$name.$l")<div class="invalid-feedback">{{ $message }}</div>@enderror
                @endif
            </div>
        @endforeach
    </div>
</div>
