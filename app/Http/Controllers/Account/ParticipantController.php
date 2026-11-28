<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\ParticipantRequest;
use App\Models\CourseDate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ParticipantController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $user->accountHolder();

        return view('account.participants.index', [
            'participants' => $user->participants()->orderByDesc('is_account_holder')->orderBy('first_name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('account.participants.form', ['participant' => new Participant, 'termin' => $this->termin($request)]);
    }

    public function store(ParticipantRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->participants()->create($request->validated());

        $termin = $this->termin($request);

        return redirect($termin ? route('bookings.create', $termin) : route('account.participants.index'))
            ->with('status', __('messages.participant_saved'));
    }

    public function edit(Participant $participant): View
    {
        Gate::authorize('update', $participant);

        return view('account.participants.form', ['participant' => $participant, 'termin' => null]);
    }

    public function update(ParticipantRequest $request, Participant $participant): RedirectResponse
    {
        Gate::authorize('update', $participant);
        $participant->update($request->validated());

        return redirect()->route('account.participants.index')->with('status', __('messages.participant_saved'));
    }

    public function destroy(Participant $participant): RedirectResponse
    {
        Gate::authorize('delete', $participant);

        if ($participant->bookings()->exists()) {
            return back()->withErrors(['participant' => __('messages.participant_has_bookings')]);
        }

        $participant->delete();

        return redirect()->route('account.participants.index')->with('status', __('messages.participant_deleted'));
    }

    /**
     * Optionaler Rücksprung zur Buchung (?termin=ID), nur für existierende Termine.
     */
    private function termin(Request $request): ?CourseDate
    {
        $id = $request->query('termin');

        return is_string($id) && ctype_digit($id) ? CourseDate::find((int) $id) : null;
    }
}
