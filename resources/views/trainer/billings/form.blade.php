@php use App\Support\Money; use App\Support\Decimal; @endphp
<x-layouts.admin :title="$billing->exists ? __('trainer.billings.edit') : __('trainer.billings.new')">
    <x-admin.page-header :title="$billing->exists ? __('trainer.billings.edit') : __('trainer.billings.new')">
        <a href="{{ route('trainer.billings.index') }}" class="btn btn-outline-secondary">{{ __('common.cancel') }}</a>
    </x-admin.page-header>
    <div class="card border-0 shadow-sm" style="max-width: 44rem"><div class="card-body">
        <form method="POST" action="{{ $billing->exists ? route('trainer.billings.update', $billing->id) : route('trainer.billings.store') }}">
            @csrf
            @if ($billing->exists) @method('PUT') @endif
            <x-form.select name="course_date_id" :label="__('trainer.date')" :options="$dates" :value="$billing->course_date_id" :placeholder="__('trainer.billings.choose_date')" />
            <div class="row g-3">
                <div class="col-sm-4"><x-form.input name="period" :label="__('trainer.month')" type="month" :value="$billing->period" :max="now()->format('Y-m')" /></div>
                <div class="col-sm-4"><x-form.input name="units" :label="__('trainer.units')" type="number" min="1" max="500" :value="$billing->units" /></div>
                <div class="col-sm-4"><x-form.input name="hours_per_unit" :label="__('trainer.hours_per_unit')" inputmode="decimal" :value="$hours" /></div>
            </div>
            <x-form.textarea name="note" :label="__('trainer.billings.note_optional')" :value="$billing->note" rows="2" />
            <p class="small text-body-secondary">
                {{ __('trainer.billings.your_wage', ['wage' => Money::format($billing->exists ? $billing->hourly_wage_cents : $trainer->hourly_wage_cents)]) }}
                @if ($billing->exists && $billing->value_factor !== '1.00') · {{ __('trainer.billings.value_factor', ['factor' => Decimal::format((string) $billing->value_factor)]) }}@endif
                · {{ __('trainer.billings.formula') }}
            </p>
            <button class="btn btn-primary">{{ __('trainer.billings.save_draft') }}</button>
        </form>
    </div></div>
</x-layouts.admin>
