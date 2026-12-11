<div wire:poll.3s class="flex min-h-screen flex-col p-6 md:p-10">
    {{-- Fejléc --}}
    <header class="mb-8 flex items-center justify-between">
        <div class="flex items-center gap-4">
            <x-app-logo-icon class="size-12 rounded-xl shadow-lg shadow-black/20 ring-1 ring-white/10 md:size-14" />
            <h1 class="text-3xl font-bold md:text-5xl">{{ $tournament->name }}</h1>
        </div>
        <div class="text-xl text-zinc-400 md:text-2xl">{{ now()->format('H:i') }}</div>
    </header>

    @php($isKnockout = $bracket && count($bracket['boxes']) > 0)
    <div class="grid flex-1 gap-8 lg:grid-cols-5">
        {{-- Élő / legutóbbi mérkőzések --}}
        <section class="{{ $isKnockout ? 'lg:col-span-2' : 'lg:col-span-3' }}">
            @if($liveGames->isNotEmpty())
                <h2 class="mb-4 flex items-center gap-3 text-2xl font-semibold text-red-400">
                    <span class="relative flex h-4 w-4">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex h-4 w-4 rounded-full bg-red-500"></span>
                    </span>
                    Élőben
                </h2>
                <div class="space-y-4">
                    @foreach($liveGames as $game)
                        <div class="rounded-2xl border-2 border-red-900 bg-zinc-900 p-6">
                            <div class="mb-2 text-center text-lg text-zinc-400">{{ $game->round }}. forduló</div>
                            <div class="grid grid-cols-3 items-center">
                                <div class="text-center">
                                    <div class="text-2xl font-semibold md:text-3xl">{{ $game->sideLabel('home') }}</div>
                                    <div class="mt-2 text-6xl font-bold tabular-nums md:text-8xl">{{ $game->home_score }}</div>
                                </div>
                                <div class="text-center">
                                    <div class="text-4xl font-bold tabular-nums text-red-400 md:text-6xl">
                                        <x-game-clock :seconds="$game->currentRemainingSeconds()" :running="$game->status === \App\Enums\GameStatus::Live" clock-id="display-{{ $game->id }}" />
                                    </div>
                                    @if($game->status === \App\Enums\GameStatus::Paused)
                                        <div class="mt-1 text-lg text-brand-400">SZÜNET</div>
                                    @endif
                                </div>
                                <div class="text-center">
                                    <div class="text-2xl font-semibold md:text-3xl">{{ $game->sideLabel('away') }}</div>
                                    <div class="mt-2 text-6xl font-bold tabular-nums md:text-8xl">{{ $game->away_score }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <h2 class="mb-4 text-2xl font-semibold text-zinc-400">Utolsó eredmények</h2>
                <div class="space-y-3">
                    @forelse($recentFinished as $game)
                        <div class="flex items-center justify-between rounded-xl bg-zinc-900 px-6 py-4">
                            <span class="flex-1 text-right text-xl font-medium md:text-2xl">{{ $game->sideLabel('home') }}</span>
                            <span class="mx-6 min-w-24 text-center text-2xl font-bold tabular-nums md:text-4xl">{{ $game->home_score }} : {{ $game->away_score }}</span>
                            <span class="flex-1 text-xl font-medium md:text-2xl">{{ $game->sideLabel('away') }}</span>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-zinc-700 p-8 text-center text-xl text-zinc-500">
                            A mérkőzések hamarosan kezdődnek
                        </div>
                    @endforelse
                </div>

                @if($upcoming->isNotEmpty())
                    <h2 class="mb-4 mt-8 text-2xl font-semibold text-zinc-400">Következő mérkőzések</h2>
                    <div class="space-y-3">
                        @foreach($upcoming as $game)
                            <div class="flex items-center justify-between rounded-xl bg-zinc-900/60 px-6 py-3">
                                <span class="flex-1 text-right text-lg text-zinc-300 md:text-xl">{{ $game->sideLabel('home') }}</span>
                                <span class="mx-6 text-zinc-500">–</span>
                                <span class="flex-1 text-lg text-zinc-300 md:text-xl">{{ $game->sideLabel('away') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            @endif
        </section>

        {{-- Tabella / Versenyfa --}}
        <section class="{{ $isKnockout ? 'lg:col-span-3' : 'lg:col-span-2' }}">
            @if($isKnockout)
                <h2 class="mb-4 text-2xl font-semibold text-brand-400">Versenyfa</h2>
                <x-bracket-tree :bracket="$bracket" />
            @else
            <h2 class="mb-4 text-2xl font-semibold text-brand-400">Tabella</h2>
            <div class="overflow-hidden rounded-2xl bg-zinc-900">
                <table class="min-w-full">
                    <thead class="bg-zinc-800 text-zinc-400">
                        <tr>
                            <th class="px-3 py-2 text-left text-sm">#</th>
                            <th class="px-3 py-2 text-left text-sm">Csapat</th>
                            <th class="px-3 py-2 text-center text-sm">J</th>
                            <th class="px-3 py-2 text-center text-sm">+/−</th>
                            <th class="px-3 py-2 text-center text-sm font-bold text-white">P</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-800">
                        @foreach($standings->take(10) as $index => $row)
                            <tr class="{{ $index < 3 ? 'text-brand-100' : 'text-zinc-300' }}">
                                <td class="px-3 py-2.5 text-lg">{{ $index + 1 }}.</td>
                                <td class="px-3 py-2.5 text-lg font-medium">
                                    @if($row['team']->color)
                                        <span class="mr-2 inline-block h-3 w-3 rounded-full align-middle" style="background-color: {{ $row['team']->color }}"></span>
                                    @endif
                                    {{ $row['team']->displayName() }}
                                </td>
                                <td class="px-3 py-2.5 text-center text-lg tabular-nums">{{ $row['played'] }}</td>
                                <td class="px-3 py-2.5 text-center text-lg tabular-nums">{{ $row['diff'] > 0 ? '+'.$row['diff'] : $row['diff'] }}</td>
                                <td class="px-3 py-2.5 text-center text-lg font-bold tabular-nums">{{ $row['points'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif
        </section>
    </div>
</div>
