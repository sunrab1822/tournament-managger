<?php

namespace App\Services;

use App\Enums\GameStatus;
use App\Models\Game;
use App\Models\Tournament;
use Illuminate\Support\Collection;

/**
 * Csapatorientált eredménygráf-építő.
 *
 * A csapatokat egy kör mentén helyezi el (stabil, idő szerinti sorrendben),
 * a lejátszott meccseket nyilakká alakítja (győztes → vesztes, vastagság =
 * pontkülönbség), a döntetleneket nyíl nélküli vonallá, a még le nem
 * játszott párosításokat szaggatott vonallá.
 *
 * Tisztán geometriai számítás — az SVG-t a tournament-graph Blade komponens rajzolja.
 */
class TournamentGraphBuilder
{
    private const WIDTH = 800;

    private const HEIGHT = 640;

    private const CX = 400;

    private const CY = 320;

    private const RADIUS = 232;

    private const NODE_RADIUS = 30;

    public function build(Tournament $tournament): array
    {
        $teams = $tournament->teams()->orderBy('id')->get();
        $games = $tournament->games()->with(['homeTeam', 'awayTeam'])->orderBy('round')->orderBy('id')->get();

        $nodes = $this->layoutNodes($teams);
        $edges = $this->buildEdges($games, $nodes);

        return [
            'width' => self::WIDTH,
            'height' => self::HEIGHT,
            'nodeRadius' => self::NODE_RADIUS,
            'nodes' => array_values($nodes),
            'edges' => $edges,
        ];
    }

    /**
     * A csapatok elhelyezése a kör mentén, felül kezdve, óramutató járásával.
     *
     * @return array<int, array> team id => csomópont adat
     */
    private function layoutNodes(Collection $teams): array
    {
        $count = $teams->count();
        $nodes = [];

        foreach ($teams->values() as $i => $team) {
            $angle = deg2rad(-90 + ($count > 0 ? 360 * $i / $count : 0));
            $cos = cos($angle);
            $sin = sin($angle);
            $x = self::CX + self::RADIUS * $cos;
            $y = self::CY + self::RADIUS * $sin;

            // A csapatnév a csomóponttól kifelé, radiálisan
            $labelDistance = self::NODE_RADIUS + 16;
            $labelX = $x + $labelDistance * $cos;
            $labelY = $y + $labelDistance * $sin + 4;

            $anchor = 'middle';
            if ($cos > 0.25) {
                $anchor = 'start';
            } elseif ($cos < -0.25) {
                $anchor = 'end';
            }

            $nodes[$team->id] = [
                'id' => $team->id,
                'name' => $team->name,
                'label' => $team->displayName(),
                'color' => $team->color ?: '#71717a',
                'x' => round($x, 1),
                'y' => round($y, 1),
                'labelX' => round($labelX, 1),
                'labelY' => round($labelY, 1),
                'anchor' => $anchor,
            ];
        }

        return $nodes;
    }

    /**
     * Élek felépítése párosításonként csoportosítva.
     */
    private function buildEdges(Collection $games, array $nodes): array
    {
        // Páronként csoportosítás (hazai-vendég sorrendtől függetlenül)
        $pairs = [];
        foreach ($games as $game) {
            if (! isset($nodes[$game->home_team_id], $nodes[$game->away_team_id])) {
                continue;
            }
            $key = $this->pairKey($game->home_team_id, $game->away_team_id);
            $pairs[$key][] = $game;
        }

        $edges = [];

        foreach ($pairs as $pairGames) {
            $directionCounts = [];

            foreach ($pairGames as $game) {
                $home = $nodes[$game->home_team_id];
                $away = $nodes[$game->away_team_id];

                if ($game->status === GameStatus::Finished) {
                    if ($game->home_score === $game->away_score) {
                        $directionCounts['draw'] = ($directionCounts['draw'] ?? 0) + 1;
                        $edges[] = $this->drawEdge($home, $away, $game, $directionCounts['draw'] - 1);
                    } else {
                        $winner = $game->home_score > $game->away_score ? $home : $away;
                        $loser = $game->home_score > $game->away_score ? $away : $home;
                        $dirKey = $winner['id'].'->'.$loser['id'];
                        $directionCounts[$dirKey] = ($directionCounts[$dirKey] ?? 0) + 1;
                        $edges[] = $this->resultEdge($winner, $loser, $game, $directionCounts[$dirKey] - 1);
                    }
                } else {
                    $live = in_array($game->status, [GameStatus::Live, GameStatus::Paused], true);
                    $edges[] = $this->upcomingEdge($home, $away, $game, $live);
                }
            }
        }

        return $edges;
    }

