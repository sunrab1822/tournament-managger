<?php

namespace App\Livewire\Admin;

use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class TeamManager extends Component
{
    public Tournament $tournament;

    public string $name = '';

    public string $short_name = '';

    public string $color = '';

    public ?int $editingId = null;

    public bool $showForm = false;

    public function mount(Tournament $tournament): void
    {
        $this->tournament = $tournament;
    }

    public function createTeam(): void
    {
        $validated = $this->validate($this->rules(), [], $this->attributeNames());

        Team::create([
            'tournament_id' => $this->tournament->id,
            'name' => $validated['name'],
            'short_name' => $validated['short_name'] ?: null,
            'color' => $validated['color'] ?: null,
        ]);

        $this->resetForm();
        session()->flash('message', 'Csapat hozzáadva.');
    }

    public function editTeam(int $id): void
    {
        $team = Team::where('tournament_id', $this->tournament->id)->findOrFail($id);
        $this->editingId = $team->id;
        $this->name = $team->name;
        $this->short_name = $team->short_name ?? '';
        $this->color = $team->color ?? '';
        $this->showForm = true;
    }

    public function updateTeam(): void
    {
        $validated = $this->validate($this->rules(true), [], $this->attributeNames());

        Team::findOrFail($this->editingId)->update([
            'name' => $validated['name'],
            'short_name' => $validated['short_name'] ?: null,
            'color' => $validated['color'] ?: null,
        ]);

        $this->resetForm();
        session()->flash('message', 'Csapat frissítve.');
    }

    public function deleteTeam(int $id): void
    {
        $team = Team::where('tournament_id', $this->tournament->id)->findOrFail($id);

        if ($team->homeGames()->exists() || $team->awayGames()->exists()) {
            $this->addError('team', 'A csapat nem törölhető, mert már szerepel mérkőzésen. Töröld előbb a mérkőzéseit.');

            return;
        }

        $team->delete();
        session()->flash('message', 'Csapat törölve.');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(['name', 'short_name', 'color', 'editingId', 'showForm']);
    }

    protected function rules(bool $editing = false): array
    {
        $unique = Rule::unique('teams', 'name')->where('tournament_id', $this->tournament->id);

        if ($editing && $this->editingId) {
            $unique = $unique->ignore($this->editingId);
        }

        return [
            'name' => ['required', 'string', 'max:255', $unique],
            'short_name' => 'nullable|string|max:10',
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    protected function attributeNames(): array
    {
        return [
            'name' => 'csapat neve',
            'short_name' => 'rövid név',
            'color' => 'szín',
        ];
    }

    public function render()
    {
        return view('livewire.admin.team-manager', [
            'teams' => $this->tournament->teams()->orderBy('name')->get(),
        ]);
    }
}
