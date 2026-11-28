<x-layouts.admin :title="$trainer->exists ? __('admin.trainers.edit') : __('admin.trainers.new')">
    <x-admin.page-header :title="$trainer->exists ? $trainer->full_name : __('admin.trainers.new')" />
    <form method="POST" action="{{ $trainer->exists ? route('admin.trainers.update', $trainer) : route('admin.trainers.store') }}" class="card border-0 shadow-sm" style="max-width: 48rem;" novalidate>
        <div class="card-body">
            @csrf
            @if ($trainer->exists) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-6"><x-form.input name="first_name" :label="__('admin.trainers.first_name')" :value="$trainer->first_name" required /></div>
                <div class="col-md-6"><x-form.input name="last_name" :label="__('admin.trainers.last_name')" :value="$trainer->last_name" required /></div>
                <div class="col-md-6"><x-form.input name="email" :label="__('admin.trainers.email')" type="email" :value="$trainer->email" /></div>
                <div class="col-md-6"><x-form.input name="phone" :label="__('admin.trainers.phone')" type="tel" :value="$trainer->phone" /></div>
            </div>
            <x-form.textarea name="bio" :label="__('admin.trainers.bio')" :value="$trainer->bio" rows="3" />
            <x-form.select name="user_id" :label="__('admin.trainers.user_label')" :options="$accounts" :value="$trainer->user_id" :placeholder="__('admin.trainers.no_account')" />
            @can('manage-system')
                <fieldset class="border rounded p-3 mb-3">
                    <legend class="float-none w-auto px-2 fs-6 text-body-secondary mb-0">{{ __('admin.trainers.payroll_legend') }}</legend>
                    <div class="row g-3">
                        <div class="col-md-6"><x-form.money name="hourly_wage" :label="__('admin.trainers.hourly_wage')" :cents="$trainer->hourly_wage_cents" /></div>
                        <div class="col-md-6">
                            <x-form.input name="opening_balance" :label="__('admin.trainers.opening_balance_label')" :value="$trainer->exists ? number_format($trainer->opening_balance_cents / 100, 2, ',', '.') : null" inputmode="decimal" placeholder="0,00" />
                        </div>
                        <div class="col-md-6"><x-form.input name="account_holder" :label="__('admin.trainers.account_holder')" :value="$trainer->account_holder" /></div>
                        <div class="col-md-6"><x-form.input name="bic" :label="__('admin.trainers.bic')" :value="$trainer->bic" /></div>
                    </div>
                    <x-form.input name="iban" :label="__('admin.trainers.iban')" :value="$trainer->iban" autocomplete="off" />
                </fieldset>
            @endcan
            <button class="btn btn-primary">{{ __('common.save') }}</button>
            <a href="{{ route('admin.trainers.index') }}" class="btn btn-link">{{ __('common.cancel') }}</a>
        </div>
    </form>
</x-layouts.admin>
