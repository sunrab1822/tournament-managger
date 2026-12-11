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

        if ($remaining <= 0) {
            return;
        }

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
     * Mérkőzés lezárása (kézi vagy automatikus lejárat miatt).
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
     * Lejárat-szinkron: ha az óra közben lejárt, a mérkőzés automatikusan befejeződik.
     * Minden olyan kérésnél hívjuk, amely élő mérkőzést tölt be — így a polling öngyógyító.
     *
     * @return bool true, ha a hívás során fejeződött be
     */
    public function syncExpiry(Game $game): bool
    {
        if ($game->status === GameStatus::Live && $game->timer_ends_at && now()->greaterThanOrEqualTo($game->timer_ends_at)) {
            // Kieséses döntetlennél nincs automatikus lezárás — a meccs hosszabbításban marad 0:00-nál
            if (! (new BracketService)->canFinish($game)) {
                return false;
            }

            $this->finish($game);

            return true;
        }

        return false;
    }

    /**
     * Több mérkőzés egyszerre (listázásoknál).
     */
    public function syncExpiryFor(iterable $games): void
    {
        foreach ($games as $game) {
            if ($game instanceof Game) {
                $this->syncExpiry($game);
            }
        }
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
