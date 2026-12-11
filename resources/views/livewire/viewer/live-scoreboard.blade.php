<div wire:poll.2s class="space-y-6">
    <div>
        <a href="{{ route('tournament.show', $game->tournament) }}" class="text-sm text-brand-600 hover:underline dark:text-brand-300" wire:navigate>← {{ $game->tournament->name }}</a>
        <div class="mt-1 flex items-center gap-3">
            <h1 class="text-xl font-bold text-zinc-900 dark:text-white">{{ $game->round }}. forduló</h1>
            @if($game->status === \App\Enums\GameStatus::Live)
                <flux:badge color="red">Élő</flux:badge>
            @elseif($game->status === \App\Enums\GameStatus::Paused)
                <flux:badge color="amber">Szünetel</flux:badge>
            @elseif($game->status === \App\Enums\GameStatus::Finished)
                <flux:badge color="zinc">Befejezett</flux:badge>
            @else
                <flux:badge color="blue">Várakozó</flux:badge>
            @endif
        </div>
    </div>

    <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-700 dark:bg-zinc-800 md:p-10">
        {{-- Óra --}}
        <div class="mb-6 text-center">
            <div class="text-5xl font-bold tabular-nums tracking-wider text-zinc-900 dark:text-white md:text-7xl">
                <x-game-clock
                    :seconds="$game->currentRemainingSeconds()"
                    :running="$game->status === \App\Enums\GameStatus::Live"
                    clock-id="scoreboard-{{ $game->id }}"
                />
            </div>
            <div class="mt-1 text-sm text-zinc-500">
                @if($game->status === \App\Enums\GameStatus::Scheduled)
                    A mérkőzés még nem kezdődött el
                @elseif($game->status === \App\Enums\GameStatus::Finished)
                    Végeredmény
                @elseif($game->status === \App\Enums\GameStatus::Paused)
                    Szünet
                @else
                    Hátralévő idő
                @endif
            </div>
        </div>

        {{-- Eredményjelző --}}
        <div class="grid grid-cols-3 items-center gap-4">
            <div class="text-center">
                @if($game->homeTeam?->color)
                    <div class="mx-auto mb-2 h-4 w-16 rounded" style="background-color: {{ $game->homeTeam?->color }}"></div>
                @endif
                <div class="text-lg font-semibold text-zinc-900 dark:text-white md:text-2xl">{{ $game->homeTeam?->name ?? $game->sideLabel('home') }}</div>
                <div class="mt-2 text-6xl font-bold tabular-nums text-zinc-900 dark:text-white md:text-8xl">{{ $game->home_score }}</div>
            </div>
            <div class="text-center text-4xl font-bold text-zinc-300 dark:text-zinc-600 md:text-6xl">:</div>
            <div class="text-center">
                @if($game->awayTeam?->color)
                    <div class="mx-auto mb-2 h-4 w-16 rounded" style="background-color: {{ $game->awayTeam?->color }}"></div>
                @endif
                <div class="text-lg font-semibold text-zinc-900 dark:text-white md:text-2xl">{{ $game->awayTeam?->name ?? $game->sideLabel('away') }}</div>
                <div class="mt-2 text-6xl font-bold tabular-nums text-zinc-900 dark:text-white md:text-8xl">{{ $game->away_score }}</div>
            </div>
        </div>
    </div>
</div>
