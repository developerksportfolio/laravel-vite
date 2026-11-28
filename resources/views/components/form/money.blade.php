@props(['name', 'label', 'cents' => null])
@php $display = $cents === null ? null : number_format($cents / 100, 2, ',', '.'); @endphp
<div class="mb-3">
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <div class="input-group has-validation">
        <span class="input-group-text">€</span>
        <input type="text" inputmode="decimal" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $display) }}" placeholder="89,00"
               {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($name)]) }}>
        @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
