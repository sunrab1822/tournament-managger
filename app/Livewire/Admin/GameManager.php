<?php

namespace App\Livewire\Admin;

use App\Enums\GameStatus;
use App\Models\Game;
use App\Models\Team;
use App\Models\Tournament;
use App\Services\BracketGenerator;
use App\Services\BracketService;
use App\Services\GameTimerService;
use App\Services\RoundRobinGenerator;
use App\Services\ScoringService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class GameManager extends Component
{
    public Tournament $tournament;

    // Kézi meccs-felvétel mezők
    public ?int $home_team_id = null;

    public ?int $away_team_id = null;

    public ?int $round = null;

    public bool $showGameForm = false;

    // Sorsolás
    public bool $homeAndAway = false;

    // Eredmény-korrekció
    public ?int $correctingGameId = null;

    public int $correctHomeScore = 0;

    public int $correctAwayScore = 0;

    public function mount(Tournament $tournament): void
    {
        $this->tournament = $tournament;
    }

    // ---------- Sorsolás ----------

    public function generateSchedule(RoundRobinGenerator $generator, BracketGenerator $bracketGenerator): void
    {
        try {
            if ($this->tournament->isKnockout()) {
                $count = $bracketGenerator->generate($this->tournament);
                session()->flash('message', "Versenyfa elkészült: {$count} mérkőzés generálva.");

                return;
            }

            $count = $generator->generate($this->tournament, $this->homeAndAway);
            session()->flash('message', "Sorsolás elkészült: {$count} mérkőzés generálva.");
        } catch (ValidationException $e) {
            $this->addError('generate', collect($e->errors())->flatten()->first());
        }
    }

    // ---------- Kézi meccs-felvétel ----------

    public function createGame(): void
    {
        $validated = $this->validate([
            'home_team_id' => 'required|exists:teams,id|different:away_team_id',
            'away_team_id' => 'required|exists:teams,id|different:home_team_id',
            'round' => 'nullable|integer|min:1|max:200',
        ], [], [
            'home_team_id' => 'hazai csapat',
            'away_team_id' => 'vendég csapat',
            'round' => 'forduló',
        ]);

        // Mindkét csapatnak ehhez a versenyhez kell tartoznia
        foreach ([$validated['home_team_id'], $validated['away_team_id']] as $teamId) {
            if (! Team::where('id', $teamId)->where('tournament_id', $this->tournament->id)->exists()) {
                $this->addError('game', 'A csapatoknak ehhez a versenyhez kell tartozniuk.');

                return;
            }
        }

        $maxRound = $this->tournament->games()->max('round') ?? 0;

        Game::create([
            'tournament_id' => $this->tournament->id,
            'home_team_id' => $validated['home_team_id'],
            'away_team_id' => $validated['away_team_id'],
            'round' => $validated['round'] ?? ($maxRound + 1),
            'status' => GameStatus::Scheduled,
            'duration_seconds' => $this->tournament->match_duration_seconds,
            'remaining_seconds' => $this->tournament->match_duration_seconds,
        ]);

        $this->reset(['home_team_id', 'away_team_id', 'round', 'showGameForm']);
        session()->flash('message', 'Mérkőzés létrehozva.');
    }

    public function deleteGame(int $id): void
    {
        $game = Game::where('tournament_id', $this->tournament->id)->findOrFail($id);
        $game->delete();
        session()->flash('message', 'Mérkőzés törölve.');
    }

    // ---------- Eredmény-korrekció ----------

    public function startCorrection(int $gameId): void
    {
        $game = Game::where('tournament_id', $this->tournament->id)->findOrFail($gameId);
        $this->correctingGameId = $game->id;
        $this->correctHomeScore = $game->home_score;
        $this->correctAwayScore = $game->away_score;
    }

    public function saveCorrection(ScoringService $scoring): void
    {
        $this->validate([
            'correctHomeScore' => 'required|integer|min:0|max:999',
            'correctAwayScore' => 'required|integer|min:0|max:999',
        ], [], [
            'correctHomeScore' => 'hazai pontszám',
            'correctAwayScore' => 'vendég pontszám',
        ]);

        $game = Game::where('tournament_id', $this->tournament->id)->findOrFail($this->correctingGameId);

        try {
            $scoring->correctScore($game, $game->homeTeam, $this->correctHomeScore, auth()->user());
            $scoring->correctScore($game->refresh(), $game->awayTeam, $this->correctAwayScore, auth()->user());

            $warning = (new BracketService)->resyncAfterCorrection($game->refresh());
            session()->flash('message', 'Eredmény korrigálva.' . ($warning ? " {$warning}" : ''));
        } catch (ValidationException $e) {
            $this->addError('correction', collect($e->errors())->flatten()->first());
        }

        $this->reset(['correctingGameId', 'correctHomeScore', 'correctAwayScore']);
    }

    public function cancelCorrection(): void
    {
        $this->reset(['correctingGameId', 'correctHomeScore', 'correctAwayScore']);
    }

    // ---------- Render ----------

    public function render(GameTimerService $timer)
    {
        $games = $this->tournament->games()
            ->with(['homeTeam', 'awayTeam'])
            ->orderBy('round')
            ->orderBy('id')
            ->get();

        $timer->syncExpiryFor($games->where('status', GameStatus::Live));

        return view('livewire.admin.game-manager', [
            'rounds' => $games->groupBy('round')->sortKeys(),
            'teams' => $this->tournament->teams()->orderBy('name')->get(),
            'hasStartedGames' => $games->whereIn('status', [GameStatus::Live, GameStatus::Paused, GameStatus::Finished])->isNotEmpty(),
        ]);
    }
}
