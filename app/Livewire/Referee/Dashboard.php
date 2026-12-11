<?php

namespace App\Livewire\Referee;

use App\Enums\GameStatus;
use App\Enums\TournamentStatus;
use App\Models\Game;
use App\Services\GameTimerService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Dashboard extends Component
{
    public function render(GameTimerService $timer)
    {
        $games = Game::with(['homeTeam', 'awayTeam', 'tournament'])
            ->whereHas('tournament', fn ($q) => $q->where('status', '!=', TournamentStatus::Draft->value))
            ->orderByRaw("CASE status
                WHEN 'live' THEN 0
                WHEN 'paused' THEN 1
                WHEN 'scheduled' THEN 2
                ELSE 3 END")
            ->orderBy('round')
            ->orderBy('id')
            ->get();

        $timer->syncExpiryFor($games->where('status', GameStatus::Live));

        return view('livewire.referee.dashboard', [
            'liveGames' => $games->whereIn('status', [GameStatus::Live, GameStatus::Paused]),
            'scheduledGames' => $games->where('status', GameStatus::Scheduled),
            'finishedGames' => $games->where('status', GameStatus::Finished)->sortByDesc('finished_at')->take(15),
        ]);
    }
}
