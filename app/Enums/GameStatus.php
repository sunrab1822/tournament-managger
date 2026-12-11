<?php

namespace App\Enums;

enum GameStatus: string
{
    case Scheduled = 'scheduled';
    case Live = 'live';
    case Paused = 'paused';
    case Finished = 'finished';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Várakozó',
            self::Live => 'Élő',
            self::Paused => 'Szünetel',
            self::Finished => 'Befejezett',
        };
    }

    public function isRunning(): bool
    {
        return $this === self::Live;
    }

    public function canBeScored(): bool
    {
        return in_array($this, [self::Live, self::Paused], true);
    }
}
