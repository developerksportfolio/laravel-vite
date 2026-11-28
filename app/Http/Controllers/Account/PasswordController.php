<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [], ['current_password' => 'aktuelles Passwort', 'password' => 'neues Passwort']);

        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['password' => $validated['password'], 'legacy_password' => null])->save();

        Auth::logoutOtherDevices($validated['password']);

        return redirect()->route('account.profile.edit')->with('status', __('messages.password_changed'));
    }
}
