<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Newsletter\SendNewsletter;
use App\Enums\NewsletterStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\NewsletterRequest;
use App\Mail\NewsletterMail;
use App\Models\Newsletter;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherTemplate;
use App\Support\TranslatedQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    public function index(): View
    {
        return view('admin.newsletters.index', [
            'newsletters' => Newsletter::query()->latest()->paginate(20),
            'activeCount' => NewsletterSubscriber::active()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.newsletters.form', $this->formData(new Newsletter));
    }

    public function store(NewsletterRequest $request): RedirectResponse
    {
        $newsletter = new Newsletter($request->toModel());
        $newsletter->created_by = $request->user()?->id;
        $newsletter->save();

        return redirect()->route('admin.newsletters.edit', $newsletter)->with('status', __('admin.newsletters.draft_saved'));
    }

    public function edit(Newsletter $newsletter): View
    {
        return view('admin.newsletters.form', $this->formData($newsletter));
    }

    public function update(NewsletterRequest $request, Newsletter $newsletter): RedirectResponse
    {
        $this->ensureDraft($newsletter);
        $newsletter->update($request->toModel());

        return redirect()->route('admin.newsletters.edit', $newsletter)->with('status', __('admin.newsletters.draft_saved'));
    }

    public function destroy(Newsletter $newsletter): RedirectResponse
    {
        $this->ensureDraft($newsletter);
        $newsletter->delete();

        return redirect()->route('admin.newsletters.index')->with('status', __('admin.newsletters.draft_deleted'));
    }

    public function preview(Request $request, Newsletter $newsletter): Response
    {
        return response((new NewsletterMail($newsletter, $this->sampleSubscriber($request->user()), $this->sampleVoucher($newsletter)))->render());
    }

    public function test(Request $request, Newsletter $newsletter): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Mail::to($user->email)->send(new NewsletterMail($newsletter, $this->sampleSubscriber($user), $this->sampleVoucher($newsletter)));

        return back()->with('status', __('admin.newsletters.test_sent', ['email' => $user->email]));
    }

    public function send(Request $request, Newsletter $newsletter, SendNewsletter $send): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $count = $send->handle($newsletter, $user);

        return redirect()->route('admin.newsletters.index')->with('status', __('admin.newsletters.being_sent', ['count' => $count]));
    }

    public function resume(Newsletter $newsletter, SendNewsletter $send): RedirectResponse
    {
        $count = $send->resume($newsletter);

        return redirect()->route('admin.newsletters.index')->with('status', $count > 0
            ? __('admin.newsletters.resumed', ['count' => $count])
            : __('admin.newsletters.resume_done'));
    }

    private function ensureDraft(Newsletter $newsletter): void
    {
        abort_unless($newsletter->status === NewsletterStatus::Draft, 403, (string) __('admin.newsletters.not_editable'));
    }

    /** Nicht gespeicherter Beispiel-Abonnent für Vorschau und Testmail. */
    private function sampleSubscriber(?User $user): NewsletterSubscriber
    {
        $sample = new NewsletterSubscriber(['email' => $user->email ?? 'test@example.test', 'name' => $user?->name]);
        $sample->token = 'vorschau';

        return $sample;
    }

    /** Muster-Gutschein (nicht gespeichert, nicht einlösbar). */
    private function sampleVoucher(Newsletter $newsletter): ?Voucher
    {
        if (! $newsletter->hasVoucher()) {
            return null;
        }
        $voucher = new Voucher(['voucher_template_id' => $newsletter->voucher_template_id, 'value_cents' => (int) $newsletter->voucher_value_cents]);
        $voucher->code = 'MUST-ER00';
        $voucher->valid_until = today()->addYears(3)->endOfYear();

        return $voucher;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Newsletter $newsletter): array
    {
        $templates = VoucherTemplate::query()->tap(fn ($q) => TranslatedQuery::orderBy($q, 'title'))->get();

        return [
            'newsletter' => $newsletter,
            'templates' => $templates->pluck('title', 'id')->all(),
            'templateValues' => $templates->mapWithKeys(fn (VoucherTemplate $t) => [$t->id => $t->values])->all(),
            'activeCount' => NewsletterSubscriber::active()->count(),
        ];
    }
}
