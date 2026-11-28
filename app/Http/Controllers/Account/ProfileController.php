<?php

namespace App\Http\Controllers\Account;

use App\Actions\Newsletter\Subscribe;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $subscriber = $user ? NewsletterSubscriber::where('email', mb_strtolower($user->email))->first() : null;

        return view('account.profile', [
            'user' => $user,
            'newsletterStatus' => match (true) {
                $subscriber?->isActive() === true => __('account.profile.newsletter_confirmed'),
                $subscriber?->isPending() === true => __('account.profile.newsletter_pending'),
                default => null,
            },
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->fill($request->safe()->except(['current_password', 'newsletter', 'locale']));
        if ($request->filled('locale')) {
            $user->locale = $request->string('locale')->toString();
            $request->session()->put('locale', $user->locale);
        }

        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        // Kontoinhaber-Teilnehmer mit dem Namen synchron halten.
        [$first, $last] = User::splitName($user->name);
        $user->accountHolder()->update(['first_name' => $first, 'last_name' => $last]);

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        if ($request->has('newsletter')) {
            $this->syncNewsletter($user, $request->boolean('newsletter'));
        }

        return redirect()->route('account.profile.edit')->with('status', $emailChanged
            ? __('messages.profile_saved_verify')
            : __('messages.profile_saved'));
    }

    private function syncNewsletter(User $user, bool $wanted): void
    {
        $subscriber = NewsletterSubscriber::where('email', mb_strtolower($user->email))->first();
        $subscribed = $subscriber && $subscriber->unsubscribed_at === null;

        if ($wanted && ! $subscribed) {
            app(Subscribe::class)->handle($user->email, $user->name, $user);
        } elseif (! $wanted && $subscriber && $subscribed) {
            app(Subscribe::class)->unsubscribe($subscriber);
        }
    }
}
