<x-layouts.public :title="__('account.nav.participants')">
    <div class="container py-5">
        <h1 class="h2 mb-3">{{ __('account.index.title') }}</h1>
        <x-account-nav />
        <x-flash />
        @error('participant')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror

        <div class="d-flex justify-content-between align-items-center mb-3">
            <p class="text-body-secondary mb-0">{{ __('account.participants.intro') }}</p>
            <a href="{{ route('account.participants.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('account.participants.add') }}</a>
        </div>

        <div class="row g-3">
            @foreach ($participants as $participant)
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <h2 class="h5 mb-1">
                                {{ $participant->full_name }}
                                @if ($participant->is_account_holder)
                                    <span class="badge text-bg-primary ms-1">{{ __('account.participants.you') }}</span>
                                @endif
                            </h2>
                            <p class="small text-body-secondary mb-3">
                                @if ($participant->age !== null)
                                    {{ trans_choice('account.participants.age', $participant->age) }} · {{ __('account.participants.born', ['date' => $participant->birth_date->isoFormat(__('formats.date'))]) }}
                                @else
                                    {{ __('account.participants.no_birth_date') }}
                                @endif
                            </p>
                            <div class="d-flex gap-2">
                                <a href="{{ route('account.participants.edit', $participant) }}" class="btn btn-sm btn-outline-primary">{{ __('common.edit') }}</a>
                                @unless ($participant->is_account_holder)
                                    <form method="POST" action="{{ route('account.participants.destroy', $participant) }}" data-confirm="{{ __('account.participants.confirm_delete', ['name' => $participant->full_name]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('common.delete') }}</button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.public>
