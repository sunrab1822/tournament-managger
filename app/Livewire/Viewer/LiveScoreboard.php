<?php

namespace App\Livewire\Viewer;

use App\Models\Game;
use App\Services\GameTimerService;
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

    public function render(GameTimerService $timer)
    {
        $this->game->refresh();
        $this->game->load(['homeTeam', 'awayTeam', 'tournament']);
        $timer->syncExpiry($this->game);

        return view('livewire.viewer.live-scoreboard', [
            'game' => $this->game,
        ]);
    }
}
