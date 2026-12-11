<div wire:poll.5s class="space-y-8">
    <div>
        <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">Versenyek</h1>
        <p class="mt-1 text-sm text-zinc-500">Élő eredmények és versenyállások — az oldal automatikusan frissül.</p>
    </div>

    @if($liveGames->isNotEmpty())
        <section>
            <h2 class="mb-3 flex items-center gap-2 text-lg font-semibold text-zinc-900 dark:text-white">
                <span class="relative flex h-3 w-3">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span>
                    <span class="relative inline-flex h-3 w-3 rounded-full bg-red-500"></span>
                </span>
                Élő mérkőzések
            </h2>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach($liveGames as $game)
                    <a href="{{ route('game.show', $game) }}" wire:navigate
                       class="block rounded-xl border border-zinc-200 bg-white p-4 shadow-sm transition hover:border-brand-400 dark:border-zinc-700 dark:bg-zinc-800">
                        <div class="text-xs text-zinc-500">{{ $game->tournament->name }} · {{ $game->round }}. forduló</div>
                        <div class="mt-2 flex items-center justify-between text-lg font-semibold text-zinc-900 dark:text-white">
                            <span>{{ $game->sideLabel('home') }}</span>
                            <span class="tabular-nums text-2xl">{{ $game->home_score }} : {{ $game->away_score }}</span>
                            <span class="text-right">{{ $game->sideLabel('away') }}</span>
                        </div>
                        <div class="mt-1 text-center text-sm">
                            @if($game->status === \App\Enums\GameStatus::Live)
                                <span class="font-medium text-red-600">Élő · <x-game-clock :seconds="$game->currentRemainingSeconds()" :running="true" clock-id="list-{{ $game->id }}" /></span>
                            @else
                                <span class="font-medium text-brand-600">Szünetel · <x-game-clock :seconds="$game->currentRemainingSeconds()" :running="false" clock-id="list-{{ $game->id }}" /></span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section>
        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @forelse($tournaments as $tournament)
                <a href="{{ route('tournament.show', $tournament) }}" wire:navigate
                   class="block rounded-xl border border-zinc-200 bg-white p-5 shadow-sm transition hover:border-brand-400 dark:border-zinc-700 dark:bg-zinc-800">
                    <div class="flex items-start justify-between">
                        <h3 class="text-lg font-semibold text-zinc-900 dark:text-white">{{ $tournament->name }}</h3>
                        @if($tournament->status === \App\Enums\TournamentStatus::Active)
                            <flux:badge color="green">Aktív</flux:badge>
                        @else
                            <flux:badge color="zinc">Befejezett</flux:badge>
                        @endif
                    </div>
                    <div class="mt-3 space-y-1 text-sm text-zinc-500">
                        <div>{{ $tournament->teams_count }} csapat · {{ $tournament->games_count }} mérkőzés</div>
                        <div>{{ $tournament->isKnockout() ? 'Egyenes kiesés' : 'Körmérkőzés' }}</div>
                    </div>
                </a>
            @empty
                <div class="col-span-full rounded-xl border border-dashed border-zinc-300 p-10 text-center text-zinc-500 dark:border-zinc-600">
                    Még nincs nyilvános verseny. Gyere vissza később!
                </div>
            @endforelse
        </div>
    </section>
</div>
