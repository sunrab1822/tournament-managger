<?php

namespace App\Services;

use App\Enums\GameStatus;
use App\Models\Game;
use App\Models\Tournament;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Körmérkőzés-sorsolás generálása körkereszt (circle) módszerrel.
 * Páratlan csapatszám esetén virtuális "bye" csapattal — az a csapat pihen az adott fordulóban.
 */
class RoundRobinGenerator
{
    /**
     * Sorsolás generálása a verseny csapataiból.
     *
     * @param  bool  $homeAndAway  oda-visszavágó: a fordulók tükrözve megismétlődnek
     * @return int a létrehozott mérkőzések száma
     *
     * @throws ValidationException ha kevés a csapat, vagy már van megkezdett/befejezett meccs
     */
    public function generate(Tournament $tournament, bool $homeAndAway = false): int
    {
        $hasStartedGames = $tournament->games()
            ->whereIn('status', [
                GameStatus::Live->value,
                GameStatus::Paused->value,
                GameStatus::Finished->value,
            ])
            ->exists();

        if ($hasStartedGames) {
            throw ValidationException::withMessages([
                'generate' => 'Már van megkezdett vagy befejezett mérkőzés — a sorsolás nem generálható újra.',
            ]);
        }

        $teams = $tournament->teams()->orderBy('id')->get();

        if ($teams->count() < 2) {
            throw ValidationException::withMessages([
                'generate' => 'Legalább 2 csapat szükséges a sorsoláshoz.',
            ]);
        }

        $pairings = $this->circleMethod($teams->pluck('id')->all());

        return DB::transaction(function () use ($tournament, $pairings, $homeAndAway) {
            // Korábbi (még el nem indult) sorsolás törlése újrageneráláskor
            $tournament->games()->delete();

            $created = 0;
            $roundCount = count($pairings);

            foreach ($pairings as $roundIndex => $roundPairings) {
                foreach ($roundPairings as [$homeId, $awayId]) {
                    $this->createGame($tournament, $homeId, $awayId, $roundIndex + 1);
                    $created++;
                }
            }

            if ($homeAndAway) {
                foreach ($pairings as $roundIndex => $roundPairings) {
                    foreach ($roundPairings as [$homeId, $awayId]) {
                        $this->createGame($tournament, $awayId, $homeId, $roundCount + $roundIndex + 1);
                        $created++;
                    }
                }
            }

            return $created;
        });
    }

    /**
     * Körkereszt-módszer: visszaadja a fordulónkénti [hazai, vendég] párosításokat.
     *
     * @param  array<int>  $teamIds
     * @return array<int, array<int, array{0:int,1:int}>>
     */
    public function circleMethod(array $teamIds): array
    {
        $ids = array_values($teamIds);

        // Páratlan szám esetén bye (null) — a vele párosított csapat pihen
        if (count($ids) % 2 === 1) {
            $ids[] = null;
        }

        $n = count($ids);
        $rounds = $n - 1;
        $half = intdiv($n, 2);
        $result = [];

        $rotation = $ids;

        for ($round = 0; $round < $rounds; $round++) {
            $roundPairings = [];

            for ($i = 0; $i < $half; $i++) {
                $home = $rotation[$i];
                $away = $rotation[$n - 1 - $i];

                if ($home === null || $away === null) {
                    continue; // bye — nincs meccs
                }

                // Hazai-vendég egyensúly: páratlan fordulókban felcseréljük a párokat
                if ($round % 2 === 1) {
                    [$home, $away] = [$away, $home];
                }

                $roundPairings[] = [$home, $away];
            }

            $result[] = $roundPairings;

            // Rotáció: az első elem fix, a többi eggyel arrébb kerül
            $rotation = array_merge(
                [$rotation[0]],
                [$rotation[$n - 1]],
                array_slice($rotation, 1, $n - 2)
            );
        }

        return $result;
    }

    protected function createGame(Tournament $tournament, int $homeId, int $awayId, int $round): void
    {
        Game::create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $homeId,
            'away_team_id' => $awayId,
            'round' => $round,
            'status' => GameStatus::Scheduled,
            'duration_seconds' => $tournament->match_duration_seconds,
            'remaining_seconds' => $tournament->match_duration_seconds,
        ]);
    }
}
