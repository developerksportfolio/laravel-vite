<?php

namespace App\Http\Controllers\Account;

use App\Actions\Account\DeleteAccount;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DeleteAccountController extends Controller
{
    public function __invoke(Request $request, DeleteAccount $delete): RedirectResponse
    {
        $request->validateWithBag('deleteAccount', ['password' => ['required', 'current_password']], [], ['password' => __('messages.attributes.password')]);

        /** @var User $user */
        $user = $request->user();
        if ($user->hasRole(Role::Admin, Role::Mitarbeiter)) {
            return back()->withErrors(['password' => __('messages.team_cannot_delete')], 'deleteAccount');
        }

        // Erst abmelden: logout() speichert ein neues Remember-Token und würde ein gelöschtes Konto wieder anlegen.
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $delete->handle($user);

        return redirect()->route('home')->with('status', __('messages.account_deleted'));
    }
}
