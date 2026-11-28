<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CourseRequest;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Course;
use App\Support\ImageUpload;
use App\Support\Like;
use App\Support\Locale;
use App\Support\TranslatedQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $category = $request->query('kategorie');
        $status = $request->query('status');

        $courses = Course::query()->with('category')
            ->withCount(['dates as upcoming_count' => fn ($d) => $d->whereDate('starts_on', '>=', today())])
            ->when($q !== '', fn ($query) => TranslatedQuery::whereLike($query, 'title', Like::contains($q), 'and'))
            ->when(is_string($category) && ctype_digit($category), fn ($query) => $query->where('category_id', (int) $category))
            ->when($status === 'entwurf', fn ($query) => $query->where('is_published', false))
            ->when($status === 'veroeffentlicht', fn ($query) => $query->where('is_published', true))
            ->orderBy('sort_order')->tap(fn ($q) => TranslatedQuery::orderBy($q, 'title'))
            ->paginate(20)->withQueryString();

        return view('admin.courses.index', [
            'courses' => $courses, 'q' => $q, 'category' => $category, 'status' => $status,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function create(): View
    {
        return view('admin.courses.form', ['course' => new Course(['is_published' => true]), 'categories' => $this->categoryOptions()]);
    }

    public function store(CourseRequest $request): RedirectResponse
    {
        $course = new Course;
        $this->fill($course, $request);
        $course->save();

        return redirect()->route('admin.courses.edit', $course)->with('status', __('admin.courses.saved_add_dates'));
    }

    public function edit(Course $course): View
    {
        $course->load(['dates' => fn ($q) => $q->withBookingCounts()->with(['location', 'trainer'])
            ->orderByRaw('starts_on < ?', [today()->toDateString()])->orderBy('starts_on')]);

        return view('admin.courses.form', ['course' => $course, 'categories' => $this->categoryOptions()]);
    }

    public function update(CourseRequest $request, Course $course): RedirectResponse
    {
        $this->fill($course, $request);
        $course->save();

        return redirect()->route('admin.courses.edit', $course)->with('status', __('common.saved'));
    }

    public function copy(Course $course): RedirectResponse
    {
        $copy = $course->replicate(['slug']);
        // Zusatz je vorhandener Sprache in deren Sprache – Deutsch in der Sprache des Admins (wie bisher).
        foreach ($course->getTranslations('title') as $locale => $title) {
            $suffix = $locale === Locale::DEFAULT ? (string) __('admin.courses.copy_suffix') : (string) __('admin.courses.copy_suffix', [], $locale);
            $copy->setTranslation('title', $locale, Str::limit($title, 240, '').$suffix);
        }
        $copy->is_published = false;
        if ($course->image_path && Storage::disk('public')->exists($course->image_path)) {
            $copy->image_path = 'kurse/'.Str::uuid().'.'.pathinfo($course->image_path, PATHINFO_EXTENSION);
            Storage::disk('public')->copy($course->image_path, $copy->image_path);
        }
        $copy->save();

        return redirect()->route('admin.courses.edit', $copy)->with('status', __('admin.courses.copied'));
    }

    public function destroy(Course $course): RedirectResponse
    {
        if (Booking::query()->whereIn('course_date_id', $course->dates()->select('id'))->exists()) {
            return back()->withErrors(['course' => __('admin.courses.has_bookings')]);
        }

        ImageUpload::delete($course->image_path);
        $course->delete();

        return redirect()->route('admin.courses.index')->with('status', __('common.deleted'));
    }

    private function fill(Course $course, CourseRequest $request): void
    {
        $course->fill($request->safe()->except(['image', 'image_remove']));
        $course->image_path = ImageUpload::replace($course->image_path, $request->file('image'), $request->boolean('image_remove'), 'kurse');
    }

    /**
     * @return array<int|string, string>
     */
    private function categoryOptions(): array
    {
        $options = [];
        foreach (Category::roots()->with('children')->get() as $root) {
            $options[$root->id] = $root->name;
            foreach ($root->children as $child) {
                $options[$child->id] = '↳ '.$child->name;
            }
        }

        return $options;
    }
}
