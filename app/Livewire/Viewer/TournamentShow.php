<?php

namespace App\Livewire\Viewer;

use App\Enums\GameStatus;
use App\Models\Tournament;
use App\Services\BracketLayoutBuilder;
use App\Services\StandingsCalculator;
use App\Services\TournamentGraphBuilder;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.public')]
class TournamentShow extends Component
{
    public Tournament $tournament;

    public function mount(Tournament $tournament): void
    {
        $this->tournament = $tournament;
    }

    public function render(StandingsCalculator $standings, TournamentGraphBuilder $graphBuilder, BracketLayoutBuilder $bracketBuilder)
    {
        $games = $this->tournament->games()
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('round')
            ->orderBy('id')
            ->get();

        $grouped = $games->groupBy('round')->sortKeys();

        return view('livewire.viewer.tournament-show', [
            'standings' => $standings->calculate($this->tournament),
            'rounds' => $grouped,
            'liveGames' => $games->whereIn('status', [GameStatus::Live, GameStatus::Paused]),
            'graph' => $graphBuilder->build($this->tournament),
            'bracket' => $this->tournament->isKnockout() ? $bracketBuilder->build($this->tournament) : null,
        ]);
    }
}
