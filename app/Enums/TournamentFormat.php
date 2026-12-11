<?php

namespace App\Enums;

enum TournamentFormat: string
{
    case RoundRobin = 'round_robin';
    case Knockout = 'knockout';

    public function label(): string
    {
        return match ($this) {
            self::RoundRobin => 'Körmérkőzés',
            self::Knockout => 'Egyenes kiesés',
        };
    }
}
