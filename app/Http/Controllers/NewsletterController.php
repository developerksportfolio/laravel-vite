<?php

namespace App\Http\Controllers;

use App\Actions\Newsletter\Subscribe;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    /** Übersetzungsschlüssel der Rückmeldung nach der Anmeldung. */
    public const STATUS = 'messages.newsletter_check_mail';

    public function show(): View
    {
        return view('newsletter.show');
    }

    public function subscribe(Request $request, Subscribe $subscribe): RedirectResponse
    {
        $data = $request->validateWithBag('newsletter', [
            'email' => ['required', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:100'],
            'consent' => ['accepted'],
        ], ['consent.accepted' => __('messages.newsletter_consent')], ['email' => __('messages.attributes.email'), 'name' => __('messages.attributes.name')]);

        // Honeypot: Bots füllen das versteckte Feld aus – gleiche Antwort, keine Anlage.
        if (! $request->filled('website')) {
            $subscribe->handle($data['email'], $data['name'] ?? null, $request->user());
        }

        return back()->with('status', __(self::STATUS));
    }

    /** Nur anzeigen – Link-Scanner in Postfächern öffnen Links automatisch und dürfen nicht bestätigen. */
    public function confirmForm(string $token): View
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->whereNull('unsubscribed_at')->firstOrFail();

        return $subscriber->confirmed_at ? view('newsletter.confirmed') : view('newsletter.confirm', ['subscriber' => $subscriber]);
    }

    public function confirm(Request $request, string $token): View
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->whereNull('unsubscribed_at')->firstOrFail();
        if ($subscriber->confirmed_at === null) {
            $subscriber->confirmed_at = now();
            $subscriber->confirmed_ip = $request->ip();
            $subscriber->save();
        }

        return view('newsletter.confirmed');
    }

    public function unsubscribeForm(string $token): View
    {
        return view('newsletter.unsubscribe', ['subscriber' => NewsletterSubscriber::where('token', $token)->firstOrFail(), 'done' => false]);
    }

    public function oneClick(string $token, Subscribe $subscribe): Response
    {
        $subscribe->unsubscribe(NewsletterSubscriber::where('token', $token)->firstOrFail());

        return response('', 200);
    }

    public function unsubscribe(string $token, Subscribe $subscribe): View
    {
        $subscriber = NewsletterSubscriber::where('token', $token)->firstOrFail();
        $subscribe->unsubscribe($subscriber);

        return view('newsletter.unsubscribe', ['subscriber' => $subscriber, 'done' => true]);
    }
}
