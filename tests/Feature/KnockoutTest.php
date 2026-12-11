<?php

namespace Tests\Feature;

use App\Enums\GameStatus;
use App\Enums\TournamentFormat;
use App\Models\Game;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Services\BracketGenerator;
use App\Services\BracketLayoutBuilder;
use App\Services\GameTimerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class KnockoutTest extends TestCase
{
    use RefreshDatabase;

    private function knockoutTournament(int $teamCount): array
    {
        $tournament = Tournament::factory()->create(['format' => TournamentFormat::Knockout]);
        $teams = Team::factory()->count($teamCount)->create(['tournament_id' => $tournament->id]);

        return [$tournament, $teams];
    }

    private function finishGame(Game $game, int $homeScore, int $awayScore): void
    {
        $game->forceFill([
            'status' => GameStatus::Live,
            'home_score' => $homeScore,
            'away_score' => $awayScore,
        ])->save();

        (new GameTimerService)->finish($game->refresh());
    }

    // ---------- Generátor ----------

    public function test_bracket_power_of_two_teams_full_tree(): void
    {
        [$tournament] = $this->knockoutTournament(8);

        $count = (new BracketGenerator)->generate($tournament);

        // 8 csapat → 7 meccs (N-1), 3 forduló
        $this->assertSame(7, $count);
        $this->assertSame(4, Game::where('round', 1)->count());
        $this->assertSame(2, Game::where('round', 2)->count());
        $this->assertSame(1, Game::where('round', 3)->count());

        // Minden első fordulós meccsen van két csapat
        foreach (Game::where('round', 1)->get() as $game) {
            $this->assertNotNull($game->home_team_id);
            $this->assertNotNull($game->away_team_id);
        }

        // A döntőnek nincs célmeccse
        $final = Game::where('round', 3)->first();
        $this->assertNull($final->next_game_id);
    }

    public function test_bracket_six_teams_has_byes_in_second_round(): void
    {
        [$tournament] = $this->knockoutTournament(6);

        $count = (new BracketGenerator)->generate($tournament);

        // 6 csapat → 5 meccs; az első fordulóban csak 2 meccs (4 csapat), 2 bye
        $this->assertSame(5, $count);
        $this->assertSame(2, Game::where('round', 1)->count());

        // A második fordulóban pontosan 2 bye-csapat ül már bent
        $preFilled = 0;
        foreach (Game::where('round', 2)->get() as $game) {
            $preFilled += ($game->home_team_id ? 1 : 0) + ($game->away_team_id ? 1 : 0);
        }
        $this->assertSame(2, $preFilled);
    }

    public function test_bracket_links_form_correct_tree(): void
    {
        [$tournament] = $this->knockoutTournament(8);
        (new BracketGenerator)->generate($tournament);

        // Minden nem-döntő meccs célmeccse a következő fordulóban van
        foreach (Game::whereNotNull('next_game_id')->get() as $game) {
            $this->assertSame($game->round + 1, $game->nextGame->round);
            $this->assertContains($game->next_slot, ['home', 'away']);
        }

        // Minden második+ fordulós slot pontosan egy beszálló ágat kap
        foreach (Game::where('round', '>', 1)->get() as $game) {
            $homeFeeders = Game::where('next_game_id', $game->id)->where('next_slot', 'home')->count();
            $awayFeeders = Game::where('next_game_id', $game->id)->where('next_slot', 'away')->count();
            $this->assertLessThanOrEqual(1, $homeFeeders);
            $this->assertLessThanOrEqual(1, $awayFeeders);
        }
    }

    public function test_bracket_two_teams_single_final(): void
    {
        [$tournament, $teams] = $this->knockoutTournament(2);

        $count = (new BracketGenerator)->generate($tournament);

        $this->assertSame(1, $count);
        $game = Game::sole();
        $this->assertNotNull($game->home_team_id);
        $this->assertNotNull($game->away_team_id);
        $this->assertNull($game->next_game_id);
    }

    public function test_bracket_regeneration_blocked_after_start(): void
    {
        [$tournament] = $this->knockoutTournament(4);
        (new BracketGenerator)->generate($tournament);

        Game::first()->forceFill(['status' => GameStatus::Finished])->save();

        $this->expectException(ValidationException::class);
        (new BracketGenerator)->generate($tournament);
    }

    // ---------- Továbbjutás ----------

    public function test_winner_advances_to_next_round_slot(): void
    {
        [$tournament] = $this->knockoutTournament(4);
        (new BracketGenerator)->generate($tournament);

        $semi1 = Game::where('round', 1)->orderBy('id')->first();
        $winnerId = $semi1->home_team_id;

        $this->finishGame($semi1, 5, 2);

        $final = Game::whereNull('next_game_id')->first();
        $slot = $semi1->next_slot === 'home' ? 'home_team_id' : 'away_team_id';
        $this->assertSame($winnerId, $final->refresh()->{$slot});
    }

    public function test_champion_path_through_full_bracket(): void
    {
        [$tournament] = $this->knockoutTournament(4);
        (new BracketGenerator)->generate($tournament);

        // Mindkét elődöntő lejátszva → a döntő teljesen betöltődik
        foreach (Game::where('round', 1)->get() as $i => $semi) {
            $this->finishGame($semi, 3 + $semi->id % 2, 1);
        }

        $final = Game::whereNull('next_game_id')->first()->refresh();
        $this->assertNotNull($final->home_team_id);
        $this->assertNotNull($final->away_team_id);
        $this->assertNotSame($final->home_team_id, $final->away_team_id);
    }

    public function test_knockout_draw_cannot_be_finished(): void
    {
        [$tournament] = $this->knockoutTournament(4);
        (new BracketGenerator)->generate($tournament);

        $semi = Game::where('round', 1)->first();
        $semi->forceFill(['status' => GameStatus::Live, 'home_score' => 2, 'away_score' => 2])->save();

        $this->expectException(ValidationException::class);
        (new GameTimerService)->finish($semi->refresh());
    }

    public function test_knockout_draw_expiry_stays_live_and_counts_negative(): void
    {
        [$tournament] = $this->knockoutTournament(4);
        (new BracketGenerator)->generate($tournament);

        $semi = Game::where('round', 1)->first();
        $semi->forceFill([
            'status' => GameStatus::Live,
            'home_score' => 1,
            'away_score' => 1,
            'timer_ends_at' => now()->subMinute(),
        ])->save();

        $this->assertSame(GameStatus::Live, $semi->refresh()->status);
        $this->assertLessThan(0, $semi->currentRemainingSeconds());
    }

    public function test_round_robin_draw_expiry_stays_live_until_manual_finish(): void
    {
        $tournament = Tournament::factory()->create(['format' => TournamentFormat::RoundRobin]);
        $home = Team::factory()->create(['tournament_id' => $tournament->id]);
        $away = Team::factory()->create(['tournament_id' => $tournament->id]);
        $game = Game::create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'round' => 1,
            'status' => GameStatus::Live,
            'home_score' => 2,
            'away_score' => 2,
            'duration_seconds' => 600,
            'timer_ends_at' => now()->subMinute(),
        ]);

        $this->assertSame(GameStatus::Live, $game->refresh()->status);
        $this->assertLessThan(0, $game->currentRemainingSeconds());

        (new GameTimerService)->finish($game->refresh());

        $this->assertSame(GameStatus::Finished, $game->refresh()->status);
    }

    public function test_teamless_game_cannot_be_started(): void
    {
        [$tournament] = $this->knockoutTournament(4);
        (new BracketGenerator)->generate($tournament);

        $final = Game::whereNull('next_game_id')->first();
        $this->assertNull($final->home_team_id);

        (new GameTimerService)->start($final);

        $this->assertSame(GameStatus::Scheduled, $final->refresh()->status);
    }

    // ---------- Layout ----------

    public function test_layout_produces_box_per_game_and_final_column(): void
    {
        [$tournament] = $this->knockoutTournament(8);
        (new BracketGenerator)->generate($tournament);

        $layout = (new BracketLayoutBuilder)->build($tournament);

        $this->assertCount(7, $layout['boxes']);
        $this->assertCount(3, $layout['roundLabels']);

        // A döntő a legnagyobb x-pozíción van
        $finalsBoxX = max(array_column($layout['boxes'], 'x'));
        $final = Game::whereNull('next_game_id')->first();
        $finalBox = collect($layout['boxes'])->firstWhere('gameId', $final->id);
        $this->assertSame($finalsBoxX, $finalBox['x']);

        // Fordulófeliratok magyarul
        $texts = array_column($layout['roundLabels'], 'text');
        $this->assertContains('Döntő', $texts);
        $this->assertContains('Elődöntő', $texts);
    }

    public function test_layout_connectors_link_feeders(): void
    {
        [$tournament] = $this->knockoutTournament(8);
        (new BracketGenerator)->generate($tournament);

        $layout = (new BracketLayoutBuilder)->build($tournament);

        // 8 csapat: 4+2 = 6 kapcsolat (a döntőnek nincs kimenő)
        $this->assertCount(6, $layout['connectors']);
    }

    // ---------- Feature / publikus felület ----------

    public function test_knockout_tournament_page_shows_bracket_not_standings(): void
    {
        [$tournament] = $this->knockoutTournament(4);
        $tournament->update(['status' => 'active']);
        (new BracketGenerator)->generate($tournament);

        $response = $this->get("/verseny/{$tournament->id}");

        $response->assertOk();
        $response->assertSee('Versenyfa');
        $response->assertDontSee('Tabella');
    }

    public function test_round_robin_page_shows_standings_not_bracket(): void
    {
        $tournament = Tournament::factory()->create(['status' => 'active']);
        Team::factory()->count(2)->create(['tournament_id' => $tournament->id]);

        $response = $this->get("/verseny/{$tournament->id}");

        $response->assertOk();
        $response->assertSee('Tabella');
        $response->assertDontSee('Versenyfa');
    }

    // ---------- Korrekció ----------

    public function test_correction_flips_winner_reslots_when_target_not_started(): void
    {
        [$tournament] = $this->knockoutTournament(4);
        (new BracketGenerator)->generate($tournament);

        $semi = Game::where('round', 1)->orderBy('id')->first();
        $this->finishGame($semi, 5, 2);

        $final = Game::whereNull('next_game_id')->first()->refresh();
        $slot = $semi->next_slot === 'home' ? 'home_team_id' : 'away_team_id';
        $this->assertSame($semi->home_team_id, $final->{$slot});

        // Korrekció: a vendég nyer mégis
        $semi->forceFill(['home_score' => 1, 'away_score' => 4])->save();
        $warning = (new \App\Services\BracketService)->resyncAfterCorrection($semi->refresh());

        $this->assertNull($warning);
        $this->assertSame($semi->away_team_id, $final->refresh()->{$slot});
    }

    public function test_correction_warns_when_target_already_started(): void
    {
        [$tournament] = $this->knockoutTournament(4);
        (new BracketGenerator)->generate($tournament);

        $semi = Game::where('round', 1)->orderBy('id')->first();
        $this->finishGame($semi, 5, 2);

        // A döntő elindul
        $final = Game::whereNull('next_game_id')->first()->refresh();
        $final->forceFill(['status' => GameStatus::Live])->save();

        $semi->forceFill(['home_score' => 1, 'away_score' => 4])->save();
        $warning = (new \App\Services\BracketService)->resyncAfterCorrection($semi->refresh());

        $this->assertNotNull($warning);
    }
}
