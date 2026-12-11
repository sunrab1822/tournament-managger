<?php

namespace Tests\Feature;

use App\Enums\GameStatus;
use App\Models\Game;
use App\Models\MatchEvent;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Services\GameTimerService;
use App\Services\RoundRobinGenerator;
use App\Services\ScoringService;
use App\Services\StandingsCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    use RefreshDatabase;

    // ---------- RoundRobinGenerator ----------

    public function test_round_robin_even_teams_each_pair_plays_once(): void
    {
        $tournament = Tournament::factory()->create();
        Team::factory()->count(4)->create(['tournament_id' => $tournament->id]);

        $generator = new RoundRobinGenerator;
        $count = $generator->generate($tournament);

        // 4 csapat → 4*3/2 = 6 meccs, 3 forduló
        $this->assertSame(6, $count);
        $this->assertSame(6, Game::count());

        // Nincs ismétlődő párosítás
        $pairs = Game::all()->map(fn (Game $g) => collect([$g->home_team_id, $g->away_team_id])->sort()->implode('-'));
        $this->assertSame(6, $pairs->unique()->count());

        // Fordulónként minden csapat max egyszer játszik
        foreach (Game::all()->groupBy('round') as $round => $games) {
            $teamIds = $games->flatMap(fn (Game $g) => [$g->home_team_id, $g->away_team_id]);
            $this->assertSame($teamIds->count(), $teamIds->unique()->count(), "A(z) {$round}. fordulóban egy csapat többször játszik");
        }
    }

    public function test_round_robin_odd_teams_with_bye(): void
    {
        $tournament = Tournament::factory()->create();
        Team::factory()->count(5)->create(['tournament_id' => $tournament->id]);

        $generator = new RoundRobinGenerator;
        $count = $generator->generate($tournament);

        // 5 csapat → 5*4/2 = 10 meccs, 5 forduló
        $this->assertSame(10, $count);
        $this->assertSame(5, Game::max('round'));
    }

    public function test_round_robin_home_and_away_doubles_games(): void
    {
        $tournament = Tournament::factory()->create();
        Team::factory()->count(4)->create(['tournament_id' => $tournament->id]);

        $count = (new RoundRobinGenerator)->generate($tournament, homeAndAway: true);

        $this->assertSame(12, $count);
        $this->assertSame(6, Game::max('round'));
    }

    public function test_round_robin_fails_with_too_few_teams(): void
    {
        $tournament = Tournament::factory()->create();
        Team::factory()->create(['tournament_id' => $tournament->id]);

        $this->expectException(ValidationException::class);
        (new RoundRobinGenerator)->generate($tournament);
    }

    public function test_round_robin_fails_if_games_started(): void
    {
        $tournament = Tournament::factory()->create();
        Team::factory()->count(4)->create(['tournament_id' => $tournament->id]);

        (new RoundRobinGenerator)->generate($tournament);

        $game = Game::first();
        $game->forceFill(['status' => GameStatus::Finished])->save();

        $this->expectException(ValidationException::class);
        (new RoundRobinGenerator)->generate($tournament);
    }

    // ---------- ScoringService ----------

    public function test_add_points_creates_event_and_updates_score(): void
    {
        [$game, $home, $away, $referee] = $this->liveGameSetup();
        $scoring = new ScoringService;

        $scoring->addPoints($game, $home, 2, $referee);
        $scoring->addPoints($game, $home, 3, $referee);
        $scoring->addPoints($game, $away, 1, $referee);

        $game->refresh();
        $this->assertSame(5, $game->home_score);
        $this->assertSame(1, $game->away_score);
        $this->assertSame(3, MatchEvent::count());
    }

    public function test_subtract_points_not_below_zero(): void
    {
        [$game, $home, $away, $referee] = $this->liveGameSetup();
        $scoring = new ScoringService;

        $scoring->addPoints($game, $home, 2, $referee);
        $scoring->addPoints($game, $home, -1, $referee);
        $this->assertSame(1, $game->refresh()->home_score);

        $this->expectException(ValidationException::class);
        $scoring->addPoints($game, $home, -5, $referee);
    }

    public function test_cannot_score_scheduled_game(): void
    {
        [$game, $home, $away, $referee] = $this->liveGameSetup(GameStatus::Scheduled);
        $scoring = new ScoringService;

        $this->expectException(ValidationException::class);
        $scoring->addPoints($game, $home, 1, $referee);
    }

    public function test_undo_event_recalculates_score(): void
    {
        [$game, $home, $away, $referee] = $this->liveGameSetup();
        $scoring = new ScoringService;

        $event = $scoring->addPoints($game, $home, 3, $referee);
        $this->assertSame(3, $game->refresh()->home_score);

        $scoring->undoEvent($event->refresh());
        $this->assertSame(0, $game->refresh()->home_score);
        $this->assertNotNull($event->refresh()->undone_at);
    }

    public function test_admin_correction_on_finished_game(): void
    {
        [$game, $home, $away, $referee] = $this->liveGameSetup();
        $scoring = new ScoringService;

        $scoring->addPoints($game, $home, 2, $referee);
        (new GameTimerService)->finish($game);

        // Befejezett meccsen a sima pontozás tiltva
        try {
            $scoring->addPoints($game->refresh(), $home, 1, $referee);
            $this->fail('Befejezett meccset nem lehetne pontozni');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }

        $admin = User::factory()->admin()->create();
        $scoring->correctScore($game->refresh(), $home, 5, $admin);

        $this->assertSame(5, $game->refresh()->home_score);
        $correction = MatchEvent::where('note', 'Adminisztrátori korrekció')->first();
        $this->assertNotNull($correction);
        $this->assertSame(3, $correction->points); // 2 → 5 = +3 diff
    }

    // ---------- GameTimerService ----------

    public function test_timer_start_pause_finish(): void
    {
        [$game] = $this->liveGameSetup(GameStatus::Scheduled);
        $timer = new GameTimerService;

        $this->assertSame(600, $game->duration_seconds);

        $timer->start($game);
        $this->assertSame(GameStatus::Live, $game->refresh()->status);
        $this->assertNotNull($game->timer_ends_at);
        $this->assertNotNull($game->started_at);

        $this->travel(100)->seconds();
        $timer->pause($game->refresh());
        $this->assertSame(GameStatus::Paused, $game->refresh()->status);
        $this->assertSame(500, $game->remaining_seconds);
        $this->assertNull($game->timer_ends_at);

        $this->travel(60)->seconds(); // szünet alatt az óra nem jár
        $timer->start($game->refresh());
        $this->assertSame(GameStatus::Live, $game->refresh()->status);

        $timer->finish($game->refresh());
        $this->assertSame(GameStatus::Finished, $game->refresh()->status);
        $this->assertSame(0, $game->remaining_seconds);
    }

    public function test_timer_expiry_does_not_finish_and_counts_negative(): void
    {
        [$game] = $this->liveGameSetup(GameStatus::Scheduled);
        $timer = new GameTimerService;

        $timer->start($game);
        $this->travel(601)->seconds();

        $this->assertSame(GameStatus::Live, $game->refresh()->status);
        $this->assertSame(-1, $game->currentRemainingSeconds());
    }

    public function test_timer_not_expired_stays_positive(): void
    {
        [$game] = $this->liveGameSetup(GameStatus::Scheduled);
        $timer = new GameTimerService;

        $timer->start($game);
        $this->travel(100)->seconds();

        $this->assertSame(GameStatus::Live, $game->refresh()->status);
        $this->assertSame(500, $game->currentRemainingSeconds());
    }

    public function test_overtime_pause_and_resume_keeps_negative_time(): void
    {
        [$game] = $this->liveGameSetup(GameStatus::Scheduled);
        $timer = new GameTimerService;

        $timer->start($game);
        $this->travel(610)->seconds();
        $timer->pause($game->refresh());

        $this->assertSame(GameStatus::Paused, $game->refresh()->status);
        $this->assertSame(-10, $game->remaining_seconds);

        $this->travel(60)->seconds();
        $timer->start($game->refresh());
        $this->travel(5)->seconds();

        $this->assertSame(GameStatus::Live, $game->refresh()->status);
        $this->assertSame(-15, $game->currentRemainingSeconds());
    }

    // ---------- StandingsCalculator ----------

    public function test_standings_calculation(): void
    {
        $tournament = Tournament::factory()->create([
            'win_points' => 3, 'draw_points' => 1, 'loss_points' => 0,
        ]);
        $teams = Team::factory()->count(3)->create(['tournament_id' => $tournament->id]);
        [$a, $b, $c] = $teams;

        // A megveri B-t 5:2-re, A döntetlent játszik C-vel 3:3
        $this->finishedGame($tournament, $a, $b, 5, 2);
        $this->finishedGame($tournament, $a, $c, 3, 3);

        $standings = (new StandingsCalculator)->calculate($tournament);

        // A: 4 pont (GY+D), C: 1 pont, B: 0 pont
        $this->assertSame($a->id, $standings[0]['team']->id);
        $this->assertSame(4, $standings[0]['points']);
        $this->assertSame(1, $standings[0]['won']);
        $this->assertSame(1, $standings[0]['drawn']);
        $this->assertSame(8, $standings[0]['points_for']);

        $this->assertSame($c->id, $standings[1]['team']->id);
        $this->assertSame(1, $standings[1]['points']);

        $this->assertSame($b->id, $standings[2]['team']->id);
        $this->assertSame(0, $standings[2]['points']);
        $this->assertSame(1, $standings[2]['lost']);
    }

    public function test_standings_only_counts_finished_games(): void
    {
        $tournament = Tournament::factory()->create();
        $teams = Team::factory()->count(2)->create(['tournament_id' => $tournament->id]);
        [$a, $b] = $teams;

        // Egy befejezett + egy még csak várakozó meccs
        $this->finishedGame($tournament, $a, $b, 4, 1);
        Game::factory()->create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $b->id,
            'away_team_id' => $a->id,
            'status' => GameStatus::Scheduled,
        ]);

        $standings = (new StandingsCalculator)->calculate($tournament);
        $this->assertSame(1, $standings[0]['played']);
    }

    // ---------- segédfüggvények ----------

    protected function liveGameSetup(GameStatus $status = GameStatus::Live): array
    {
        $tournament = Tournament::factory()->create();
        $home = Team::factory()->create(['tournament_id' => $tournament->id]);
        $away = Team::factory()->create(['tournament_id' => $tournament->id]);
        $referee = User::factory()->create();

        $game = Game::factory()->create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'status' => $status,
            'duration_seconds' => 600,
            'remaining_seconds' => 600,
        ]);

        return [$game, $home, $away, $referee];
    }

    protected function finishedGame(Tournament $tournament, Team $home, Team $away, int $homeScore, int $awayScore): Game
    {
        return Game::factory()->create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'status' => GameStatus::Finished,
            'home_score' => $homeScore,
            'away_score' => $awayScore,
        ]);
    }
}
