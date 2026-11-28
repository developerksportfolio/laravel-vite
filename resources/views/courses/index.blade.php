<x-layouts.public :title="__('public.courses.title')">
    <x-page-header :title="__('public.courses.title')" :subtitle="__('public.courses.subtitle')" />

    {{-- Kompakt, damit die erste Kursreihe auf dem Laptop sichtbar ist --}}
    <div class="container py-4">
        <form method="GET" action="{{ route('courses.index') }}" role="search" class="card border-0 shadow-sm mb-4 course-filter" data-filter-form>
            <div class="card-body py-2 row g-2 align-items-end">
                <div class="col-12 col-lg-4">
                    <label for="q" class="form-label small">{{ __('common.search') }}</label>
                    <input type="search" id="q" name="q" value="{{ $filter->q }}" class="form-control" placeholder="{{ __('public.courses.search_placeholder') }}">
                </div>
                <div class="col-6 col-lg-2">
                    <label for="sport" class="form-label small">{{ __('public.courses.sport') }}</label>
                    <select id="sport" name="sport" class="form-select" data-autosubmit>
                        <option value="">{{ __('common.all') }}</option>
                        @foreach ($sports as $sport)
                            <option value="{{ $sport->slug }}" @selected($filter->sport === $sport->slug)>{{ $sport->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="kategorie" class="form-label small">{{ __('public.courses.category') }}</label>
                    <select id="kategorie" name="kategorie" class="form-select" data-autosubmit>
                        <option value="">{{ __('common.all') }}</option>
                        @foreach ($categories as $root)
                            <optgroup label="{{ $root->name }}">
                                <option value="{{ $root->slug }}" @selected($filter->kategorie === $root->slug)>{{ __('public.courses.all_in', ['name' => $root->name]) }}</option>
                                @foreach ($root->children as $child)
                                    <option value="{{ $child->slug }}" @selected($filter->kategorie === $child->slug)>{{ $child->name }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="ort" class="form-label small">{{ __('public.courses.location') }}</label>
                    <select id="ort" name="ort" class="form-select" data-autosubmit>
                        <option value="">{{ __('common.all') }}</option>
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected($filter->ort === $location->id)>{{ $location->city }} – {{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-1">
                    <label for="alter" class="form-label small">{{ __('public.courses.age') }}</label>
                    <input type="number" id="alter" name="alter" min="0" max="99" value="{{ $filter->alter }}" class="form-control">
                </div>
                <div class="col-12 col-lg-1 d-grid">
                    <button type="submit" class="btn btn-primary">{{ __('common.filter') }}</button>
                </div>
                @if ($filter->isActive())
                    <div class="col-12"><a href="{{ route('courses.index') }}" class="small">{{ __('public.courses.reset') }}</a></div>
                @endif
            </div>
        </form>

        @if ($courses->isEmpty())
            <x-empty-state icon="search" :text="__('public.courses.none')" />
        @else
            <div class="row g-4">
                @foreach ($courses as $course)
                    <div class="col-sm-6 col-lg-4"><x-course-card :course="$course" /></div>
                @endforeach
            </div>
            <div class="mt-4">{{ $courses->links() }}</div>
        @endif
    </div>
</x-layouts.public>
