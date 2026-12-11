<?php

namespace App\Livewire\Admin;

use App\Enums\TournamentStatus;
use App\Models\Tournament;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class TournamentManager extends Component
{
    public string $name = '';

    public string $status = 'draft';

    public string $format = 'round_robin';

    public int $win_points = 3;

    public int $draw_points = 1;

    public int $loss_points = 0;

    public int $durationMinutes = 10;

    public ?int $editingId = null;

    public bool $showForm = false;

    public function createTournament(): void
    {
        $validated = $this->validate($this->rules(), [], $this->attributeNames());

        Tournament::create([
            'name' => $validated['name'],
            'status' => $validated['status'],
            'format' => $validated['format'] ?? 'round_robin',
            'win_points' => $validated['win_points'],
            'draw_points' => $validated['draw_points'],
            'loss_points' => $validated['loss_points'],
            'match_duration_seconds' => $validated['durationMinutes'] * 60,
        ]);

        $this->resetForm();
        session()->flash('message', 'Verseny létrehozva. Most add hozzá a csapatokat!');
    }

    public function editTournament(int $id): void
    {
        $tournament = Tournament::findOrFail($id);
        $this->editingId = $tournament->id;
        $this->name = $tournament->name;
        $this->status = $tournament->status->value;
        $this->format = $tournament->format->value;
        $this->win_points = $tournament->win_points;
        $this->draw_points = $tournament->draw_points;
        $this->loss_points = $tournament->loss_points;
        $this->durationMinutes = (int) round($tournament->match_duration_seconds / 60);
        $this->showForm = true;
    }

    public function updateTournament(): void
    {
        $validated = $this->validate($this->rules(), [], $this->attributeNames());

        $tournament = Tournament::findOrFail($this->editingId);
        $tournament->update([
            'name' => $validated['name'],
            'status' => $validated['status'],
            'win_points' => $validated['win_points'],
            'draw_points' => $validated['draw_points'],
            'loss_points' => $validated['loss_points'],
            'match_duration_seconds' => $validated['durationMinutes'] * 60,
        ]);

        $this->resetForm();
        session()->flash('message', 'Verseny frissítve.');
    }

    public function deleteTournament(int $id): void
    {
        Tournament::findOrFail($id)->delete();
        session()->flash('message', 'Verseny törölve a mérkőzéseivel együtt.');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(['name', 'status', 'format', 'win_points', 'draw_points', 'loss_points', 'durationMinutes', 'editingId', 'showForm']);
        $this->status = 'draft';
        $this->win_points = 3;
        $this->draw_points = 1;
        $this->loss_points = 0;
        $this->durationMinutes = 10;
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'status' => 'required|in:draft,active,finished',
            'format' => 'required|in:round_robin,knockout',
            'win_points' => 'required|integer|min:0|max:100',
            'draw_points' => 'required|integer|min:0|max:100',
            'loss_points' => 'required|integer|min:0|max:100',
            'durationMinutes' => 'required|integer|min:1|max:600',
        ];
    }

    protected function attributeNames(): array
    {
        return [
            'name' => 'verseny neve',
            'win_points' => 'győzelem pontja',
            'draw_points' => 'döntetlen pontja',
            'loss_points' => 'vereség pontja',
            'durationMinutes' => 'meccsidő',
        ];
    }

    public function render()
    {
        return view('livewire.admin.tournament-manager', [
            'tournaments' => Tournament::withCount(['teams', 'games'])->orderByDesc('created_at')->get(),
        ]);
    }
}
