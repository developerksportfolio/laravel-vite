@props(['name', 'label', 'current' => null])
<div class="mb-3">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    @if ($current)
        <div class="d-flex align-items-center gap-3 mb-2">
            <img src="{{ Storage::disk('public')->url($current) }}" alt="" class="rounded border" style="max-height: 80px;">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="{{ $name }}_remove" value="1" id="{{ $name }}_remove">
                <label class="form-check-label" for="{{ $name }}_remove">{{ __('public.image.remove') }}</label>
            </div>
        </div>
    @endif
    <input type="file" id="{{ $name }}" name="{{ $name }}" accept="image/jpeg,image/png,image/webp"
           {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
    <div class="form-text">{{ __('public.image.hint') }}</div>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
