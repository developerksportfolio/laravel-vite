<?php

namespace App\Actions\Admin;

final class ImportReport
{
    public int $confirmed = 0;

    public int $waitlisted = 0;

    public int $alreadyBooked = 0;

    public int $newAccounts = 0;

    public function summary(): string
    {
        return (string) __('admin.import.summary', [
            'confirmed' => $this->confirmed,
            'waitlisted' => $this->waitlisted,
            'already' => $this->alreadyBooked,
            'accounts' => trans_choice('admin.import.new_accounts', $this->newAccounts, ['count' => $this->newAccounts]),
        ]);
    }
}
