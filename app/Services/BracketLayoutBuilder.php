<?php

namespace App\Services;

use App\Enums\GameStatus;
use App\Models\Game;
use App\Models\Tournament;

/**
 * A kieséses versenyfa SVG-geometriája.
 *
 * Balról jobbra haladó oszlopok (fordulók), a meccsdobozok függőlegesen a
 * beszálló ágak felezőpontjában. A bye-val érintett pozíciók is levélegységnnek
 * számítanak, így a rács mindig konzisztens. Tisztán PHP — a kirajzolást a
 * bracket-tree Blade komponens végzi.
 */
class BracketLayoutBuilder
{
    private const BOX_W = 176;

    private const BOX_H = 58;

    private const ROW_GAP = 24;

    private const COL_GAP = 64;

    private const MARGIN_TOP = 46;

    private const MARGIN_LEFT = 16;

    private const MARGIN_RIGHT = 20;

    private const MARGIN_BOTTOM = 20;

    public function build(Tournament $tournament): array
    {
        $games = $tournament->games()
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('round')
            ->orderBy('id')
            ->get();

        if ($games->isEmpty()) {
            return ['width' => 0, 'height' => 0, 'boxes' => [], 'connectors' => [], 'roundLabels' => []];
        }

        $byId = $games->keyBy('id');

        // Beszálló ágak: gameId => ['home' => ?Game, 'away' => ?Game]
        $feeders = [];
        foreach ($games as $game) {
            if ($game->next_game_id && $game->next_slot && isset($byId[$game->next_game_id])) {
                $feeders[$game->next_game_id][$game->next_slot] = $game;
            }
        }

        // Levélegység-számok (memoizált rekurzió)
        $unitsCache = [];
        $units = function (Game $game) use (&$units, &$unitsCache, $feeders) {
            if (isset($unitsCache[$game->id])) {
                return $unitsCache[$game->id];
            }

            if ((int) $game->round === 1) {
                return $unitsCache[$game->id] = 1;
            }

            $sum = 0;
            foreach (['home', 'away'] as $slot) {
                $feeder = $feeders[$game->id][$slot] ?? null;
                $sum += $feeder ? $units($feeder) : 1;
            }

            return $unitsCache[$game->id] = $sum;
        };

        $maxRound = (int) $games->max('round');
        $finals = $games->where('round', $maxRound)->whereNull('next_game_id');
        $final = $finals->first() ?? $games->whereNull('next_game_id')->first() ?? $games->last();

        $unitH = self::BOX_H + self::ROW_GAP;
        $colW = self::BOX_W + self::COL_GAP;

        // Y-sávok kiosztása felülről lefelé a döntőből visszafelé
        $centers = []; // gameId => felezőpont levélegységben
        $assign = function (Game $game, float $start) use (&$assign, &$centers, $units, $feeders) {
            $total = $units($game);
            $centers[$game->id] = $start + $total / 2;

            $cursor = $start;
            foreach (['home', 'away'] as $slot) {
                $feeder = $feeders[$game->id][$slot] ?? null;
                if ($feeder) {
                    $assign($feeder, $cursor);
                    $cursor += $units($feeder);
                } else {
                    $cursor += 1;
                }
            }
        };

        $totalUnits = $units($final);
        $assign($final, 0);

        // Dobozok
        $boxes = [];
        $connectors = [];

        foreach ($games as $game) {
            if (! isset($centers[$game->id])) {
                continue; // struktúrán kívüli (pl. kézi) meccs — nem rajzoljuk
            }

            $colX = self::MARGIN_LEFT + ($game->round - 1) * $colW;
            $centerY = self::MARGIN_TOP + $centers[$game->id] * $unitH;
            $boxY = $centerY - self::BOX_H / 2;

            $finished = $game->status === GameStatus::Finished;
            $live = in_array($game->status, [GameStatus::Live, GameStatus::Paused], true);
            $winner = $finished ? $game->winner() : null;

            $boxes[] = [
                'x' => round($colX, 1),
                'y' => round($boxY, 1),
                'w' => self::BOX_W,
                'h' => self::BOX_H,
                'gameId' => $game->id,
                'live' => $live,
                'finished' => $finished,
                'homeLabel' => $this->truncate($game->sideLabel('home'), ! $game->home_team_id),
                'awayLabel' => $this->truncate($game->sideLabel('away'), ! $game->away_team_id),
                'homeScore' => $game->status !== GameStatus::Scheduled ? $game->home_score : null,
                'awayScore' => $game->status !== GameStatus::Scheduled ? $game->away_score : null,
                'homeWinner' => $winner && $winner->id === $game->home_team_id,
                'awayWinner' => $winner && $winner->id === $game->away_team_id,
                'homeColor' => $game->homeTeam?->color,
                'awayColor' => $game->awayTeam?->color,
            ];

            // Összekötő vonal a célmeccs felé
            if ($game->next_game_id && isset($centers[$game->next_game_id]) && isset($byId[$game->next_game_id])) {
                $target = $byId[$game->next_game_id];
                $targetColX = self::MARGIN_LEFT + ($target->round - 1) * $colW;
                $targetCenterY = self::MARGIN_TOP + $centers[$target->id] * $unitH;
                $targetBoxY = $targetCenterY - self::BOX_H / 2;
                $slotY = $game->next_slot === 'home' ? $targetBoxY + 15 : $targetBoxY + 43;

                $x1 = $colX + self::BOX_W;
                $y1 = $centerY;
                $x2 = $x1 + self::COL_GAP / 2;
                $x3 = $targetColX;

                $connectors[] = [
                    'points' => sprintf('%.1f,%.1f %.1f,%.1f %.1f,%.1f %.1f,%.1f', $x1, $y1, $x2, $y1, $x2, $slotY, $x3, $slotY),
                    'played' => $finished,
                ];
            }
        }

        // Fordulófeliratok: a végétől visszafelé nevezve
        $roundLabels = [];
        foreach ($games->groupBy('round')->sortKeys() as $round => $roundGames) {
            $fromEnd = $maxRound - $round;
            $name = match ($fromEnd) {
                0 => 'Döntő',
                1 => 'Elődöntő',
                2 => 'Negyeddöntő',
                3 => 'Nyolcaddöntő',
                default => $round.'. forduló',
            };

            $roundLabels[] = [
                'x' => self::MARGIN_LEFT + ($round - 1) * $colW + self::BOX_W / 2,
                'y' => self::MARGIN_TOP - 24,
                'text' => $name,
            ];
        }

        return [
            'width' => self::MARGIN_LEFT + $maxRound * $colW - self::COL_GAP + self::MARGIN_RIGHT,
            'height' => (int) ceil(self::MARGIN_TOP + $totalUnits * $unitH - self::ROW_GAP + self::MARGIN_BOTTOM),
            'boxes' => $boxes,
            'connectors' => $connectors,
            'roundLabels' => $roundLabels,
        ];
    }

    private function truncate(string $text, bool $placeholder = false): string
    {
        if ($placeholder) {
            return $text;
        }

        return mb_strimwidth($text, 0, 22, '…');
    }
}
