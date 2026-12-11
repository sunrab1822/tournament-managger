<?php

namespace App\Livewire\Referee;

use App\Enums\GameStatus;
use App\Models\Game;
use App\Models\MatchEvent;
use App\Models\Team;
use App\Services\GameTimerService;
use App\Services\ScoringService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GameControl extends Component
{
    public Game $game;

    /** Meccsidő percben — csak várakozó meccsnél állítható */
    public int $durationMinutes = 10;

    public function mount(Game $game): void
    {
        $this->game = $game;
        $this->durationMinutes = (int) round($game->duration_seconds / 60);
    }

    // ---------- Óravezetés ----------

    public function startTimer(GameTimerService $timer): void
    {
        $timer->start($this->game->refresh());
    }

    public function pauseTimer(GameTimerService $timer): void
    {
        $timer->pause($this->game->refresh());
    }

    public function finishGame(GameTimerService $timer): void
    {
        try {
            $timer->finish($this->game->refresh());
            session()->flash('message', 'A mérkőzés lezárva.');
        } catch (ValidationException $e) {
            $this->addError('scoring', collect($e->errors())->flatten()->first());
        }
    }

    public function updateDuration(GameTimerService $timer): void
    {
        $this->validate([
            'durationMinutes' => 'required|integer|min:1|max:600',
        ], [
            'durationMinutes.required' => 'Add meg a meccsidőt.',
            'durationMinutes.integer' => 'Egész számot adj meg.',
            'durationMinutes.min' => 'Legalább 1 perc.',
            'durationMinutes.max' => 'Legfeljebb 600 perc.',
        ]);

        $timer->setDuration($this->game->refresh(), $this->durationMinutes * 60);
    }

    /** Gyorsválasztó meccsidő-gombok (5/10/15/20 perc) */
    public function setDurationPreset(GameTimerService $timer, int $minutes): void
    {
        $this->durationMinutes = $minutes;
        $this->updateDuration($timer);
    }

    // ---------- Pontozás ----------

    public function addPoints(ScoringService $scoring, string $side, int $points): void
    {
        $team = $this->teamForSide($side);

        try {
            $scoring->addPoints($this->game->refresh(), $team, $points, auth()->user());
        } catch (ValidationException $e) {
            $this->addError('scoring', collect($e->errors())->flatten()->first());
        }
    }

    public function undoEvent(ScoringService $scoring, int $eventId): void
    {
        $event = MatchEvent::where('match_id', $this->game->id)->findOrFail($eventId);

        try {
            $scoring->undoEvent($event);
        } catch (ValidationException $e) {
            $this->addError('scoring', collect($e->errors())->flatten()->first());
        }
    }

    protected function teamForSide(string $side): Team
    {
        return $side === 'home' ? $this->game->homeTeam : $this->game->awayTeam;
    }

    // ---------- Render ----------

    public function render(GameTimerService $timer)
    {
        $this->game->refresh();
        $this->game->load(['homeTeam', 'awayTeam', 'tournament']);
        $timer->syncExpiry($this->game);

        $events = $this->game->events()
            ->with(['team', 'user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return view('livewire.referee.game-control', [
            'game' => $this->game,
            'events' => $events,
        ]);
    }
}
