@php $editing = $course->exists; @endphp
<x-layouts.admin :title="$editing ? __('admin.courses.edit_title') : __('admin.courses.new')">
    <x-admin.page-header :title="$editing ? $course->title : __('admin.courses.new')">
        @if ($editing)
            <a href="{{ route('courses.show', $course) }}" class="btn btn-outline-secondary" target="_blank">{{ __('admin.courses.view') }}</a>
            <form method="POST" action="{{ route('admin.courses.copy', $course) }}">@csrf<button class="btn btn-outline-secondary">{{ __('admin.courses.copy') }}</button></form>
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ $editing ? route('admin.courses.update', $course) : route('admin.courses.store') }}" enctype="multipart/form-data" class="card border-0 shadow-sm mb-4" novalidate>
        <div class="card-body">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-8"><x-form.translated name="title" :label="__('admin.courses.fields.title')" :model="$course" type="input" :required="true" /></div>
                <div class="col-md-4"><x-form.select name="category_id" :label="__('admin.courses.category')" :options="$categories" :value="$course->category_id" :placeholder="__('admin.courses.none')" /></div>
            </div>
            <x-form.translated name="summary" :label="__('admin.courses.fields.summary')" :model="$course" type="input" maxlength="255" />
            <x-form.translated name="description" :label="__('admin.courses.fields.description')" :model="$course" type="editor" />
            <div class="row g-3">
                <div class="col-md-6"><x-form.translated name="goal" :label="__('admin.courses.fields.goal')" :model="$course" type="editor" /></div>
                <div class="col-md-6"><x-form.translated name="requirements" :label="__('admin.courses.fields.requirements')" :model="$course" type="editor" /></div>
            </div>
            <div class="row g-3">
                <div class="col-md-4"><x-form.translated name="age_group" :label="__('admin.courses.fields.age_group')" :model="$course" type="input" /></div>
                <div class="col-6 col-md-2"><x-form.input name="age_min" :label="__('admin.courses.fields.age_min')" type="number" min="0" max="99" :value="$course->age_min" /></div>
                <div class="col-6 col-md-2"><x-form.input name="age_max" :label="__('admin.courses.fields.age_max')" type="number" min="0" max="99" :value="$course->age_max" /></div>
                <div class="col-md-4"><x-form.translated name="duration" :label="__('admin.courses.fields.duration')" :model="$course" type="input" /></div>
            </div>
            <div class="row g-3">
                <div class="col-md-6"><x-form.translated name="certificate" :label="__('admin.courses.fields.certificate')" :model="$course" type="input" /></div>
                <div class="col-md-6"><x-form.image name="image" :label="__('admin.courses.fields.image')" :current="$course->image_path" /></div>
            </div>
            <x-form.textarea name="admin_note" :label="__('admin.courses.fields.admin_note')" :value="$course->admin_note" rows="2" />
            <x-form.checkbox name="is_published" :label="__('admin.courses.published')" :checked="$course->is_published" />
            <button class="btn btn-primary">{{ __('common.save') }}</button>
            <a href="{{ route('admin.courses.index') }}" class="btn btn-link">{{ __('common.back') }}</a>
        </div>
    </form>

    @if ($editing)
        <x-admin.page-header :title="__('admin.courses.dates')">
            <a href="{{ route('admin.courses.dates.create', $course) }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('admin.courses.new_date') }}</a>
        </x-admin.page-header>
        @error('date')<div class="alert alert-danger">{{ $message }}</div>@enderror
        <div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th>{{ __('admin.courses.col_start') }}</th><th>{{ __('admin.courses.col_time') }}</th><th>{{ __('admin.courses.col_location') }}</th><th>{{ __('admin.courses.col_booked') }}</th><th>{{ __('admin.courses.col_waitlist') }}</th><th>{{ __('admin.courses.col_online') }}</th><th class="text-end">{{ __('common.actions') }}</th></tr></thead>
            <tbody>
                @forelse ($course->dates as $date)
                    <tr @class(['text-body-secondary' => $date->starts_on->lt(today())])>
                        <td>{{ $date->starts_on->isoFormat(__('formats.date_weekday_short')) }}</td>
                        <td class="small">{{ $date->time_from ? substr($date->time_from, 0, 5) : '–' }}</td>
                        <td class="small">{{ $date->location?->name ?? '–' }}</td>
                        <td>{{ $date->confirmedCount() }} / {{ $date->capacity }}</td>
                        <td>{{ $date->waitlistCount() }} / {{ $date->waitlist_capacity }}@unless ($date->auto_advance_waitlist) <span class="badge text-bg-secondary">{{ __('admin.courses.paused') }}</span>@endunless</td>
                        <td>{!! $date->is_bookable_online ? '<i class="bi bi-check-lg text-success" aria-label="'.e(__('common.yes')).'"></i>' : '<i class="bi bi-x-lg text-body-secondary" aria-label="'.e(__('common.no')).'"></i>' !!}</td>
                        <td class="text-end text-nowrap">
                            @can('manage-bookings')<a href="{{ route('admin.courses.dates.participants.index', [$course, $date]) }}" class="btn btn-sm btn-outline-primary">{{ __('admin.courses.participants') }}</a>@endcan
                            <a href="{{ route('admin.courses.dates.edit', [$course, $date]) }}" class="btn btn-sm btn-outline-primary">{{ __('common.edit') }}</a>
                            <a href="{{ route('admin.courses.dates.create', [$course, 'von' => $date->id]) }}" class="btn btn-sm btn-outline-secondary">{{ __('admin.courses.copy') }}</a>
                            <form method="POST" action="{{ route('admin.courses.dates.destroy', [$course, $date]) }}" class="d-inline" data-confirm="{{ __('admin.courses.confirm_delete_date', ['date' => $date->starts_on->isoFormat(__('formats.date_short'))]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">{{ __('common.delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-body-secondary py-4">{{ __('admin.courses.no_dates') }}</td></tr>
                @endforelse
            </tbody>
        </table></div></div>
    @endif
</x-layouts.admin>
