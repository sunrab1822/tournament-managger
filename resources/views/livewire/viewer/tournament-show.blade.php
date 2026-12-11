<div wire:poll.3s class="space-y-8">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('home') }}" class="text-sm text-brand-600 hover:underline dark:text-brand-300" wire:navigate>← Összes verseny</a>
            <h1 class="mt-1 text-2xl font-bold text-zinc-900 dark:text-white">{{ $tournament->name }}</h1>
            <p class="mt-1 text-sm text-zinc-500">
                @if($tournament->isKnockout())
                    Egyenes kiesés — a győztes jut tovább a következő körbe
                @else
                    Győzelem: {{ $tournament->win_points }} pont · Döntetlen: {{ $tournament->draw_points }} pont · Vereség: {{ $tournament->loss_points }} pont
                @endif
            </p>
        </div>
        <a href="{{ route('tournament.display', $tournament) }}" target="_blank"
           class="rounded-lg bg-zinc-900 px-4 py-2 text-sm font-medium text-white hover:bg-zinc-700 dark:bg-zinc-700 dark:hover:bg-zinc-600">
            Kivetítő mód
        </a>
    </div>

    @if($liveGames->isNotEmpty())
        <section class="rounded-xl border-2 border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950/30">
            <h2 class="mb-2 flex items-center gap-2 font-semibold text-red-700 dark:text-red-400">
                <span class="relative flex h-2.5 w-2.5">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-red-400 opacity-75"></span>
                    <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-red-500"></span>
                </span>
                Most zajlik
            </h2>
            @foreach($liveGames as $game)
                <a href="{{ route('game.show', $game) }}" wire:navigate class="block py-1 text-lg font-semibold text-zinc-900 dark:text-white">
                    {{ $game->sideLabel('home') }}
                    <span class="tabular-nums">{{ $game->home_score }} : {{ $game->away_score }}</span>
                    {{ $game->sideLabel('away') }}
                    <span class="ml-2 text-sm font-medium text-red-600">
                        <x-game-clock :seconds="$game->currentRemainingSeconds()" :running="$game->status === \App\Enums\GameStatus::Live" clock-id="live-{{ $game->id }}" />
                        @if($game->status === \App\Enums\GameStatus::Paused) (szünet) @endif
                    </span>
                </a>
            @endforeach
        </section>
    @endif

    {{-- Versenyfa (kieséses formátumnál a tabella helyett) --}}
    @if($bracket)
        <section>
            <h2 class="mb-3 text-lg font-semibold text-zinc-900 dark:text-white">Versenyfa</h2>
            @if(count($bracket['boxes']) > 0)
                <x-bracket-tree :bracket="$bracket" />
            @else
                <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center text-zinc-500 dark:border-zinc-600">
                    A versenyfa még nincs legenerálva.
                </div>
            @endif
        </section>
    @endif

    {{-- Tabella --}}
    @unless($bracket)
    <section>
        <h2 class="mb-3 text-lg font-semibold text-zinc-900 dark:text-white">Tabella</h2>
        <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <table class="min-w-full divide-y divide-zinc-200 dark:divide-zinc-700">
                <thead class="bg-zinc-50 dark:bg-zinc-900">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-medium uppercase text-zinc-500">#</th>
                        <th class="px-3 py-2 text-left text-xs font-medium uppercase text-zinc-500">Csapat</th>
                        <th class="px-3 py-2 text-center text-xs font-medium uppercase text-zinc-500" title="Játszott">J</th>
                        <th class="px-3 py-2 text-center text-xs font-medium uppercase text-zinc-500" title="Győzelem">GY</th>
                        <th class="px-3 py-2 text-center text-xs font-medium uppercase text-zinc-500" title="Döntetlen">D</th>
                        <th class="px-3 py-2 text-center text-xs font-medium uppercase text-zinc-500" title="Vereség">V</th>
                        <th class="px-3 py-2 text-center text-xs font-medium uppercase text-zinc-500" title="Lőtt pontok">LP</th>
                        <th class="px-3 py-2 text-center text-xs font-medium uppercase text-zinc-500" title="Kapott pontok">KP</th>
                        <th class="px-3 py-2 text-center text-xs font-medium uppercase text-zinc-500" title="Pontkülönbség">+/−</th>
                        <th class="px-3 py-2 text-center text-xs font-bold uppercase text-zinc-700 dark:text-zinc-300" title="Pont">P</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700">
                    @foreach($standings as $index => $row)
                        <tr class="{{ $index === 0 ? 'bg-brand-50 dark:bg-brand-900/20' : '' }}">
                            <td class="px-3 py-2 text-sm text-zinc-500">{{ $index + 1 }}.</td>
                            <td class="px-3 py-2 text-sm font-medium text-zinc-900 dark:text-white">
                                @if($row['team']->color)
                                    <span class="mr-1 inline-block h-3 w-3 rounded-full align-middle" style="background-color: {{ $row['team']->color }}"></span>
                                @endif
                                {{ $row['team']->name }}
                            </td>
                            <td class="px-3 py-2 text-center text-sm tabular-nums text-zinc-600 dark:text-zinc-400">{{ $row['played'] }}</td>
                            <td class="px-3 py-2 text-center text-sm tabular-nums text-zinc-600 dark:text-zinc-400">{{ $row['won'] }}</td>
                            <td class="px-3 py-2 text-center text-sm tabular-nums text-zinc-600 dark:text-zinc-400">{{ $row['drawn'] }}</td>
                            <td class="px-3 py-2 text-center text-sm tabular-nums text-zinc-600 dark:text-zinc-400">{{ $row['lost'] }}</td>
                            <td class="px-3 py-2 text-center text-sm tabular-nums text-zinc-600 dark:text-zinc-400">{{ $row['points_for'] }}</td>
                            <td class="px-3 py-2 text-center text-sm tabular-nums text-zinc-600 dark:text-zinc-400">{{ $row['points_against'] }}</td>
                            <td class="px-3 py-2 text-center text-sm tabular-nums text-zinc-600 dark:text-zinc-400">{{ $row['diff'] > 0 ? '+'.$row['diff'] : $row['diff'] }}</td>
                            <td class="px-3 py-2 text-center text-sm font-bold tabular-nums text-zinc-900 dark:text-white">{{ $row['points'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @endunless

    {{-- Mérkőzések fordulónként --}}
    <section>
        <h2 class="mb-3 text-lg font-semibold text-zinc-900 dark:text-white">Mérkőzések</h2>
        @forelse($rounds as $round => $games)
            <div class="mb-4 rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                <div class="border-b border-zinc-100 px-4 py-2 text-sm font-semibold text-zinc-500 dark:border-zinc-700">{{ $round }}. forduló</div>
                <div class="divide-y divide-zinc-100 dark:divide-zinc-700">
                    @foreach($games as $game)
                        <a href="{{ route('game.show', $game) }}" wire:navigate class="flex items-center justify-between px-4 py-2.5 hover:bg-zinc-50 dark:hover:bg-zinc-700/50">
                            <span class="flex-1 text-right text-sm font-medium text-zinc-900 dark:text-white">{{ $game->sideLabel('home') }}</span>
                            <span class="mx-4 min-w-16 text-center">
                                @if($game->status === \App\Enums\GameStatus::Finished)
                                    <span class="text-sm font-bold tabular-nums text-zinc-900 dark:text-white">{{ $game->home_score }} : {{ $game->away_score }}</span>
                                @elseif(in_array($game->status, [\App\Enums\GameStatus::Live, \App\Enums\GameStatus::Paused]))
                                    <span class="text-sm font-bold tabular-nums text-red-600">{{ $game->home_score }} : {{ $game->away_score }}</span>
                                    <span class="block text-xs text-red-500">{{ $game->status->label() }}</span>
                                @else
                                    <span class="text-xs text-zinc-400">vs</span>
                                @endif
                            </span>
                            <span class="flex-1 text-sm font-medium text-zinc-900 dark:text-white">{{ $game->sideLabel('away') }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-zinc-300 p-8 text-center text-zinc-500 dark:border-zinc-600">
                Még nincsenek mérkőzések ezen a versenyen.
            </div>
        @endforelse
    </section>

    {{-- Eredménygráf — becsukható szekció az oldal végén. A wire:ignore.self miatt
         a felhasználó által kinyitott állapot megmarad a 3 mp-es frissítések során is,
         miközben a belső SVG tartalma frissül. --}}
    @if(count($graph['nodes']) > 1)
        <details wire:ignore.self class="group rounded-xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
            <summary class="flex cursor-pointer list-none items-center justify-between px-4 py-3 text-lg font-semibold text-zinc-900 dark:text-white [&::-webkit-details-marker]:hidden">
                Eredménygráf
                <svg class="h-5 w-5 text-zinc-400 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </summary>
            <div class="px-4 pb-4">
                <x-tournament-graph :graph="$graph" />
                <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-zinc-500 dark:text-zinc-400">
                    <span class="flex items-center gap-1.5">
                        <svg width="26" height="8"><line x1="0" y1="4" x2="20" y2="4" stroke="#22c55e" stroke-width="3"/><polygon points="26,4 18,1 18,7" fill="#22c55e"/></svg>
                        nyíl a győztestől a vesztes felé — minél vastagabb, annál nagyobb a különbség
                    </span>
                    <span class="flex items-center gap-1.5">
                        <svg width="26" height="8"><line x1="0" y1="4" x2="26" y2="4" stroke="#a1a1aa" stroke-width="2.5"/></svg>
                        döntetlen
                    </span>
                    <span class="flex items-center gap-1.5">
                        <svg width="26" height="8"><line x1="0" y1="4" x2="26" y2="4" stroke="#52525b" stroke-width="1.5" stroke-dasharray="4 4"/></svg>
                        még nem játszották
                    </span>
                    <span class="flex items-center gap-1.5">
                        <svg width="26" height="8"><line x1="0" y1="4" x2="26" y2="4" stroke="#f59e0b" stroke-width="2.5" stroke-dasharray="4 4"/></svg>
                        élő / szünetel
                    </span>
                </div>
            </div>
        </details>
    @endif
</div>
