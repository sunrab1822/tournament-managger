<?php

namespace App\Enums;

enum TournamentStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Tervezett',
            self::Active => 'Aktív',
            self::Finished => 'Befejezett',
        };
    }
}
