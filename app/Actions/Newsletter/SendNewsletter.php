<?php

namespace App\Actions\Newsletter;

use App\Enums\NewsletterStatus;
use App\Jobs\SendNewsletterToSubscriber;
use App\Models\Newsletter;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Startet den Versand: je bestätigtem Abonnenten eine Zustellung (eindeutig) und ein Job.
 */
final class SendNewsletter
{
    public function handle(Newsletter $newsletter, User $by): int
    {
        $deliveryIds = DB::transaction(function () use ($newsletter) {
            $locked = Newsletter::lockForUpdate()->findOrFail($newsletter->id);
            if ($locked->status !== NewsletterStatus::Draft) {
                throw ValidationException::withMessages(['newsletter' => __('admin.newsletters.already_sent')]);
            }

            $subscriberIds = NewsletterSubscriber::active()->pluck('id');
            if ($subscriberIds->isEmpty()) {
                throw ValidationException::withMessages(['newsletter' => __('admin.newsletters.no_subscribers')]);
            }

            NewsletterDelivery::insertOrIgnore($subscriberIds->map(fn (int $id) => [
                'newsletter_id' => $locked->id,
                'newsletter_subscriber_id' => $id,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all());

            $locked->status = NewsletterStatus::Sending;
            $locked->queued_at = now();
            $locked->recipients_count = $subscriberIds->count();
            $locked->save();

            return NewsletterDelivery::where('newsletter_id', $locked->id)->whereNull('sent_at')->pluck('id');
        });

        foreach ($deliveryIds as $id) {
            SendNewsletterToSubscriber::dispatch($id)->afterCommit();
        }

        return $deliveryIds->count();
    }

    /**
     * Setzt einen hängengebliebenen Versand fort: neue Jobs nur für offene, weiterhin angemeldete Empfänger.
     * Doppelt verschickt wird nichts – der Job prüft sent_at unter Sperre.
     */
    public function resume(Newsletter $newsletter): int
    {
        $newsletter->refresh();
        if ($newsletter->status !== NewsletterStatus::Sending) {
            throw ValidationException::withMessages(['newsletter' => __('admin.newsletters.only_sending_resumable')]);
        }

        $ids = NewsletterDelivery::where('newsletter_id', $newsletter->id)
            ->whereNull('sent_at')
            ->whereHas('subscriber', fn ($q) => $q->active())
            ->pluck('id');

        if ($ids->isEmpty()) {
            $newsletter->status = NewsletterStatus::Sent;
            $newsletter->sent_at ??= now();
            $newsletter->save();

            return 0;
        }

        foreach ($ids as $id) {
            SendNewsletterToSubscriber::dispatch($id);
        }

        return $ids->count();
    }
}
