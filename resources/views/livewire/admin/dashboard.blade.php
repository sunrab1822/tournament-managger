<div wire:poll.5s class="space-y-6 p-4">
    <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">Adminisztrációs áttekintés</h1>

    {{-- Statisztika kártyák --}}
    <div class="grid gap-4 md:grid-cols-3">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <div class="text-sm text-zinc-500">Versenyek</div>
            <div class="mt-1 text-3xl font-bold text-zinc-900 dark:text-white">{{ $tournamentCount }}</div>
            <div class="text-xs text-zinc-400">{{ $activeTournaments }} aktív</div>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <div class="text-sm text-zinc-500">Bírók</div>
            <div class="mt-1 text-3xl font-bold text-zinc-900 dark:text-white">{{ $refereeCount }}</div>
            <a href="{{ route('admin.referees') }}" class="text-xs text-brand-600 hover:underline dark:text-brand-300" wire:navigate>Kezelés →</a>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <div class="text-sm text-zinc-500">Élő mérkőzések</div>
            <div class="mt-1 text-3xl font-bold text-red-600">{{ $liveGames->count() }}</div>
            <a href="{{ route('referee.dashboard') }}" class="text-xs text-brand-600 hover:underline dark:text-brand-300" wire:navigate>Bírói felület →</a>
        </div>
    </div>

    {{-- Élő mérkőzések --}}
    @if($liveGames->isNotEmpty())
        <section>
            <h2 class="mb-3 flex items-center gap-2 text-lg font-semibold text-red-600">
                <span class="relative flex h-3 w-3">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span>
                    <span class="relative inline-flex h-3 w-3 rounded-full bg-red-500"></span>
                </span>
                Élőben most
            </h2>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach($liveGames as $game)
                    <a href="{{ route('referee.game', $game) }}" wire:navigate
                       class="block rounded-xl border-2 border-red-300 bg-white p-4 shadow-sm dark:border-red-800 dark:bg-zinc-800">
                        <div class="text-xs text-zinc-500">{{ $game->tournament->name }} · {{ $game->round }}. forduló</div>
                        <div class="mt-1 flex items-center justify-between font-semibold text-zinc-900 dark:text-white">
                            <span>{{ $game->sideLabel('home') }}</span>
                            <span class="tabular-nums text-xl">{{ $game->home_score }} : {{ $game->away_score }}</span>
                            <span>{{ $game->sideLabel('away') }}</span>
                        </div>
                        <div class="mt-1 text-center text-sm font-medium text-red-600">
                            {{ $game->status->label() }} ·
                            <x-game-clock :seconds="$game->currentRemainingSeconds()" :running="$game->status === \App\Enums\GameStatus::Live" clock-id="admin-dash-{{ $game->id }}" />
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Versenyek --}}
    <section>
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Versenyek</h2>
            <flux:button href="{{ route('admin.tournaments') }}" size="sm" variant="primary" wire:navigate>Kezelés</flux:button>
        </div>
        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            @forelse($recentTournaments as $tournament)
                <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3 last:border-0 dark:border-zinc-700">
                    <div>
                        <div class="font-medium text-zinc-900 dark:text-white">{{ $tournament->name }}</div>
                        <div class="text-xs text-zinc-500">{{ $tournament->teams_count }} csapat · {{ $tournament->games_count }} mérkőzés</div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if($tournament->status === \App\Enums\TournamentStatus::Active)
                            <flux:badge color="green">Aktív</flux:badge>
                        @elseif($tournament->status === \App\Enums\TournamentStatus::Finished)
                            <flux:badge color="zinc">Befejezett</flux:badge>
                        @else
                            <flux:badge color="blue">Tervezett</flux:badge>
                        @endif
                        <flux:button href="{{ route('admin.games', $tournament) }}" size="sm" variant="ghost" wire:navigate>Mérkőzések</flux:button>
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-zinc-500">
                    Még nincs verseny. <a href="{{ route('admin.tournaments') }}" class="text-brand-600 hover:underline" wire:navigate>Hozz létre egyet!</a>
                </div>
            @endforelse
        </div>
    </section>
</div>
