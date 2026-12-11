<?php

namespace App\Livewire\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class RefereeManager extends Component
{
    // Űrlap mezők
    public string $name = '';

    public string $email = '';

    public string $password = '';

    // Állapot
    public ?int $editingId = null;

    public bool $showForm = false;

    public function createUser(): void
    {
        $validated = $this->validate($this->rules(), [], $this->attributeNames());

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => UserRole::Referee,
            'email_verified_at' => now(),
        ]);

        $this->resetForm();
        session()->flash('message', 'Bíró létrehozva.');
    }

    public function editUser(int $id): void
    {
        $user = User::where('role', UserRole::Referee->value)->findOrFail($id);
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->password = '';
        $this->showForm = true;
    }

    public function updateUser(): void
    {
        $validated = $this->validate($this->rules(true), [], $this->attributeNames());

        $user = User::findOrFail($this->editingId);
        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        $this->resetForm();
        session()->flash('message', 'Bíró adatai frissítve.');
    }

    public function deleteUser(int $id): void
    {
        $user = User::where('role', UserRole::Referee->value)->findOrFail($id);
        $user->delete();
        session()->flash('message', 'Bíró törölve.');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    protected function resetForm(): void
    {
        $this->reset(['name', 'email', 'password', 'editingId', 'showForm']);
    }

    protected function rules(bool $editing = false): array
    {
        $emailRule = 'required|string|lowercase|email|max:255|unique:users,email';

        if ($editing && $this->editingId) {
            $emailRule .= ','.$this->editingId;
        }

        return [
            'name' => 'required|string|max:255',
            'email' => $emailRule,
            'password' => $editing
                ? ['nullable', 'string', Password::min(8)]
                : ['required', 'string', Password::min(8)],
        ];
    }

    protected function attributeNames(): array
    {
        return [
            'name' => 'név',
            'email' => 'e-mail cím',
            'password' => 'jelszó',
        ];
    }

    public function render()
    {
        return view('livewire.admin.referee-manager', [
            'referees' => User::where('role', UserRole::Referee->value)->orderBy('name')->get(),
        ]);
    }
}
