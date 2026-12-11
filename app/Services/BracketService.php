<?php

namespace App\Services;

use App\Enums\GameStatus;
use App\Models\Game;

/**
 * Kieséses versenyfa továbbjutás-logikája.
 *
 * Befejezett meccsnél a győztes automatikusan a következő kör megfelelő
 * pozíciójába kerül. Admin-korrekciónál a pozíció csak akkor írható felül,
 * ha a célmeccs még nem kezdődött el.
 */
class BracketService
{
    /**
     * A győztes továbbjuttatása a következő körbe (befejezéskor hívódik).
     * Nincs hatása, ha a meccs nem része versenyfának.
     */
    public function advance(Game $game): void
    {
        if (! $game->next_game_id || ! $game->next_slot) {
            return;
        }

        $winner = $game->winner();

        if (! $winner) {
            return; // döntetlen — kieséses meccsen normál esetben nem fordulhat elő
        }

        $next = Game::find($game->next_game_id);

        if (! $next) {
            return;
        }

        $column = $game->next_slot === 'home' ? 'home_team_id' : 'away_team_id';
        $next->forceFill([$column => $winner->id])->save();
    }

    /**
     * Pozíció újraszinkronizálása admin-korrekció után.
     * Csak akkor írja felül a célmeccset, ha az még nem kezdődött el.
     *
     * @return string|null figyelmeztetés, ha nem sikerült; null, ha rendben
     */
    public function resyncAfterCorrection(Game $game): ?string
    {
        if (! $game->next_game_id || ! $game->next_slot) {
            return null;
        }

        $next = Game::find($game->next_game_id);

        if (! $next) {
            return null;
        }

        $winner = $game->winner();
        $column = $game->next_slot === 'home' ? 'home_team_id' : 'away_team_id';

        if ($next->status !== GameStatus::Scheduled) {
            return 'A következő kör mérkőzése már elkezdődött — a korrekció nem kerül át a versenyfába, manuális beavatkozás szükséges.';
        }

        $next->forceFill([$column => $winner?->id])->save();

        return null;
    }

    /**
     * Kieséses meccs lezárható-e: döntetlennel nem.
     */
    public function canFinish(Game $game): bool
    {
        if (! $game->tournament?->isKnockout()) {
            return true;
        }

        return $game->home_score !== $game->away_score;
    }
}
