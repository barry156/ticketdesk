<?php

namespace App\Enums;

enum Role: string
{
    case Customer = 'customer';
    case Agent = 'agent';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Kunde',
            self::Agent => 'Support-Agent',
            self::Admin => 'Administrator',
        };
    }

    /** Agents and admins work on tickets; customers only see their own. */
    public function isStaff(): bool
    {
        return $this !== self::Customer;
    }
}
