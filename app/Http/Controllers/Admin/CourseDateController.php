<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\SaveCourseDate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourseDateRequest;
use App\Models\Course;
use App\Models\CourseDate;
use App\Models\Location;
use App\Models\Trainer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseDateController extends Controller
{
    public function create(Request $request, Course $course): View
    {
        $template = null;
        $from = $request->query('von');
        if (is_string($from) && ctype_digit($from)) {
            $template = $course->dates()->find((int) $from);
        }

        $date = $template
            ? $template->replicate(['starts_on', 'ends_on', 'cancel_until', 'weekday'])
            : new CourseDate(['capacity' => 10, 'waitlist_capacity' => 5, 'is_bookable_online' => true, 'auto_advance_waitlist' => true]);

        return view('admin.dates.form', $this->formData($course, $date));
    }

    public function store(CourseDateRequest $request, Course $course, SaveCourseDate $save): RedirectResponse
    {
        $save->handle($course, $request->toModel());

        return redirect()->route('admin.courses.edit', $course)->with('status', __('admin.dates.saved'));
    }

    public function edit(Course $course, CourseDate $date): View
    {
        return view('admin.dates.form', $this->formData($course, $date));
    }

    public function update(CourseDateRequest $request, Course $course, CourseDate $date, SaveCourseDate $save): RedirectResponse
    {
        [, $promoted] = $save->handle($course, $request->toModel(), $date);

        return redirect()->route('admin.courses.edit', $course)->with('status', $promoted
            ? trans_choice('admin.dates.saved_promoted', count($promoted))
            : __('admin.dates.saved'));
    }

    public function destroy(Course $course, CourseDate $date): RedirectResponse
    {
        if ($date->bookings()->exists()) {
            return back()->withErrors(['date' => __('admin.dates.has_bookings')]);
        }
        $date->delete();

        return redirect()->route('admin.courses.edit', $course)->with('status', __('admin.dates.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Course $course, CourseDate $date): array
    {
        return [
            'course' => $course,
            'date' => $date,
            'locations' => Location::query()->orderBy('name')->get()->mapWithKeys(fn ($l) => [$l->id => "{$l->name} ({$l->city})"])->all(),
            'trainers' => Trainer::query()->orderBy('last_name')->get()->mapWithKeys(fn ($t) => [$t->id => $t->full_name])->all(),
        ];
    }
}
