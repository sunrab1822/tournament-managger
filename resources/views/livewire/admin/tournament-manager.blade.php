<div class="space-y-6 p-4">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">Versenysorozatok</h1>
            <p class="mt-1 text-sm text-zinc-500">Körmérkőzéses versenyek kezelése egyéni pontbeállításokkal.</p>
        </div>
        @unless($showForm)
            <flux:button wire:click="$set('showForm', true)" variant="primary" icon="plus">Új verseny</flux:button>
        @endunless
    </div>

    @if(session('message'))
        <flux:callout variant="success">{{ session('message') }}</flux:callout>
    @endif

    {{-- Űrlap --}}
    @if($showForm)
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <h2 class="mb-4 font-semibold text-zinc-900 dark:text-white">{{ $editingId ? 'Verseny szerkesztése' : 'Új verseny létrehozása' }}</h2>
            <form wire:submit="{{ $editingId ? 'updateTournament' : 'createTournament' }}" class="space-y-4">
                <div class="grid gap-4 md:grid-cols-2">
                    <flux:input wire:model="name" label="Verseny neve" placeholder="pl. Tavaszi Kupa 2026" required />
                    <flux:select wire:model="status" label="Állapot">
                        <option value="draft">Tervezett (még nem nyilvános)</option>
                        <option value="active">Aktív (nyilvános)</option>
                        <option value="finished">Befejezett</option>
                    </flux:select>
                </div>
                @if($editingId)
                    <flux:input label="Formátum" value="{{ $format === 'knockout' ? 'Egyenes kiesés (versenyfa)' : 'Körmérkőzés' }}" disabled />
                    <p class="-mt-2 text-xs text-zinc-500">A formátum létrehozás után nem módosítható.</p>
                @else
                    <flux:select wire:model="format" label="Formátum">
                        <option value="round_robin">Körmérkőzés — mindenki mindenkivel, tabellával</option>
                        <option value="knockout">Egyenes kiesés — versenyfa, a győztes jut tovább</option>
                    </flux:select>
                @endif
                <div class="grid gap-4 {{ $format === 'round_robin' ? 'md:grid-cols-4' : 'md:grid-cols-1' }}">
                    @if($format === 'round_robin')
                        <flux:input wire:model="win_points" label="Győzelem pontja" type="number" min="0" max="100" required />
                        <flux:input wire:model="draw_points" label="Döntetlen pontja" type="number" min="0" max="100" required />
                        <flux:input wire:model="loss_points" label="Vereség pontja" type="number" min="0" max="100" required />
                    @endif
                    <flux:input wire:model="durationMinutes" label="Meccsidő (perc)" type="number" min="1" max="600" required />
                </div>
                @if($format === 'knockout')
                    <p class="-mt-2 text-xs text-zinc-500">Kieséses versenyen nincs pontozásos tabella — a győztes jut tovább, döntetlen nem lehet.</p>
                @endif
                <div class="flex gap-2">
                    <flux:button type="submit" variant="primary">{{ $editingId ? 'Mentés' : 'Létrehozás' }}</flux:button>
                    <flux:button wire:click="cancel" variant="ghost">Mégse</flux:button>
                </div>
            </form>
        </div>
    @endif

    {{-- Lista --}}
    <div class="grid gap-4">
        @forelse($tournaments as $tournament)
            <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ $tournament->name }}</h3>
                            @if($tournament->status === \App\Enums\TournamentStatus::Active)
                                <flux:badge color="green">Aktív</flux:badge>
                            @elseif($tournament->status === \App\Enums\TournamentStatus::Finished)
                                <flux:badge color="zinc">Befejezett</flux:badge>
                            @else
                                <flux:badge color="blue">Tervezett</flux:badge>
                            @endif
                            <flux:badge color="{{ $tournament->isKnockout() ? 'amber' : 'sky' }}">{{ $tournament->format->label() }}</flux:badge>
                        </div>
                        <div class="mt-1 text-sm text-zinc-500">
                            {{ $tournament->teams_count }} csapat · {{ $tournament->games_count }} mérkőzés ·
                            @if($tournament->isKnockout())
                                kieséses ·
                            @else
                                GY:{{ $tournament->win_points }} D:{{ $tournament->draw_points }} V:{{ $tournament->loss_points }} ·
                            @endif
                            {{ intdiv($tournament->match_duration_seconds, 60) }} perc/meccs
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <flux:button href="{{ route('admin.teams', $tournament) }}" size="sm" variant="filled" icon="user-group" wire:navigate>Csapatok</flux:button>
                        <flux:button href="{{ route('admin.games', $tournament) }}" size="sm" variant="filled" icon="clipboard-document-list" wire:navigate>Mérkőzések</flux:button>
                        <flux:button href="{{ route('tournament.display', $tournament) }}" target="_blank" size="sm" variant="ghost" icon="tv">Kivetítő</flux:button>
                        <flux:button wire:click="editTournament({{ $tournament->id }})" size="sm" variant="ghost" icon="pencil">Szerkesztés</flux:button>
                        <flux:button wire:click="deleteTournament({{ $tournament->id }})" size="sm" variant="ghost" icon="trash" class="text-red-600"
                                     wire:confirm="Biztosan törlöd a versenyt az összes csapatával és mérkőzésével együtt?">Törlés</flux:button>
                    </div>
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center text-zinc-500 dark:border-zinc-600">
                Még nincs verseny. Hozz létre egyet a fenti gombbal!
            </div>
        @endforelse
    </div>
</div>
