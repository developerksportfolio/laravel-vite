<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Course;
use App\Models\Location;
use App\Models\Sport;
use App\Support\CourseFilter;
use App\Support\TranslatedQuery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $filter = CourseFilter::fromRequest($request);

        $courses = $filter->apply(Course::listable())
            ->with(['category.parent', 'nextDate' => fn ($q) => $q->withBookingCounts()->with('location')])
            ->orderByNextDate()
            ->paginate(12)
            ->withQueryString();

        return view('courses.index', [
            'courses' => $courses,
            'filter' => $filter,
            'sports' => Sport::query()->whereIn('id', Category::query()->select('sport_id'))->orderBy('sort_order')->tap(fn ($q) => TranslatedQuery::orderBy($q, 'name'))->get(),
            'categories' => Category::roots()->with('children')->get(),
            'locations' => Location::query()->orderBy('name')->get(),
        ]);
    }

    public function show(Course $course): View
    {
        abort_unless($course->is_published || Gate::allows('manage-content'), 404);

        $course->load([
            'category.parent',
            'upcomingDates' => fn ($q) => $q->withBookingCounts()->with(['location', 'trainer']),
        ]);

        return view('courses.show', ['course' => $course]);
    }
}
