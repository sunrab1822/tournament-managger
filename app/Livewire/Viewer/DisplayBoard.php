<?php

namespace App\Livewire\Viewer;

use App\Enums\GameStatus;
use App\Models\Tournament;
use App\Services\BracketLayoutBuilder;
use App\Services\GameTimerService;
use App\Services\StandingsCalculator;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.display')]
class DisplayBoard extends Component
{
    public Tournament $tournament;

    public function mount(Tournament $tournament): void
    {
        $this->tournament = $tournament;
    }

    public function render(StandingsCalculator $standings, GameTimerService $timer, BracketLayoutBuilder $bracketBuilder)
    {
        $games = $this->tournament->games()
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('round')
            ->orderBy('id')
            ->get();

        $timer->syncExpiryFor($games->where('status', GameStatus::Live));

        return view('livewire.viewer.display-board', [
            'standings' => $standings->calculate($this->tournament),
            'liveGames' => $games->whereIn('status', [GameStatus::Live, GameStatus::Paused]),
            'recentFinished' => $games->where('status', GameStatus::Finished)->sortByDesc('finished_at')->take(4),
            'upcoming' => $games->where('status', GameStatus::Scheduled)->whereNotNull('home_team_id')->whereNotNull('away_team_id')->take(4),
            'bracket' => $this->tournament->isKnockout() ? $bracketBuilder->build($this->tournament) : null,
        ]);
    }
}
