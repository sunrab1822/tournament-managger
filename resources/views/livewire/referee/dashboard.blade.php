<div wire:poll.5s class="mx-auto flex w-full max-w-2xl flex-col gap-5">
    <div>
        <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">Bírói felület</h1>
        <p class="mt-1 text-sm text-zinc-500">Válaszd ki a mérkőzést a vezérléshez. Az oldal automatikusan frissül.</p>
    </div>

    @if(session('message'))
        <flux:callout variant="success">{{ session('message') }}</flux:callout>
    @endif

    {{-- Élő / szünetelő --}}
    @if($liveGames->isNotEmpty())
        <section>
            <h2 class="mb-3 flex items-center gap-2 text-lg font-semibold text-red-600">
                <span class="relative flex h-3 w-3">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span>
                    <span class="relative inline-flex h-3 w-3 rounded-full bg-red-500"></span>
                </span>
                Élő mérkőzések
            </h2>
            <div class="grid gap-3 md:grid-cols-2">
                @foreach($liveGames as $game)
                    <a href="{{ route('referee.game', $game) }}" wire:navigate
                       class="block rounded-xl border-2 border-red-300 bg-white p-4 shadow-sm transition [touch-action:manipulation] hover:border-red-500 active:scale-[0.98] dark:border-red-800 dark:bg-zinc-800">
                        <div class="text-xs text-zinc-500">{{ $game->tournament->name }} · {{ $game->round }}. forduló</div>
                        <div class="mt-2 grid grid-cols-[1fr_auto_1fr] items-center gap-2 font-semibold text-zinc-900 dark:text-white">
                            <span class="truncate">{{ $game->sideLabel('home') }}</span>
                            <span class="tabular-nums text-3xl font-bold">{{ $game->home_score }} : {{ $game->away_score }}</span>
                            <span class="truncate text-right">{{ $game->sideLabel('away') }}</span>
                        </div>
                        <div class="mt-1 text-center text-sm font-medium text-red-600">
                            {{ $game->status->label() }} ·
                            <x-game-clock :seconds="$game->currentRemainingSeconds()" :running="$game->status === \App\Enums\GameStatus::Live" clock-id="ref-dash-{{ $game->id }}" />
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Várakozó --}}
    <section>
        <h2 class="mb-3 text-lg font-semibold text-zinc-900 dark:text-white">Következő mérkőzések</h2>
        <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            @forelse($scheduledGames as $game)
                <a href="{{ route('referee.game', $game) }}" wire:navigate
                   class="flex items-center justify-between gap-3 border-b border-zinc-100 px-4 py-4 transition [touch-action:manipulation] last:border-0 hover:bg-zinc-50 active:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-700/50 dark:active:bg-zinc-700">
                    <div class="min-w-0">
                        <div class="text-xs text-zinc-500">{{ $game->tournament->name }} · {{ $game->round }}. forduló</div>
                        <div class="truncate text-base font-medium text-zinc-900 dark:text-white">{{ $game->sideLabel('home') }} – {{ $game->sideLabel('away') }}</div>
                    </div>
                    <flux:badge color="blue" class="flex-none">{{ intdiv($game->duration_seconds, 60) }} perc</flux:badge>
                </a>
            @empty
                <div class="p-6 text-center text-sm text-zinc-500">Nincs várakozó mérkőzés.</div>
            @endforelse
        </div>
    </section>

    {{-- Befejezett --}}
    @if($finishedGames->isNotEmpty())
        <section>
            <h2 class="mb-3 text-lg font-semibold text-zinc-900 dark:text-white">Befejezett mérkőzések</h2>
            <div class="overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                @foreach($finishedGames as $game)
                    <div class="flex items-center justify-between gap-3 border-b border-zinc-100 px-4 py-3.5 last:border-0 dark:border-zinc-700">
                        <div class="min-w-0">
                            <div class="text-xs text-zinc-500">{{ $game->tournament->name }} · {{ $game->round }}. forduló</div>
                            <div class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $game->sideLabel('home') }} – {{ $game->sideLabel('away') }}</div>
                        </div>
                        <span class="flex-none text-lg font-bold tabular-nums text-zinc-900 dark:text-white">{{ $game->home_score }} : {{ $game->away_score }}</span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
