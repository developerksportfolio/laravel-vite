<x-layouts.admin :title="__('admin.import.page_title', ['course' => $course->title])">
    <x-admin.page-header :title="__('admin.import.heading', ['course' => $course->title])">
        <a href="{{ route('admin.courses.dates.participants.index', [$course, $date]) }}" class="btn btn-outline-secondary">{{ __('common.back') }}</a>
    </x-admin.page-header>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <p class="small text-body-secondary">{{ __('admin.import.date', ['date' => $date->starts_on->isoFormat(__('formats.date_weekday'))]) }}</p>
                @if ($errors->has('file'))
                    <div class="alert alert-danger small">
                        <strong>{{ __('admin.import.nothing_imported') }}</strong>
                        <ul class="mb-0 mt-1">@foreach ($errors->get('file') as $message)<li>{{ $message }}</li>@endforeach</ul>
                    </div>
                @endif
                <form method="POST" action="{{ route('admin.courses.dates.participants.import.store', [$course, $date]) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label for="file" class="form-label">{{ __('admin.import.file_label') }}</label>
                        <input type="file" id="file" name="file" accept=".csv,text/csv" class="form-control" required>
                    </div>
                    <button class="btn btn-primary">{{ __('admin.import.submit') }}</button>
                </form>
            </div></div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm"><div class="card-body small">
                <h3 class="h6">{{ __('admin.import.how_heading') }}</h3>
                @php $col = fn (string $key) => '<strong>'.e(__('admin.import.columns.'.$key)).'</strong>'; @endphp
                <p>{!! __('admin.import.how_columns', ['first' => $col('vorname'), 'last' => $col('nachname'), 'email' => $col('email'), 'birth' => $col('geburtsdatum'), 'phone' => $col('telefon')]) !!}</p>
                <p>{{ __('admin.import.how_separator') }}</p>
                <ul>
                    <li>{{ __('admin.import.how_known') }}</li>
                    <li>{{ __('admin.import.how_new') }}</li>
                    <li>{{ __('admin.import.how_capacity') }}</li>
                    <li>{{ __('admin.import.how_atomic') }}</li>
                </ul>
                <a href="{{ route('admin.import.template') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download me-1" aria-hidden="true"></i>{{ __('admin.import.download_template') }}</a>
            </div></div>
        </div>
    </div>
</x-layouts.admin>
