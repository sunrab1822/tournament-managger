<?php

namespace App\Livewire\Viewer;

use App\Models\Game;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.public')]
class LiveScoreboard extends Component
{
    public Game $game;

    public function mount(Game $game): void
    {
        $this->game = $game;
    }

    public function render()
    {
        $this->game->refresh();
        $this->game->load(['homeTeam', 'awayTeam', 'tournament']);

        return view('livewire.viewer.live-scoreboard', [
            'game' => $this->game,
        ]);
    }
}
