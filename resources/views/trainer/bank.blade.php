<x-layouts.admin :title="__('trainer.bank.title')">
    <x-admin.page-header :title="__('trainer.bank.title')" />
    <div class="card border-0 shadow-sm" style="max-width: 36rem"><div class="card-body">
        <p class="small text-body-secondary">{{ __('trainer.bank.intro') }}</p>
        <form method="POST" action="{{ route('trainer.bank.update') }}">
            @csrf @method('PUT')
            <x-form.input name="account_holder" :label="__('trainer.bank.account_holder')" :value="$trainer->account_holder" />
            <x-form.input name="iban" label="IBAN" autocomplete="off" :placeholder="$maskedIban ?? 'AT00 0000 0000 0000 0000'" />
            @if ($maskedIban)<p class="small text-body-secondary mt-n2">{{ __('trainer.bank.stored', ['iban' => $maskedIban]) }}</p>@endif
            <x-form.input name="bic" label="BIC" :value="$trainer->bic" />
            <button class="btn btn-primary">{{ __('common.save') }}</button>
        </form>
    </div></div>
</x-layouts.admin>
