@props(['name', 'label', 'value' => null])
<div class="mb-3">
    <label class="form-label" id="{{ $name }}_label">{{ $label }}</label>
    <input type="hidden" name="{{ $name }}" id="{{ $name }}" value="{{ old($name, $value) }}">
    <div class="editor-alert"></div>
    <div data-editor data-input="{{ $name }}" data-upload-url="{{ route('admin.uploads.store') }}"
         aria-labelledby="{{ $name }}_label" @class(['editor', 'is-invalid' => $errors->has($name)])></div>
    @error($name)<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</div>
