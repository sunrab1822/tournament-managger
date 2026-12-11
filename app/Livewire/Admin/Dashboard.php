<?php

namespace App\Livewire\Admin;

use App\Enums\GameStatus;
use App\Enums\TournamentStatus;
use App\Models\Game;
use App\Models\Tournament;
use App\Models\User;
use App\Services\GameTimerService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Dashboard extends Component
{
    public function render(GameTimerService $timer)
    {
        $liveGames = Game::with(['homeTeam', 'awayTeam', 'tournament'])
            ->whereIn('status', [GameStatus::Live->value, GameStatus::Paused->value])
            ->get();

        $timer->syncExpiryFor($liveGames);

        return view('livewire.admin.dashboard', [
            'tournamentCount' => Tournament::count(),
            'activeTournaments' => Tournament::where('status', TournamentStatus::Active->value)->count(),
            'refereeCount' => User::where('role', 'referee')->count(),
            'liveGames' => $liveGames,
            'recentTournaments' => Tournament::withCount(['teams', 'games'])->latest()->take(5)->get(),
        ]);
    }
}
