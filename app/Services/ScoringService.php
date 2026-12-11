<?php

namespace App\Services;

use App\Enums\GameStatus;
use App\Models\Game;
use App\Models\MatchEvent;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pontozás eseménynaplóval: minden pontmódosítás match_events sor,
 * a matches táblában csak cachelt összegek vannak.
 */
class ScoringService
{
    /**
     * Pont hozzáadása/elvétele egy csapatnál élő vagy szünetelő mérkőzésen.
     *
     * @throws ValidationException ha a pontszám negatívba menne, vagy a meccs nem pontozható
     */
    public function addPoints(Game $game, Team $team, int $points, User $user, ?string $note = null): MatchEvent
    {
        if (! $game->status->canBeScored()) {
            throw ValidationException::withMessages([
                'points' => 'Csak élő vagy szünetelő mérkőzés pontozható.',
            ]);
        }

        return $this->recordEvent($game, $team, $points, $user, $note);
    }

    /**
     * Adminisztrátori eredmény-korrekció befejezett mérkőzésen:
     * a különbözet korrekciós eseményként kerül a naplóba.
     */
    public function correctScore(Game $game, Team $team, int $newScore, User $user): ?MatchEvent
    {
        if ($game->status !== GameStatus::Finished) {
            throw ValidationException::withMessages([
                'score' => 'Csak befejezett mérkőzés eredménye korrigálható.',
            ]);
        }

        $current = $this->teamScore($game, $team);
        $diff = $newScore - $current;

        if ($diff === 0) {
            return null;
        }

        if ($newScore < 0) {
            throw ValidationException::withMessages([
                'score' => 'A pontszám nem lehet negatív.',
            ]);
        }

        return $this->recordEvent($game, $team, $diff, $user, 'Adminisztrátori korrekció');
    }

    /**
     * Utolsó (vagy megadott) esemény visszavonása.
     */
    public function undoEvent(MatchEvent $event): void
    {
        $game = $event->game;

        if (! $game->status->canBeScored()) {
            throw ValidationException::withMessages([
                'points' => 'Befejezett mérkőzésen nem vonható vissza esemény.',
            ]);
        }

        if ($event->isUndone()) {
            return;
        }

        DB::transaction(function () use ($event, $game) {
            $event->forceFill(['undone_at' => now()])->save();
            $this->recalculateScores($game);
        });
    }

    /**
     * Csapat aktuális pontszáma a nem visszavont eseményekből.
     */
    public function teamScore(Game $game, Team $team): int
    {
        return (int) $game->events()
            ->where('team_id', $team->id)
            ->whereNull('undone_at')
            ->sum('points');
    }

    /**
     * Cachelt eredmények újraszámolása az eseménynaplóból.
     */
    public function recalculateScores(Game $game): void
    {
        $sums = $game->events()
            ->whereNull('undone_at')
            ->selectRaw('team_id, SUM(points) as total')
            ->groupBy('team_id')
            ->pluck('total', 'team_id');

        $game->forceFill([
            'home_score' => (int) ($sums[$game->home_team_id] ?? 0),
            'away_score' => (int) ($sums[$game->away_team_id] ?? 0),
        ])->save();
    }

    /**
     * Közös eseményrögzítő — tranzakcióban, negatív-védelemmel.
     */
    protected function recordEvent(Game $game, Team $team, int $points, User $user, ?string $note): MatchEvent
    {
        if (! in_array($team->id, [$game->home_team_id, $game->away_team_id], true)) {
            throw ValidationException::withMessages([
                'points' => 'A csapat nem szerepel ezen a mérkőzésen.',
            ]);
        }

        if ($points === 0) {
            throw ValidationException::withMessages([
                'points' => 'A pontérték nem lehet nulla.',
            ]);
        }

        return DB::transaction(function () use ($game, $team, $points, $user, $note) {
            $currentScore = $this->teamScore($game, $team);

            if ($currentScore + $points < 0) {
                throw ValidationException::withMessages([
                    'points' => 'A pontszám nem mehet nulla alá.',
                ]);
            }

            $event = MatchEvent::create([
                'match_id' => $game->id,
                'team_id' => $team->id,
                'user_id' => $user->id,
                'points' => $points,
                'note' => $note,
            ]);

            $this->recalculateScores($game);

            return $event;
        });
    }
}
