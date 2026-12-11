<?php

namespace App\Services;

use App\Enums\GameStatus;
use App\Models\Game;
use App\Models\Tournament;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Egyenes kieséses versenyfa (bracket) generálása.
 *
 * A csapatlétszámot a legközelebbi 2-hatványra egészíti ki bye-kal:
 * az első fordulóban csak annyi meccs van, amennyi kell ahhoz, hogy a
 * második fordulótól minden pozíció betölthető legyen. A bye-s csapatok
 * közvetlenül a második forduló megfelelő pozícióiba kerülnek.
 *
 * A továbbjutás útja a matches.next_game_id / next_slot mezőkben tárolódik.
 */
class BracketGenerator
{
    /**
     * @return int a létrehozott mérkőzések száma
     *
     * @throws ValidationException ha kevés a csapat, vagy már van megkezdett/befejezett meccs
     */
    public function generate(Tournament $tournament): int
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
                'generate' => 'Már van megkezdett vagy befejezett mérkőzés — a versenyfa nem generálható újra.',
            ]);
        }

        $teams = $tournament->teams()->orderBy('id')->get();

        if ($teams->count() < 2) {
            throw ValidationException::withMessages([
                'generate' => 'Legalább 2 csapat szükséges a versenyfához.',
            ]);
        }

        return DB::transaction(function () use ($tournament, $teams) {
            $tournament->games()->delete();

            $teamIds = $teams->pluck('id')->all();
            shuffle($teamIds);

            return $this->buildBracket($tournament, $teamIds);
        });
    }

    /**
     * A fa felépítése és perzisztálása. Külön metódus, hogy tesztelhető legyen a szerkezet.
     *
     * @param  array<int>  $teamIds  már megkevert csapat-azonosítók
     */
    public function buildBracket(Tournament $tournament, array $teamIds): int
    {
        $n = count($teamIds);

        // Két csapat: egyetlen döntő, nincs bye-logika
        if ($n === 2) {
            $this->createGame($tournament, $teamIds[0], $teamIds[1], 1);

            return 1;
        }

        $size = $this->bracketSize($n);          // legkisebb 2-hatvány >= n
        $roundCount = (int) log($size, 2);        // fordulók száma (a döntő az utolsó)
        $half = $size / 2;                        // potenciális elsőforduló-pozíciók
        $firstRoundGames = $n - $half;            // tényleges elsőforduló-meccsek

        // Mely pozíciókban van tényleges meccs — egyenletes elosztással (Bresenham)
        $gamePositions = [];
        for ($p = 0; $p < $half; $p++) {
            $hosts = intdiv(($p + 1) * $firstRoundGames, $half) - intdiv($p * $firstRoundGames, $half);
            if ($hosts === 1) {
                $gamePositions[] = $p;
            }
        }

        // Csapatok kiosztása: az első 2*firstRoundGames az első fordulóba, a többi bye
        $queue = $teamIds;
        $slots = []; // round => position => ['home' => ?int, 'away' => ?int]

        foreach ($gamePositions as $p) {
            $home = array_shift($queue);
            $away = array_shift($queue);
            $slots[1][$p] = ['home' => $home, 'away' => $away];
        }

        // 2..R forduló pozíciói (még üresen)
        for ($r = 2; $r <= $roundCount; $r++) {
            $positionsInRound = (int) ($size / (2 ** $r));
            for ($p = 0; $p < $positionsInRound; $p++) {
                $slots[$r][$p] = ['home' => null, 'away' => null];
            }
        }

        // Bye-k: a meccs nélküli elsőforduló-pozíciók cél-slotjai a 2. fordulóban
        for ($p = 0; $p < $half; $p++) {
            if (isset($slots[1][$p])) {
                continue;
            }
            $byeTeam = array_shift($queue);
            if ($byeTeam === null) {
                break;
            }
            $targetPos = intdiv($p, 2);
            $slotName = $p % 2 === 0 ? 'home' : 'away';
            $slots[2][$targetPos][$slotName] = $byeTeam;
        }

        // Perzisztálás fordulónként, majd a továbbjutási linkek beállítása
        $created = []; // round => position => Game
        $count = 0;

        for ($r = 1; $r <= $roundCount; $r++) {
            ksort($slots[$r]);
            foreach ($slots[$r] as $p => $pair) {
                $game = $this->createGame($tournament, $pair['home'], $pair['away'], $r);
                $created[$r][$p] = $game;
                $count++;
            }
        }

        // Linkek: az r. forduló p. pozíciója a (r+1). forduló floor(p/2). pozíciójába jut
        for ($r = 1; $r < $roundCount; $r++) {
            foreach ($created[$r] as $p => $game) {
                $target = $created[$r + 1][intdiv($p, 2)] ?? null;
                if ($target) {
                    $game->forceFill([
                        'next_game_id' => $target->id,
                        'next_slot' => $p % 2 === 0 ? 'home' : 'away',
                    ])->save();
                }
            }
        }

        return $count;
    }

    /**
     * Legkisebb 2-hatvány, ami >= n (minimum 2).
     */
    public function bracketSize(int $n): int
    {
        $size = 2;
        while ($size < $n) {
            $size *= 2;
        }

        return $size;
    }

    protected function createGame(Tournament $tournament, ?int $homeId, ?int $awayId, int $round): Game
    {
        return Game::create([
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
