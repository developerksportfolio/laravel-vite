@props(['name', 'label', 'checked' => false])
<div class="form-check mb-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1"
           {{ $attributes->class(['form-check-input', 'is-invalid' => $errors->has($name)]) }} @checked((bool) old($name, $checked))>
    <label class="form-check-label" for="{{ $name }}">{{ $label }}</label>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
