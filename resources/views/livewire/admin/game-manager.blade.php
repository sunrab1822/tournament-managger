<div wire:poll.5s class="space-y-6 p-4">
    <div>
        <a href="{{ route('admin.tournaments') }}" class="text-sm text-brand-600 hover:underline dark:text-brand-300" wire:navigate>← Versenyek</a>
        <h1 class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $tournament->name }} — Mérkőzések</h1>
    </div>

    @if(session('message'))
        <flux:callout variant="success">{{ session('message') }}</flux:callout>
    @endif
    @error('generate')
        <flux:callout variant="danger">{{ $message }}</flux:callout>
    @enderror
    @error('correction')
        <flux:callout variant="danger">{{ $message }}</flux:callout>
    @enderror
    @error('game')
        <flux:callout variant="danger">{{ $message }}</flux:callout>
    @enderror

    {{-- Műveletek --}}
    <div class="grid gap-4 md:grid-cols-2">
        {{-- Sorsolás-generálás --}}
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            @if($tournament->isKnockout())
                <h2 class="font-semibold text-zinc-900 dark:text-white">Versenyfa-sorsolás</h2>
                <p class="mt-1 text-sm text-zinc-500">
                    Egyenes kieséses ág: a győztes automatikusan továbbjut, a nem 2-hatvány létszámot bye-k egészítik ki.
                    @if($teams->count() < 2)
                        <strong class="text-brand-600">Legalább 2 csapat kell hozzá.</strong>
                    @endif
                </p>
                @if($hasStartedGames)
                    <p class="mt-2 text-sm text-brand-600">Már van megkezdett vagy befejezett mérkőzés — az újragenerálás nem lehetséges.</p>
                @else
                    <div class="mt-3">
                        <flux:button wire:click="generateSchedule" variant="primary" icon="arrow-path"
                                     :disabled="$teams->count() < 2"
                                     wire:confirm="{{ $rounds->isNotEmpty() ? 'A meglévő (még el nem indult) versenyfa törlődik. Folytatod?' : 'Legeneráljam a versenyfát?' }}">
                            Versenyfa generálása
                        </flux:button>
                    </div>
                @endif
            @else
                <h2 class="font-semibold text-zinc-900 dark:text-white">Körmérkőzés-sorsolás</h2>
                <p class="mt-1 text-sm text-zinc-500">
                    Automatikus sorsolás: minden csapat mindenkivel játszik.
                    @if($teams->count() < 2)
                        <strong class="text-brand-600">Legalább 2 csapat kell hozzá.</strong>
                    @endif
                </p>
                @if($hasStartedGames)
                    <p class="mt-2 text-sm text-brand-600">Már van megkezdett vagy befejezett mérkőzés — az újragenerálás nem lehetséges.</p>
                @else
                    <div class="mt-3 flex flex-wrap items-center gap-3">
                        <flux:checkbox wire:model="homeAndAway" label="Oda-visszavágó (mindenki párharcot kétszer játssza)" />
                        <flux:button wire:click="generateSchedule" variant="primary" icon="arrow-path"
                                     :disabled="$teams->count() < 2"
                                     wire:confirm="{{ $rounds->isNotEmpty() ? 'A meglévő (még el nem indult) sorsolás törlődik. Folytatod?' : 'Legeneráljam a körmérkőzés-sorsolást?' }}">
                            Sorsolás generálása
                        </flux:button>
                    </div>
                @endif
            @endif
        </div>

        {{-- Kézi meccs-felvétel --}}
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <h2 class="font-semibold text-zinc-900 dark:text-white">Kézi meccs-felvétel</h2>
            @if($showGameForm)
                <form wire:submit="createGame" class="mt-3 space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <flux:select wire:model="home_team_id" label="Hazai csapat">
                            <option value="">— válassz —</option>
                            @foreach($teams as $team)
                                <option value="{{ $team->id }}">{{ $team->name }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="away_team_id" label="Vendég csapat">
                            <option value="">— válassz —</option>
                            @foreach($teams as $team)
                                <option value="{{ $team->id }}">{{ $team->name }}</option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:input wire:model="round" label="Forduló (üresen hagyva a következő sorszám)" type="number" min="1" max="200" />
                    <div class="flex gap-2">
                        <flux:button type="submit" variant="primary" size="sm">Hozzáadás</flux:button>
                        <flux:button wire:click="$set('showGameForm', false)" variant="ghost" size="sm">Mégse</flux:button>
                    </div>
                </form>
            @else
                <p class="mt-1 text-sm text-zinc-500">Extra vagy pót-mérkőzés kézi rögzítése a sorsoláson kívül.</p>
                <flux:button wire:click="$set('showGameForm', true)" variant="filled" icon="plus" class="mt-3" :disabled="$teams->count() < 2">Meccs hozzáadása</flux:button>
            @endif
        </div>
    </div>

    {{-- Mérkőzéslista fordulónként --}}
    @forelse($rounds as $round => $games)
        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <div class="border-b border-zinc-100 bg-zinc-50 px-4 py-2 text-sm font-semibold text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">
                {{ $round }}. forduló
            </div>
            <div class="divide-y divide-zinc-100 dark:divide-zinc-700">
                @foreach($games as $game)
                    <div class="px-4 py-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-3">
                                {{-- Státusz --}}
                                @if($game->status === \App\Enums\GameStatus::Live)
                                    <flux:badge color="red">Élő</flux:badge>
                                @elseif($game->status === \App\Enums\GameStatus::Paused)
                                    <flux:badge color="amber">Szünet</flux:badge>
                                @elseif($game->status === \App\Enums\GameStatus::Finished)
                                    <flux:badge color="zinc">Vége</flux:badge>
                                @else
                                    <flux:badge color="blue">Várakozó</flux:badge>
                                @endif
                                <span class="font-medium text-zinc-900 dark:text-white">
                                    {{ $game->sideLabel('home') }} – {{ $game->sideLabel('away') }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                @if($game->status !== \App\Enums\GameStatus::Scheduled)
                                    <span class="font-bold tabular-nums text-zinc-900 dark:text-white">{{ $game->home_score }} : {{ $game->away_score }}</span>
                                @endif
                                @if(in_array($game->status, [\App\Enums\GameStatus::Live, \App\Enums\GameStatus::Paused]))
                                    <span class="text-sm text-red-600">
                                        <x-game-clock :seconds="$game->currentRemainingSeconds()" :running="$game->status === \App\Enums\GameStatus::Live" clock-id="gm-{{ $game->id }}" />
                                    </span>
                                @endif
                                @if($game->status === \App\Enums\GameStatus::Finished)
                                    <flux:button wire:click="startCorrection({{ $game->id }})" size="sm" variant="ghost" icon="pencil-square">Korrekció</flux:button>
                                @endif
                                @if($game->status === \App\Enums\GameStatus::Scheduled)
                                    <flux:button wire:click="deleteGame({{ $game->id }})" size="sm" variant="ghost" icon="trash" class="text-red-600"
                                                 wire:confirm="Törlöd ezt a mérkőzést?">Törlés</flux:button>
                                @endif
                            </div>
                        </div>

                        {{-- Korrekciós űrlap --}}
                        @if($correctingGameId === $game->id)
                            <form wire:submit="saveCorrection" class="mt-3 flex flex-wrap items-center gap-3 rounded-lg bg-brand-50 p-3 dark:bg-brand-900/20">
                                <span class="text-sm font-medium text-zinc-700 dark:text-zinc-300">Eredmény korrekció:</span>
                                <flux:input wire:model="correctHomeScore" type="number" min="0" max="999" class="w-20" />
                                <span class="text-zinc-500">:</span>
                                <flux:input wire:model="correctAwayScore" type="number" min="0" max="999" class="w-20" />
                                <flux:button type="submit" size="sm" variant="primary">Mentés</flux:button>
                                <flux:button wire:click="cancelCorrection" size="sm" variant="ghost">Mégse</flux:button>
                                <span class="text-xs text-zinc-400">A különbözet az eseménynaplóba kerül „korrekció" megjegyzéssel.</span>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center text-zinc-500 dark:border-zinc-600">
            Még nincs mérkőzés. Generálj sorsolást, vagy adj hozzá meccset kézzel!
        </div>
    @endforelse
</div>
