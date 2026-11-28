<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ImportParticipants;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipantImportController extends Controller
{
    public function create(Course $course, CourseDate $date): View
    {
        return view('admin.participants.import', ['course' => $course, 'date' => $date]);
    }

    public function store(Request $request, Course $course, CourseDate $date, ImportParticipants $import): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:1024']], [], ['file' => __('admin.import.attributes.file')]);

        $report = $import->handle($date, (string) $request->file('file')?->getRealPath());

        return redirect()->route('admin.courses.dates.participants.index', [$course, $date])->with('status', $report->summary());
    }

    public function template(): StreamedResponse
    {
        $content = ImportParticipants::template();

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, (string) __('admin.import.template_filename'), ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