    /**
     * Lejátszott, döntést hozott meccs: ívelt nyíl a győztestől a vesztes felé.
     * Az ismétlődő azonos irányú meccsek egyre jobban kikanyarodnak.
     */
    private function resultEdge(array $winner, array $loser, Game $game, int $repeatIndex): array
    {
        [$x1, $y1, $x2, $y2] = $this->trimmedChord($winner, $loser);

        $dx = $x2 - $x1;
        $dy = $y2 - $y1;
        $length = max(1.0, hypot($dx, $dy));
        $ux = $dx / $length;
        $uy = $dy / $length;

        // Merőleges egységvektor (az utazási iránytól balra, SVG y-lefelé koordinátarendszerben)
        $px = -$uy;
        $py = $ux;

        $curvature = $length * 0.18 * (1 + 0.6 * $repeatIndex);
        $mx = ($x1 + $x2) / 2;
        $my = ($y1 + $y2) / 2;
        $cx = $mx + $px * $curvature;
        $cy = $my + $py * $curvature;

        // Nyílhegy a görbe végpontbeli érintője mentén (t=1: P1 - C irány)
        $tx = $x2 - $cx;
        $ty = $y2 - $cy;
        $tlen = max(1.0, hypot($tx, $ty));
        $tx /= $tlen;
        $ty /= $tlen;

        $arrowLength = 11;
        $arrowWidth = 6.5;
        $tipX = $x2;
        $tipY = $y2;
        $baseX = $tipX - $tx * $arrowLength;
        $baseY = $tipY - $ty * $arrowLength;
        // nyílhegy két szárnya: az érintőre merőlegesen
        $nx = -$ty;
        $ny = $tx;
        $p1 = round($tipX, 1).','.round($tipY, 1);
        $p2 = round($baseX + $nx * $arrowWidth / 2, 1).','.round($baseY + $ny * $arrowWidth / 2, 1);
        $p3 = round($baseX - $nx * $arrowWidth / 2, 1).','.round($baseY - $ny * $arrowWidth / 2, 1);

        // Eredménycímke a görbe felezőpontjában (t=0.5: 0.25P0 + 0.5C + 0.25P1)
        $labelX = 0.25 * $x1 + 0.5 * $cx + 0.25 * $x2;
        $labelY = 0.25 * $y1 + 0.5 * $cy + 0.25 * $y2;

        $diff = abs($game->home_score - $game->away_score);
        $width = 2 + min($diff, 8) * 0.7;

        $homeName = $game->homeTeam->name;
        $awayName = $game->awayTeam->name;

        return [
            'type' => 'result',
            'path' => sprintf('M %.1f %.1f Q %.1f %.1f %.1f %.1f', $x1, $y1, $cx, $cy, $x2, $y2),
            'width' => round($width, 1),
            'color' => $winner['color'],
            'arrow' => "$p1 $p2 $p3",
            'label' => $game->home_score.'–'.$game->away_score,
            'labelX' => round($labelX, 1),
            'labelY' => round($labelY, 1),
            'title' => "{$homeName} {$game->home_score}–{$game->away_score} {$awayName} · {$game->round}. forduló",
        ];
    }

    /**
     * Döntetlen: egyenes, nyíl nélküli szürke vonal.
     */
    private function drawEdge(array $home, array $away, Game $game, int $repeatIndex): array
    {
        [$x1, $y1, $x2, $y2] = $this->trimmedChord($home, $away);

        // Ismétlődő döntetlenek kis merőleges eltolással
        $offset = $repeatIndex * 8;
        if ($offset > 0) {
            $dx = $x2 - $x1;
            $dy = $y2 - $y1;
            $length = max(1.0, hypot($dx, $dy));
            $px = -$dy / $length;
            $py = $dx / $length;
            $half = $offset / 2;
            $x1 += $px * $half;
            $y1 += $py * $half;
            $x2 += $px * $half;
            $y2 += $py * $half;
        }

        return [
            'type' => 'draw',
            'path' => sprintf('M %.1f %.1f L %.1f %.1f', $x1, $y1, $x2, $y2),
            'width' => 2.5,
            'color' => '#a1a1aa',
            'arrow' => null,
            'label' => $game->home_score.'–'.$game->away_score,
            'labelX' => round(($x1 + $x2) / 2, 1),
            'labelY' => round(($y1 + $y2) / 2, 1),
            'title' => "{$game->homeTeam->name} {$game->home_score}–{$game->away_score} {$game->awayTeam->name} · döntetlen · {$game->round}. forduló",
        ];
    }

    /**
     * Még le nem játszott (vagy éppen futó) párosítás: szaggatott halvány vonal.
     */
    private function upcomingEdge(array $home, array $away, Game $game, bool $live): array
    {
        [$x1, $y1, $x2, $y2] = $this->trimmedChord($home, $away);

        return [
            'type' => 'upcoming',
            'path' => sprintf('M %.1f %.1f L %.1f %.1f', $x1, $y1, $x2, $y2),
            'width' => $live ? 2.5 : 1.5,
            'color' => $live ? '#f59e0b' : '#52525b',
            'arrow' => null,
            'label' => null,
            'labelX' => null,
            'labelY' => null,
            'title' => $live
                ? "ÉLŐ: {$game->homeTeam->name} – {$game->awayTeam->name} · {$game->round}. forduló"
                : "Még nem játszották: {$game->homeTeam->name} – {$game->awayTeam->name} · {$game->round}. forduló",
        ];
    }

    /**
     * A két csomópont közti húr, mindkét végén a csomópont-sugarral + réssel megrövidítve.
     *
     * @return array{0: float, 1: float, 2: float, 3: float}
     */
    private function trimmedChord(array $from, array $to): array
    {
        $dx = $to['x'] - $from['x'];
        $dy = $to['y'] - $from['y'];
        $length = max(1.0, hypot($dx, $dy));
        $ux = $dx / $length;
        $uy = $dy / $length;

        $startGap = self::NODE_RADIUS + 5;
        $endGap = self::NODE_RADIUS + 16; // hely a nyílhegynek

        return [
            $from['x'] + $ux * $startGap,
            $from['y'] + $uy * $startGap,
            $to['x'] - $ux * $endGap,
            $to['y'] - $uy * $endGap,
        ];
    }

    private function pairKey(int $a, int $b): string
    {
        return $a < $b ? "$a-$b" : "$b-$a";
    }
}
