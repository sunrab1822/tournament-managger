<?php

namespace Tests\Feature;

use App\Enums\GameStatus;
use App\Models\Game;
use App\Models\Team;
use App\Models\Tournament;
use App\Services\TournamentGraphBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GraphBuilderTest extends TestCase
{
    use RefreshDatabase;

    private function makeTournamentWithTeams(int $count): array
    {
        $tournament = Tournament::factory()->create();
        $teams = Team::factory()->count($count)->create(['tournament_id' => $tournament->id]);

        return [$tournament, $teams];
    }

    private function finishedGame(Tournament $tournament, Team $home, Team $away, int $homeScore, int $awayScore, int $round = 1): Game
    {
        return Game::create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'round' => $round,
            'status' => GameStatus::Finished,
            'home_score' => $homeScore,
            'away_score' => $awayScore,
            'duration_seconds' => 600,
            'remaining_seconds' => 0,
        ]);
    }

    public function test_graph_has_a_node_per_team_on_a_circle(): void
    {
        [$tournament, $teams] = $this->makeTournamentWithTeams(6);

        $graph = (new TournamentGraphBuilder)->build($tournament);

        $this->assertCount(6, $graph['nodes']);

        // Minden csomópont középponttól azonos távolságra van (kör mentén)
        foreach ($graph['nodes'] as $node) {
            $distance = hypot($node['x'] - 400, $node['y'] - 320);
            $this->assertEqualsWithDelta(232, $distance, 0.5, 'A csomópont nincs a körívon');
        }
    }

    public function test_first_team_is_at_the_top(): void
    {
        [$tournament, $teams] = $this->makeTournamentWithTeams(4);

        $graph = (new TournamentGraphBuilder)->build($tournament);
        $first = $graph['nodes'][0];

        // -90 fok: a kör teteje → x ≈ középpont, y < középpont
        $this->assertEqualsWithDelta(400, $first['x'], 0.5);
        $this->assertLessThan(320, $first['y']);
    }

    public function test_decisive_game_produces_arrow_from_winner_to_loser(): void
    {
        [$tournament, $teams] = $this->makeTournamentWithTeams(4);
        [$a, $b] = $teams->values();

        $this->finishedGame($tournament, $a, $b, 5, 2);

        $graph = (new TournamentGraphBuilder)->build($tournament);
        $resultEdges = collect($graph['edges'])->where('type', 'result');

        $this->assertCount(1, $resultEdges);
        $edge = $resultEdges->first();

        // A győztes színe az él színe
        $this->assertSame($a->color, $edge['color']);
        // Van nyílhegy és eredménycímke
        $this->assertNotNull($edge['arrow']);
        $this->assertSame('5–2', $edge['label']);
        // A vastagság a különbséget tükrözi: 2 + min(3,8)*0.7 = 4.1
        $this->assertEqualsWithDelta(4.1, $edge['width'], 0.01);
    }

    public function test_thicker_edge_for_bigger_margin(): void
    {
        [$tournament, $teams] = $this->makeTournamentWithTeams(4);
        [$a, $b, $c] = $teams->values();

        $this->finishedGame($tournament, $a, $b, 1, 0);
        $this->finishedGame($tournament, $a, $c, 9, 0);

        $graph = (new TournamentGraphBuilder)->build($tournament);
        $widths = collect($graph['edges'])->where('type', 'result')->pluck('width')->sort()->values();

        $this->assertTrue($widths[0] < $widths[1], 'A nagyobb különbségű győzelemnek vastagabb nyila kell legyen');
    }

    public function test_draw_produces_line_without_arrow(): void
    {
        [$tournament, $teams] = $this->makeTournamentWithTeams(4);
        [$a, $b] = $teams->values();

        $this->finishedGame($tournament, $a, $b, 3, 3);

        $graph = (new TournamentGraphBuilder)->build($tournament);
        $draws = collect($graph['edges'])->where('type', 'draw');

        $this->assertCount(1, $draws);
        $this->assertNull($draws->first()['arrow']);
        $this->assertSame('3–3', $draws->first()['label']);
    }

    public function test_scheduled_game_produces_dotted_upcoming_edge(): void
    {
        [$tournament, $teams] = $this->makeTournamentWithTeams(4);
        [$a, $b] = $teams->values();

        Game::create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $a->id,
            'away_team_id' => $b->id,
            'round' => 1,
            'status' => GameStatus::Scheduled,
            'home_score' => 0,
            'away_score' => 0,
            'duration_seconds' => 600,
            'remaining_seconds' => 600,
        ]);

        $graph = (new TournamentGraphBuilder)->build($tournament);
        $upcoming = collect($graph['edges'])->where('type', 'upcoming');

        $this->assertCount(1, $upcoming);
        $this->assertNull($upcoming->first()['label']);
    }

    public function test_reverse_fixtures_bow_to_opposite_sides(): void
    {
        [$tournament, $teams] = $this->makeTournamentWithTeams(4);
        [$a, $b] = $teams->values();

        // Oda-vissza győzelem: mindkét irányban van nyíl
        $this->finishedGame($tournament, $a, $b, 4, 1, 1);
        $this->finishedGame($tournament, $b, $a, 2, 0, 2);

        $graph = (new TournamentGraphBuilder)->build($tournament);
        $edges = collect($graph['edges'])->where('type', 'result')->values();

        $this->assertCount(2, $edges);
        // A két görbe vezérlőpontja eltér → nem fedik egymást
        $this->assertNotSame($edges[0]['path'], $edges[1]['path']);
    }

    public function test_no_edges_without_games(): void
    {
        [$tournament, $teams] = $this->makeTournamentWithTeams(4);

        $graph = (new TournamentGraphBuilder)->build($tournament);

        $this->assertCount(0, $graph['edges']);
    }
}
