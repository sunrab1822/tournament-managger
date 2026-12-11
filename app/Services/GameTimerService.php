<?php

namespace App\Services;

use App\Enums\GameStatus;
use App\Models\Game;
use Illuminate\Validation\ValidationException;

/**
 * A mérkőzés-óra szerveroldali vezérlése.
 * Az igazságforrás mindig az adatbázisban tárolt timer_ends_at / remaining_seconds.
 */
class GameTimerService
{
    /**
     * Mérkőzés elindítása (várakozó állapotból) vagy folytatása (szünetből).
     */
    public function start(Game $game): void
    {
        if (! in_array($game->status, [GameStatus::Scheduled, GameStatus::Paused], true)) {
            return;
        }

        if (! $game->home_team_id || ! $game->away_team_id) {
            return; // versenyfa-helyre még nem jutott csapat — nem indítható
        }

        $remaining = $game->remaining_seconds ?? $game->duration_seconds;

        $game->forceFill([
            'status' => GameStatus::Live,
            'timer_ends_at' => now()->addSeconds($remaining),
            'started_at' => $game->started_at ?? now(),
        ])->save();
    }

    /**
     * Óra szüneteltetése — a hátralévő idő megőrződik.
     */
    public function pause(Game $game): void
    {
        if ($game->status !== GameStatus::Live) {
            return;
        }

        $game->forceFill([
            'status' => GameStatus::Paused,
            'remaining_seconds' => $game->currentRemainingSeconds(),
            'timer_ends_at' => null,
        ])->save();
    }

    /**
     * Mérkőzés lezárása — csak kézi jóváhagyással.
     */
    public function finish(Game $game): void
    {
        if ($game->status === GameStatus::Finished) {
            return;
        }

        $bracket = new BracketService;

        if (! $bracket->canFinish($game)) {
            throw ValidationException::withMessages([
                'finish' => 'Kieséses mérkőzés nem zárható le döntetlennel — aranygóllal vagy büntetőkkel dőljön el.',
            ]);
        }

        $game->forceFill([
            'status' => GameStatus::Finished,
            'remaining_seconds' => 0,
            'timer_ends_at' => null,
            'finished_at' => now(),
        ])->save();

        $bracket->advance($game);
    }

    /**
     * Meccsidő módosítása — csak még el nem indult (várakozó) mérkőzésnél.
     */
    public function setDuration(Game $game, int $seconds): void
    {
        if ($game->status !== GameStatus::Scheduled) {
            return;
        }

        $seconds = max(30, min(36000, $seconds));

        $game->forceFill([
            'duration_seconds' => $seconds,
            'remaining_seconds' => $seconds,
        ])->save();
    }
}
