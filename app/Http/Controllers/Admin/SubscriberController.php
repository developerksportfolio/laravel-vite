<?php

namespace App\Http\Controllers\Admin;

use App\Exports\BookingExport;
use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Support\Like;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriberController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim($request->string('q')->toString());
        $status = $request->string('status')->toString();

        $subscribers = NewsletterSubscriber::query()
            ->when($status === 'bestaetigt', fn (Builder $b) => $b->active())
            ->when($status === 'offen', fn (Builder $b) => $b->pending())
            ->when($status === 'abgemeldet', fn (Builder $b) => $b->whereNotNull('unsubscribed_at'))
            ->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w->where('email', 'like', Like::contains($q))->orWhere('name', 'like', Like::contains($q))))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.subscribers.index', [
            'subscribers' => $subscribers, 'q' => $q, 'status' => $status,
            'activeCount' => NewsletterSubscriber::active()->count(),
        ]);
    }

    public function destroy(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();

        return back()->with('status', __('admin.subscribers.deleted'));
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\u{FEFF}");
            fputcsv($out, [(string) __('admin.subscribers.csv.email'), (string) __('admin.subscribers.csv.name'), (string) __('admin.subscribers.csv.confirmed_at')], ';', '"', '');
            foreach (NewsletterSubscriber::active()->orderBy('email')->lazy() as $s) {
                fputcsv($out, [BookingExport::safe($s->email), BookingExport::safe($s->name), $s->confirmed_at?->format('d.m.Y H:i')], ';', '"', '');
            }
            fclose($out);
        }, 'Newsletter-Abonnenten-'.today()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
