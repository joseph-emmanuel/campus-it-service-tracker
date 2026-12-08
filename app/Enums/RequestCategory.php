<?php

namespace App\Enums;

enum RequestCategory: string
{
    case Hardware = 'hardware';
    case Software = 'software';
    case AccountAccess = 'account_access';
    case Network = 'network';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Hardware => 'Hardware',
            self::Software => 'Software',
            self::AccountAccess => 'Account & Access',
            self::Network => 'Network',
            self::Other => 'Other',
        };
    }
}
