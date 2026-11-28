<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Mitarbeiter = 'mitarbeiter';
    case Trainer = 'trainer';
    case Kunde = 'kunde';

    public function label(): string
    {
        return (string) __('enums.role.'.$this->value);
    }

    public function canAccessAdmin(): bool
    {
        return $this !== self::Kunde;
    }
}
