<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Referee = 'referee';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Adminisztrátor',
            self::Referee => 'Bíró',
        };
    }
}
