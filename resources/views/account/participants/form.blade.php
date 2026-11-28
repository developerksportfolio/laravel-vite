@php $editing = $participant->exists; @endphp
<x-layouts.public :title="$editing ? __('account.participants.edit') : __('account.participants.add')">
    <div class="container py-5" style="max-width: 40rem;">
        <h1 class="h3 mb-4">{{ $editing ? __('account.participants.edit') : __('account.participants.add') }}</h1>
        <form method="POST" novalidate
              action="{{ $editing ? route('account.participants.update', $participant) : route('account.participants.store', $termin ? ['termin' => $termin->id] : []) }}">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-sm-6"><x-form.input name="first_name" :label="__('account.participants.first_name')" :value="$participant->first_name" required autofocus /></div>
                <div class="col-sm-6"><x-form.input name="last_name" :label="__('account.participants.last_name')" :value="$participant->last_name" required /></div>
            </div>
            <x-form.input name="birth_date" :label="__('account.participants.birth_date')" type="date" :value="$participant->birth_date?->toDateString()" />
            <div class="mb-3">
                <label for="notes" class="form-label">{{ __('account.participants.notes') }}</label>
                <textarea id="notes" name="notes" rows="3" class="form-control @error('notes') is-invalid @enderror" placeholder="{{ __('account.participants.notes_placeholder') }}">{{ old('notes', $participant->notes) }}</textarea>
                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">{{ __('common.save') }}</button>
                <a href="{{ $termin ? route('bookings.create', $termin) : route('account.participants.index') }}" class="btn btn-outline-secondary">{{ __('common.cancel') }}</a>
            </div>
        </form>
    </div>
</x-layouts.public>
