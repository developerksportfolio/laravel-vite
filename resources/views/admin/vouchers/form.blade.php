<x-layouts.admin :title="__('admin.vouchers.issue_title')">
    <x-admin.page-header :title="__('admin.vouchers.issue_title')" />
    <form method="POST" action="{{ route('admin.vouchers.store') }}" class="card border-0 shadow-sm" style="max-width: 44rem" novalidate>
        <div class="card-body">
            @csrf
            <x-form.select name="voucher_template_id" :label="__('admin.vouchers.template_optional')" :options="$templates" :placeholder="__('admin.vouchers.no_template')" />
            <div class="row g-3">
                <div class="col-sm-6"><x-form.money name="value" :label="__('admin.vouchers.value')" /></div>
                <div class="col-sm-6"><x-form.select name="payment_method" :label="__('admin.vouchers.paid_with')" :options="['' => '–'] + collect($methods)->mapWithKeys(fn ($m) => [$m => $m])->all()" /></div>
                <div class="col-sm-6"><x-form.input name="buyer_name" :label="__('admin.vouchers.buyer')" required /></div>
                <div class="col-sm-6"><x-form.input name="buyer_email" :label="__('admin.vouchers.buyer_email')" type="email" /></div>
            </div>
            <x-form.input name="recipient_name" :label="__('admin.vouchers.recipient_optional')" />
            <x-form.textarea name="message" :label="__('admin.vouchers.message_optional')" rows="2" />
            <button class="btn btn-primary">{{ __('admin.vouchers.issue') }}</button>
            <a href="{{ route('admin.vouchers.index') }}" class="btn btn-link">{{ __('common.cancel') }}</a>
        </div>
    </form>
</x-layouts.admin>
