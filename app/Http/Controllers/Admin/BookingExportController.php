<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Exports\BookingExport;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Course;
use App\Models\CourseDate;
use App\Support\BookingFilter;
use App\Support\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingExportController extends Controller
{
    public function csv(Request $request): StreamedResponse
    {
        return $this->export($request)->toCsvResponse('Buchungen-'.today()->format('Y-m-d').'.csv');
    }

    public function xlsx(Request $request): StreamedResponse
    {
        return $this->export($request)->toXlsxResponse('Buchungen-'.today()->format('Y-m-d').'.xlsx');
    }

    public function pdf(Course $course, CourseDate $date, Settings $settings): Response
    {
        $filename = 'Teilnehmer-'.$course->slug.'-'.$date->starts_on->format('Y-m-d').'.pdf';

        return Pdf::loadView('pdf.participants', $this->listData($date) + ['site' => $settings->all()])
            ->setPaper('a4')->download($filename);
    }

    public function print(Course $course, CourseDate $date): View
    {
        return view('admin.participants.print', $this->listData($date));
    }

    private function export(Request $request): BookingExport
    {
        $query = BookingFilter::apply(Booking::query(), $request->only(['q', 'status', 'zahlung', 'termin']))
            ->latest('bookings.created_at')->latest('bookings.id');

        return new BookingExport($query);
    }

    /**
     * @return array{date: CourseDate, confirmed: Collection<int, Booking>, waitlist: Collection<int, Booking>}
     */
    private function listData(CourseDate $date): array
    {
        $date->load(['course', 'location', 'trainer']);
        $bookings = $date->bookings()->with(['participant.user', 'payments'])
            ->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Waitlist->value])
            ->orderBy('waitlist_position')->orderBy('id')->get();

        return [
            'date' => $date,
            'confirmed' => $bookings->where('status', BookingStatus::Confirmed)->values(),
            'waitlist' => $bookings->where('status', BookingStatus::Waitlist)->values(),
        ];
    }
}
