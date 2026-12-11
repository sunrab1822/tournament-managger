<?php

namespace App\Services;

use App\Enums\GameStatus;
use App\Models\Tournament;
use Illuminate\Support\Collection;

/**
 * Körmérkőzés tabella-számítása a befejezett mérkőzésekből.
 */
class StandingsCalculator
{
    /**
     * Tabella kiszámítása — rendezett sorok kollekciója.
     *
     * Minden sor: team, played, won, drawn, lost, points_for, points_against, diff, points
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function calculate(Tournament $tournament): Collection
    {
        $rows = [];

        foreach ($tournament->teams as $team) {
            $rows[$team->id] = [
                'team' => $team,
                'played' => 0,
                'won' => 0,
                'drawn' => 0,
                'lost' => 0,
                'points_for' => 0,
                'points_against' => 0,
                'diff' => 0,
                'points' => 0,
            ];
        }

        $finishedGames = $tournament->games()
            ->where('status', GameStatus::Finished->value)
            ->get();

        foreach ($finishedGames as $game) {
            $homeId = $game->home_team_id;
            $awayId = $game->away_team_id;

            if (! isset($rows[$homeId]) || ! isset($rows[$awayId])) {
                continue;
            }

            foreach ([[$homeId, $game->home_score, $game->away_score], [$awayId, $game->away_score, $game->home_score]] as [$teamId, $for, $against]) {
                $rows[$teamId]['played']++;
                $rows[$teamId]['points_for'] += $for;
                $rows[$teamId]['points_against'] += $against;
            }

            if ($game->home_score > $game->away_score) {
                $rows[$homeId]['won']++;
                $rows[$homeId]['points'] += $tournament->win_points;
                $rows[$awayId]['lost']++;
                $rows[$awayId]['points'] += $tournament->loss_points;
            } elseif ($game->home_score < $game->away_score) {
                $rows[$awayId]['won']++;
                $rows[$awayId]['points'] += $tournament->win_points;
                $rows[$homeId]['lost']++;
                $rows[$homeId]['points'] += $tournament->loss_points;
            } else {
                $rows[$homeId]['drawn']++;
                $rows[$awayId]['drawn']++;
                $rows[$homeId]['points'] += $tournament->draw_points;
                $rows[$awayId]['points'] += $tournament->draw_points;
            }
        }

        foreach ($rows as $id => $row) {
            $rows[$id]['diff'] = $row['points_for'] - $row['points_against'];
        }

        return collect($rows)->sort(function ($a, $b) {
            // Rangsor: tabellapont ↓, különbözet ↓, lőtt pont ↓, csapatnév ↑
            if ($a['points'] !== $b['points']) {
                return $b['points'] <=> $a['points'];
            }
            if ($a['diff'] !== $b['diff']) {
                return $b['diff'] <=> $a['diff'];
            }
            if ($a['points_for'] !== $b['points_for']) {
                return $b['points_for'] <=> $a['points_for'];
            }

            return strcasecmp($a['team']->name, $b['team']->name);
        })->values();
    }
}
