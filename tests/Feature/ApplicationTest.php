<?php

namespace Tests\Feature;

use App\Enums\GameStatus;
use App\Enums\TournamentStatus;
use App\Livewire\Referee\GameControl;
use App\Models\Game;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    use RefreshDatabase;

    // ---------- Hozzáférés / jogosultság ----------

    public function test_public_pages_accessible_without_login(): void
    {
        $tournament = Tournament::factory()->create(['status' => TournamentStatus::Active]);
        $home = Team::factory()->create(['tournament_id' => $tournament->id]);
        $away = Team::factory()->create(['tournament_id' => $tournament->id]);
        $game = Game::factory()->create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
        ]);

        $this->get('/')->assertOk();
        $this->get("/verseny/{$tournament->id}")->assertOk();
        $this->get("/merkozes/{$game->id}")->assertOk();
        $this->get("/kijelzo/{$tournament->id}")->assertOk();
    }

    public function test_tournament_page_contains_result_graph(): void
    {
        $tournament = Tournament::factory()->create(["status" => TournamentStatus::Active]);
        $home = Team::factory()->create(["tournament_id" => $tournament->id, "name" => "Alfa FC"]);
        $away = Team::factory()->create(["tournament_id" => $tournament->id, "name" => "Béta SE"]);
        Game::factory()->create([
            "tournament_id" => $tournament->id,
            "home_team_id" => $home->id,
            "away_team_id" => $away->id,
            "status" => \App\Enums\GameStatus::Finished,
            "home_score" => 4,
            "away_score" => 1,
        ]);

        $response = $this->get("/verseny/{$tournament->id}");

        $response->assertOk();
        $response->assertSee("Eredménygráf");
        $response->assertSee("<svg", false);
        $response->assertSee("4–1", false);
    }
    public function test_guests_cannot_access_referee_and_admin_pages(): void
    {
        $this->get('/biro')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/birok')->assertRedirect('/login');
    }

    public function test_referee_cannot_access_admin_pages(): void
    {
        $referee = User::factory()->create();

        $this->actingAs($referee)->get('/admin')->assertForbidden();
        $this->actingAs($referee)->get('/admin/birok')->assertForbidden();
        $this->actingAs($referee)->get('/admin/versenyek')->assertForbidden();
    }

    public function test_referee_can_access_referee_pages(): void
    {
        $referee = User::factory()->create();
        $this->actingAs($referee)->get('/biro')->assertOk();
    }

    public function test_admin_can_access_everything(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/admin/birok')->assertOk();
        $this->actingAs($admin)->get('/admin/versenyek')->assertOk();
        $this->actingAs($admin)->get('/biro')->assertOk();
    }

    public function test_registration_route_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_dashboard_redirects_by_role(): void
    {
        $admin = User::factory()->admin()->create();
        $referee = User::factory()->create();

        $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($referee)->get('/dashboard')->assertRedirect(route('referee.dashboard'));
    }

    public function test_login_works_with_seeded_style_credentials(): void
    {
        User::factory()->create(['email' => 'biro@example.com']);

        \Livewire\Volt\Volt::test('auth.login')
            ->set('email', 'biro@example.com')
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertAuthenticated();
    }

    // ---------- Bíró vezérlőpanel (Livewire) ----------

    public function test_game_clock_formats_negative_overtime(): void
    {
        $html = view('components.game-clock', [
            'seconds' => -61,
            'running' => true,
            'clockId' => 'test',
        ])->render();

        $this->assertStringContainsString('-01:01', $html);
        $this->assertStringContainsString('gameClockData(-61, true)', $html);
    }

    public function test_referee_can_control_match_via_game_control(): void
    {
        [$game, $home, $away, $referee] = $this->gameSetup(GameStatus::Scheduled);

        Livewire::actingAs($referee)
            ->test(GameControl::class, ['game' => $game])
            // Óra indítása
            ->call('startTimer')
            ->assertHasNoErrors();

        $this->assertSame(GameStatus::Live, $game->refresh()->status);

        // Pontozás
        Livewire::actingAs($referee)
            ->test(GameControl::class, ['game' => $game])
            ->call('addPoints', 'home', 2)
            ->call('addPoints', 'home', 3)
            ->call('addPoints', 'away', 1)
            ->assertHasNoErrors();

        $this->assertSame(5, $game->refresh()->home_score);
        $this->assertSame(1, $game->away_score);

        // Szünet + befejezés
        Livewire::actingAs($referee)
            ->test(GameControl::class, ['game' => $game])
            ->call('pauseTimer');
        $this->assertSame(GameStatus::Paused, $game->refresh()->status);

        Livewire::actingAs($referee)
            ->test(GameControl::class, ['game' => $game])
            ->call('finishGame');
        $this->assertSame(GameStatus::Finished, $game->refresh()->status);
    }

    public function test_referee_cannot_score_before_start(): void
    {
        [$game, $home, $away, $referee] = $this->gameSetup(GameStatus::Scheduled);

        Livewire::actingAs($referee)
            ->test(GameControl::class, ['game' => $game])
            ->call('addPoints', 'home', 1)
            ->assertHasErrors(['scoring']);

        $this->assertSame(0, $game->refresh()->home_score);
    }

    public function test_undo_via_game_control(): void
    {
        [$game, $home, $away, $referee] = $this->gameSetup(GameStatus::Live);

        $scoring = new \App\Services\ScoringService;
        $event = $scoring->addPoints($game, $home, 3, $referee);
        $this->assertSame(3, $game->refresh()->home_score);

        Livewire::actingAs($referee)
            ->test(GameControl::class, ['game' => $game])
            ->call('undoEvent', $event->id)
            ->assertHasNoErrors();

        $this->assertSame(0, $game->refresh()->home_score);
    }

    public function test_duration_update_only_when_scheduled(): void
    {
        [$game, $home, $away, $referee] = $this->gameSetup(GameStatus::Scheduled);

        Livewire::actingAs($referee)
            ->test(GameControl::class, ['game' => $game])
            ->set('durationMinutes', 15)
            ->call('updateDuration')
            ->assertHasNoErrors();

        $this->assertSame(900, $game->refresh()->duration_seconds);
    }

    public function test_duration_preset_via_game_control(): void
    {
        [$game, $home, $away, $referee] = $this->gameSetup(GameStatus::Scheduled);

        Livewire::actingAs($referee)
            ->test(GameControl::class, ['game' => $game])
            ->call('setDurationPreset', 20)
            ->assertHasNoErrors();

        $this->assertSame(1200, $game->refresh()->duration_seconds);
    }

    // ---------- Admin Livewire komponensek ----------

    public function test_admin_can_create_referee(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\RefereeManager::class)
            ->set('name', 'Teszt Bíró')
            ->set('email', 'ujbiro@example.com')
            ->set('password', 'jelszo123')
            ->call('createUser')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'ujbiro@example.com',
            'role' => 'referee',
        ]);
    }

    public function test_admin_can_create_tournament_team_game_flow(): void
    {
        $admin = User::factory()->admin()->create();

        // Verseny létrehozása
        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\TournamentManager::class)
            ->set('name', 'Teszt Kupa')
            ->set('status', 'active')
            ->set('win_points', 3)
            ->set('draw_points', 1)
            ->set('loss_points', 0)
            ->set('durationMinutes', 10)
            ->call('createTournament')
            ->assertHasNoErrors();

        $tournament = Tournament::where('name', 'Teszt Kupa')->firstOrFail();

        // Csapatok
        foreach (['A csapat', 'B csapat', 'C csapat', 'D csapat'] as $name) {
            Livewire::actingAs($admin)
                ->test(\App\Livewire\Admin\TeamManager::class, ['tournament' => $tournament])
                ->set('name', $name)
                ->call('createTeam')
                ->assertHasNoErrors();
        }

        $this->assertSame(4, $tournament->teams()->count());

        // Sorsolás generálása
        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\GameManager::class, ['tournament' => $tournament])
            ->call('generateSchedule')
            ->assertHasNoErrors();

        // 4 csapat → 6 meccs
        $this->assertSame(6, $tournament->games()->count());
    }

    public function test_admin_correction_via_game_manager(): void
    {
        $admin = User::factory()->admin()->create();
        [$game, $home, $away, $referee] = $this->gameSetup(GameStatus::Finished);
        $game->forceFill(['home_score' => 2, 'away_score' => 1])->save();

        Livewire::actingAs($admin)
            ->test(\App\Livewire\Admin\GameManager::class, ['tournament' => $game->tournament])
            ->call('startCorrection', $game->id)
            ->set('correctHomeScore', 5)
            ->set('correctAwayScore', 1)
            ->call('saveCorrection')
            ->assertHasNoErrors();

        $this->assertSame(5, $game->refresh()->home_score);
    }

    // ---------- Nézői oldalak tartalma ----------

    public function test_tournament_page_shows_teams_and_scores(): void
    {
        $tournament = Tournament::factory()->create(['status' => TournamentStatus::Active, 'name' => 'Proba Kupa']);
        $home = Team::factory()->create(['tournament_id' => $tournament->id, 'name' => 'Alma FC']);
        $away = Team::factory()->create(['tournament_id' => $tournament->id, 'name' => 'Körte SC']);

        Game::factory()->create([
            'tournament_id' => $tournament->id,
            'home_team_id' => $home->id,
            'away_team_id' => $away->id,
            'status' => GameStatus::Finished,
            'home_score' => 7,
            'away_score' => 3,
        ]);

        $this->get("/verseny/{$tournament->id}")
            ->assertOk()
            ->assertSee('Proba Kupa')
            ->assertSee('Alma FC')
            ->assertSee('Körte SC')
            ->assertSee('Tabella');
    }

    // ---------- segéd ----------

    protected function gameSetup(GameStatus $status): array
    {
        $tournament = Tournament::factory()->create(['status' => TournamentStatus::Active]);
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
}
