@php
    // Fortify liefert teils technische Status-Kennungen – hier übersetzen.
    $messages = [
        'verification-link-sent' => __('public.flash.verification_link_sent'),
    ];
    $status = session('status');
    // Gesperrte Aktionen (z. B. Löschen mit Abhängigkeiten) melden sich über diese Fehlerschlüssel.
    $blocked = collect(['category', 'course', 'date', 'location', 'trainer', 'participant'])
        ->map(fn ($key) => $errors->first($key))
        ->filter()
        ->first();
@endphp
@if ($blocked)
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ $blocked }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('common.close') }}"></button>
    </div>
@endif
@if ($status)
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ $messages[$status] ?? $status }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('common.close') }}"></button>
    </div>
@endif
