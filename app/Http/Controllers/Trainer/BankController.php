<?php

namespace App\Http\Controllers\Trainer;

use App\Http\Controllers\Controller;
use App\Rules\Iban;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Trainer pflegen ihre eigenen Bankdaten. Die IBAN wird nur maskiert angezeigt; leer lassen = unverändert.
 */
class BankController extends Controller
{
    public function edit(Request $request): View
    {
        $trainer = $request->user()?->trainer;
        if (! $trainer) {
            return view('trainer.unlinked');
        }

        return view('trainer.bank', ['trainer' => $trainer, 'maskedIban' => Iban::mask($trainer->iban)]);
    }

    public function update(Request $request): RedirectResponse
    {
        $trainer = $request->user()?->trainer;
        abort_unless($trainer !== null, 404);

        $request->merge([
            'iban' => Iban::normalize($request->string('iban')->toString()),
            'bic' => strtoupper(trim($request->string('bic')->toString())) ?: null,
        ]);
        $data = $request->validate([
            'account_holder' => ['nullable', 'string', 'max:255'],
            'iban' => ['nullable', new Iban],
            'bic' => ['nullable', 'regex:/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/'],
        ], [], ['account_holder' => __('trainer.bank.account_holder'), 'iban' => 'IBAN', 'bic' => 'BIC']);

        $trainer->account_holder = $data['account_holder'] ?? null;
        $trainer->bic = $data['bic'] ?? null;
        if (! empty($data['iban'])) {
            $trainer->iban = $data['iban'];
        }
        $trainer->save();

        return redirect()->route('trainer.bank.edit')->with('status', __('trainer.bank.saved'));
    }
}
