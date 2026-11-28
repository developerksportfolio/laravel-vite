@php $editing = $date->exists; @endphp
<x-layouts.admin :title="($editing ? __('admin.dates.edit_title') : __('admin.dates.new')).' – '.$course->title">
    <x-admin.page-header :title="($editing ? __('admin.dates.edit_title') : __('admin.dates.new')).': '.$course->title" />
    <form method="POST" action="{{ $editing ? route('admin.courses.dates.update', [$course, $date]) : route('admin.courses.dates.store', $course) }}" class="card border-0 shadow-sm" novalidate>
        <div class="card-body">
            @csrf
            @if ($editing) @method('PUT') @endif
            <h3 class="h6 text-body-secondary">{{ __('admin.dates.period') }}</h3>
            <div class="row g-3">
                <div class="col-md-3"><x-form.input name="starts_on" type="date" :label="__('admin.dates.fields.starts_on')" :value="$date->starts_on?->toDateString()" required /></div>
                <div class="col-md-3"><x-form.input name="ends_on" type="date" :label="__('admin.dates.fields.ends_on')" :value="$date->ends_on?->toDateString()" /></div>
                <div class="col-md-2"><x-form.input name="time_from" type="time" :label="__('admin.dates.fields.time_from')" :value="$date->time_from ? substr($date->time_from, 0, 5) : null" /></div>
                <div class="col-md-2"><x-form.input name="time_to" type="time" :label="__('admin.dates.fields.time_to')" :value="$date->time_to ? substr($date->time_to, 0, 5) : null" /></div>
                <div class="col-md-2"><x-form.input name="units" type="number" min="0" :label="__('admin.dates.fields.units')" :value="$date->units" /></div>
            </div>
            <div class="row g-3">
                <div class="col-md-4"><x-form.input name="cancel_until" type="date" :label="__('admin.dates.fields.cancel_until')" :value="$date->cancel_until?->toDateString()" /></div>
                <div class="col-md-4"><x-form.select name="location_id" :label="__('admin.dates.fields.location_id')" :options="$locations" :value="$date->location_id" :placeholder="__('admin.dates.no_location')" /></div>
                <div class="col-md-4"><x-form.select name="trainer_id" :label="__('admin.dates.fields.trainer_id')" :options="$trainers" :value="$date->trainer_id" :placeholder="__('admin.dates.no_trainer')" /></div>
            </div>
            <h3 class="h6 text-body-secondary mt-2">{{ __('admin.dates.seats_price') }}</h3>
            <div class="row g-3">
                <div class="col-md-3"><x-form.money name="price" :label="__('admin.dates.fields.price')" :cents="$date->price_cents" /></div>
                <div class="col-md-3"><x-form.input name="capacity" type="number" min="0" :label="__('admin.dates.fields.capacity')" :value="$date->capacity" required /></div>
                <div class="col-md-3"><x-form.input name="extra_capacity" type="number" min="0" :label="__('admin.dates.fields.extra_capacity')" :value="$date->extra_capacity ?? 0" /></div>
                <div class="col-md-3"><x-form.input name="waitlist_capacity" type="number" min="0" :label="__('admin.dates.fields.waitlist_capacity')" :value="$date->waitlist_capacity ?? 0" /></div>
            </div>
            <x-form.checkbox name="is_bookable_online" :label="__('admin.dates.fields.is_bookable_online')" :checked="$date->is_bookable_online ?? true" />
            <x-form.checkbox name="auto_advance_waitlist" :label="__('admin.dates.fields.auto_advance_waitlist')" :checked="$date->auto_advance_waitlist ?? true" />
            <div class="row g-3">
                <div class="col-md-6"><x-form.translated name="info" :label="__('admin.dates.fields.info')" :model="$date" type="textarea" rows="2" /></div>
                <div class="col-md-6"><x-form.textarea name="admin_note" :label="__('admin.dates.fields.admin_note')" :value="$date->admin_note" rows="2" /></div>
            </div>
            <button class="btn btn-primary">{{ __('common.save') }}</button>
            <a href="{{ route('admin.courses.edit', $course) }}" class="btn btn-link">{{ __('admin.dates.back_to_course') }}</a>
        </div>
    </form>
</x-layouts.admin>
