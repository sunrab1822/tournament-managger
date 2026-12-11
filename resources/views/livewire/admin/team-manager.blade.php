<div class="space-y-6 p-4">
    <div class="flex items-center justify-between">
        <div>
            <a href="{{ route('admin.tournaments') }}" class="text-sm text-brand-600 hover:underline dark:text-brand-300" wire:navigate>← Versenyek</a>
            <h1 class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $tournament->name }} — Csapatok</h1>
        </div>
        @unless($showForm)
            <flux:button wire:click="$set('showForm', true)" variant="primary" icon="plus">Új csapat</flux:button>
        @endunless
    </div>

    @if(session('message'))
        <flux:callout variant="success">{{ session('message') }}</flux:callout>
    @endif
    @error('team')
        <flux:callout variant="danger">{{ $message }}</flux:callout>
    @enderror

    {{-- Űrlap --}}
    @if($showForm)
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <h2 class="mb-4 font-semibold text-zinc-900 dark:text-white">{{ $editingId ? 'Csapat szerkesztése' : 'Új csapat' }}</h2>
            <form wire:submit="{{ $editingId ? 'updateTeam' : 'createTeam' }}" class="grid gap-4 md:grid-cols-3">
                <flux:input wire:model="name" label="Csapat neve" placeholder="pl. Vértes AC" required />
                <flux:input wire:model="short_name" label="Rövid név (kijelzőhöz, max 10 karakter)" placeholder="pl. VAC" maxlength="10" />
                <div>
                    <label class="mb-1 block text-sm font-medium text-zinc-700 dark:text-zinc-300">Szín (kijelzőhöz)</label>
                    <div class="flex items-center gap-2">
                        <input type="color" wire:model="color" class="h-10 w-14 cursor-pointer rounded border border-zinc-300 dark:border-zinc-600" />
                        <flux:button wire:click="$set('color', '')" size="sm" variant="ghost" type="button">Törlés</flux:button>
                    </div>
                </div>
                <div class="flex gap-2 md:col-span-3">
                    <flux:button type="submit" variant="primary">{{ $editingId ? 'Mentés' : 'Hozzáadás' }}</flux:button>
                    <flux:button wire:click="cancel" variant="ghost">Mégse</flux:button>
                </div>
            </form>
        </div>
    @endif

    {{-- Lista --}}
    <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
        <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
            <thead class="bg-zinc-50 dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-zinc-500">Csapat</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase text-zinc-500">Rövid név</th>
                    <th class="px-4 py-2 text-right text-xs font-medium uppercase text-zinc-500">Műveletek</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700">
                @forelse($teams as $team)
                    <tr>
                        <td class="px-4 py-2.5">
                            <div class="flex items-center gap-2">
                                @if($team->color)
                                    <span class="inline-block h-4 w-4 rounded-full" style="background-color: {{ $team->color }}"></span>
                                @endif
                                <span class="text-sm font-medium text-zinc-900 dark:text-white">{{ $team->name }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-2.5 text-sm text-zinc-600 dark:text-zinc-400">{{ $team->short_name ?? '—' }}</td>
                        <td class="px-4 py-2.5 text-right">
                            <flux:button wire:click="editTeam({{ $team->id }})" size="sm" variant="ghost" icon="pencil">Szerkesztés</flux:button>
                            <flux:button wire:click="deleteTeam({{ $team->id }})" size="sm" variant="ghost" icon="trash" class="text-red-600"
                                         wire:confirm="Biztosan törlöd a csapatot?">Törlés</flux:button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-4 py-8 text-center text-sm text-zinc-500">
                            Még nincs csapat. Adj hozzá legalább 2-t, aztán a <a href="{{ route('admin.games', $tournament) }}" class="text-brand-600 hover:underline" wire:navigate>mérkőzések oldalon</a> generálhatsz sorsolást!
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="text-sm text-zinc-500">
        Jelenleg {{ $teams->count() }} csapat van a versenyben.
        @if($teams->count() >= 2)
            <a href="{{ route('admin.games', $tournament) }}" class="text-brand-600 hover:underline" wire:navigate>Tovább a mérkőzésekhez →</a>
        @endif
    </div>
</div>
