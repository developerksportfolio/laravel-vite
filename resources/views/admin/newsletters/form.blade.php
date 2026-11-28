@php
    $options = ['' => __('admin.newsletters.no_voucher')];
    foreach ($templates as $id => $title) {
        foreach ($templateValues[$id] as $cents) {
            $options[$id.':'.$cents] = $title.' – '.\App\Support\Money::format($cents);
        }
    }
    $selected = $newsletter->hasVoucher() ? $newsletter->voucher_template_id.':'.$newsletter->voucher_value_cents : '';
@endphp
<x-layouts.admin :title="$newsletter->exists ? __('admin.newsletters.edit_title') : __('admin.newsletters.new_title')">
    <x-admin.page-header :title="$newsletter->exists ? $newsletter->subject : __('admin.newsletters.new_title')">
        @if ($newsletter->exists)
            <a href="{{ route('admin.newsletters.preview', $newsletter) }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">{{ __('admin.newsletters.preview') }}</a>
        @endif
        <a href="{{ route('admin.newsletters.index') }}" class="btn btn-outline-secondary">{{ __('common.to_list') }}</a>
    </x-admin.page-header>
    @error('newsletter')<div class="alert alert-danger">{{ $message }}</div>@enderror
    <div class="row g-4">
        <div class="col-lg-8">
            <form method="POST" action="{{ $newsletter->exists ? route('admin.newsletters.update', $newsletter) : route('admin.newsletters.store') }}" class="card border-0 shadow-sm" novalidate>
                <div class="card-body">
                    @csrf
                    @if ($newsletter->exists) @method('PUT') @endif
                    <x-form.input name="subject" :label="__('admin.newsletters.subject')" :value="$newsletter->subject" required maxlength="150" />
                    <x-form.editor name="body" :label="__('admin.newsletters.body')" :value="$newsletter->body" />
                    <x-form.select name="voucher" :label="__('admin.newsletters.voucher_label')" :options="$options" :value="old('voucher', $selected)" />
                    @error('voucher_value_cents')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                    <button class="btn btn-primary">{{ __('admin.newsletters.save_draft') }}</button>
                </div>
            </form>
        </div>
        @if ($newsletter->exists)
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm"><div class="card-body">
                    <h3 class="h6 text-body-secondary">{{ __('admin.newsletters.sending') }}</h3>
                    <form method="POST" action="{{ route('admin.newsletters.test', $newsletter) }}" class="mb-3">
                        @csrf<button class="btn btn-outline-secondary btn-sm w-100">{{ __('admin.newsletters.test_mail') }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.newsletters.send', $newsletter) }}" data-confirm="{{ __('admin.newsletters.confirm_send', ['count' => $activeCount]) }}">
                        @csrf<button class="btn btn-primary btn-sm w-100" @disabled($activeCount === 0)>{{ __('admin.newsletters.send_to', ['count' => $activeCount]) }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.newsletters.destroy', $newsletter) }}" class="mt-3" data-confirm="{{ __('admin.newsletters.confirm_delete_draft') }}">
                        @csrf @method('DELETE')<button class="btn btn-link btn-sm text-danger p-0">{{ __('admin.newsletters.delete_draft') }}</button>
                    </form>
                </div></div>
            </div>
        @endif
    </div>
</x-layouts.admin>
