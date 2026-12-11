<?php

namespace App\Livewire\Viewer;

use App\Enums\GameStatus;
use App\Enums\TournamentStatus;
use App\Models\Game;
use App\Models\Tournament;
use App\Services\GameTimerService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.public')]
class TournamentList extends Component
{
    public function render(GameTimerService $timer)
    {
        $liveGames = Game::with(['homeTeam', 'awayTeam', 'tournament'])
            ->whereIn('status', [GameStatus::Live->value, GameStatus::Paused->value])
            ->orderBy('updated_at', 'desc')
            ->get();

        // Lejárt órák automatikus zárása a betöltéskor
        $timer->syncExpiryFor($liveGames);

        $tournaments = Tournament::withCount(['teams', 'games'])
            ->whereIn('status', [TournamentStatus::Active->value, TournamentStatus::Finished->value])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();

        return view('livewire.viewer.tournament-list', [
            'tournaments' => $tournaments,
            'liveGames' => $liveGames,
        ]);
    }
}
