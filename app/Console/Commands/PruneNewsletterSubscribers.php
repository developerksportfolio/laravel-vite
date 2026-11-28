<?php

namespace App\Console\Commands;

use App\Models\NewsletterSubscriber;
use Illuminate\Console\Command;

class PruneNewsletterSubscribers extends Command
{
    protected $signature = 'newsletter:prune';

    protected $description = 'Löscht Newsletter-Anmeldungen, die nach 30 Tagen noch nicht bestätigt sind (DSGVO).';

    public function handle(): int
    {
        // Maßgeblich ist die letzte Bestätigungsmail – sonst fielen erneute Anmeldungen alter Adressen sofort weg.
        $count = NewsletterSubscriber::pending()
            ->where(fn ($q) => $q->where('confirmation_sent_at', '<', now()->subDays(30))
                ->orWhere(fn ($w) => $w->whereNull('confirmation_sent_at')->where('created_at', '<', now()->subDays(30))))
            ->delete();
        $this->info("$count unbestätigte Anmeldungen gelöscht.");

        return self::SUCCESS;
    }
}
