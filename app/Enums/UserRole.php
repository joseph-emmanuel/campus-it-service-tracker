<?php

namespace App\Enums;

enum UserRole: string
{
    case Requester = 'requester';
    case Agent = 'agent';

    public function label(): string
    {
        return match ($this) {
            self::Requester => 'Requester',
            self::Agent => 'Agent',
        };
    }
}
