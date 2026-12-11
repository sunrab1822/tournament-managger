<?php

namespace Tests\Feature;

use App\Enums\TournamentFormat;
use App\Livewire\Admin\GameManager;
use App\Livewire\Admin\TournamentManager;
use App\Models\Game;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KnockoutAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_knockout_tournament(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(TournamentManager::class)
            ->set('name', 'Teszt Kupa')
            ->set('format', 'knockout')
            ->set('durationMinutes', 10)
            ->call('createTournament')
            ->assertHasNoErrors();

        $tournament = Tournament::where('name', 'Teszt Kupa')->first();
        $this->assertNotNull($tournament);
        $this->assertSame(TournamentFormat::Knockout, $tournament->format);
    }

    public function test_admin_can_generate_bracket_from_game_manager(): void
    {
        $admin = User::factory()->admin()->create();
        $tournament = Tournament::factory()->create(['format' => TournamentFormat::Knockout]);
        Team::factory()->count(4)->create(['tournament_id' => $tournament->id]);

        Livewire::actingAs($admin)
            ->test(GameManager::class, ['tournament' => $tournament])
            ->call('generateSchedule')
            ->assertHasNoErrors();

        $this->assertSame(3, Game::where('tournament_id', $tournament->id)->count());
    }

    public function test_game_manager_shows_waiting_label_for_empty_slots(): void
    {
        $admin = User::factory()->admin()->create();
        $tournament = Tournament::factory()->create(['format' => TournamentFormat::Knockout]);
        Team::factory()->count(4)->create(['tournament_id' => $tournament->id]);
        (new \App\Services\BracketGenerator)->generate($tournament);

        Livewire::actingAs($admin)
            ->test(GameManager::class, ['tournament' => $tournament])
            ->assertSee('továbbjutó');
    }

    public function test_referee_sees_waiting_message_on_teamless_game_control(): void
    {
        $referee = User::factory()->create();
        $tournament = Tournament::factory()->create(['format' => TournamentFormat::Knockout]);
        Team::factory()->count(4)->create(['tournament_id' => $tournament->id]);
        (new \App\Services\BracketGenerator)->generate($tournament);

        $final = Game::where('tournament_id', $tournament->id)->whereNull('next_game_id')->first();

        Livewire::actingAs($referee)
            ->test(\App\Livewire\Referee\GameControl::class, ['game' => $final])
            ->assertSee('Várakozás a továbbjutókra');
    }
}
