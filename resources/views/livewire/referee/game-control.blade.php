<div wire:poll.2s class="mx-auto flex w-full max-w-2xl flex-col gap-3 [-webkit-tap-highlight-color:transparent]"
     x-data x-init="
        if (!window.__wakeLockSetup) {
            window.__wakeLockSetup = true;
            const acquire = async () => { try { await navigator.wakeLock?.request('screen'); } catch (e) {} };
            acquire();
            document.addEventListener('pointerdown', () => acquire(), { once: true });
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') acquire();
            });
        }
     ">
    {{-- Kompakt fejléc --}}
    <div class="flex items-center gap-2">
        <a href="{{ route('referee.dashboard') }}" wire:navigate
           class="flex-none rounded-lg px-2 py-2 text-sm font-semibold text-brand-600 transition hover:bg-zinc-100 dark:text-brand-300 dark:hover:bg-zinc-800">← Vissza</a>
        <div class="min-w-0 flex-1 truncate text-center text-sm font-semibold text-zinc-900 dark:text-white">
            {{ $game->tournament->name }} · {{ $game->round }}. forduló
        </div>
        <div class="flex-none">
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

    {{-- Óra és vezérlés --}}
    <div class="rounded-2xl border border-zinc-200 bg-white px-4 py-3 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
        <div class="text-center">
            <div class="text-5xl font-bold tabular-nums tracking-wider text-zinc-900 dark:text-white">
                <x-game-clock
                    :seconds="$game->currentRemainingSeconds()"
                    :running="$game->status === \App\Enums\GameStatus::Live"
                    clock-id="control-{{ $game->id }}"
                />
            </div>
            <div class="text-xs text-zinc-500">
                @if($game->status === \App\Enums\GameStatus::Scheduled)
                    Meccsidő: {{ intdiv($game->duration_seconds, 60) }} perc
                @elseif($game->status === \App\Enums\GameStatus::Finished)
                    A mérkőzés véget ért
                @else
                    Hátralévő idő
                @endif
            </div>
        </div>

        {{-- Óra gombok --}}
        @if($game->status === \App\Enums\GameStatus::Scheduled)
            @if(!$game->home_team_id || !$game->away_team_id)
                <div class="mt-3 rounded-xl border border-dashed border-zinc-300 px-4 py-3 text-center text-sm text-zinc-500 dark:border-zinc-600">
                    Várakozás a továbbjutókra — a mérkőzés az előző körök lezárása után indítható.
                </div>
            @else
            <div class="mt-3 space-y-2">
                <div class="flex items-center justify-center gap-2">
                    @foreach([5, 10, 15, 20] as $preset)
                        <button type="button" wire:click="setDurationPreset({{ $preset }})"
                                class="rounded-xl px-4 py-2.5 text-sm font-bold transition [touch-action:manipulation] {{ $durationMinutes === $preset ? 'bg-brand-400 text-zinc-950' : 'bg-zinc-100 text-zinc-700 hover:bg-zinc-200 dark:bg-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-600' }}">{{ $preset }}′</button>
                    @endforeach
                </div>
                <form wire:submit="updateDuration" class="flex items-center justify-center gap-2">
                    <flux:input wire:model="durationMinutes" type="number" min="1" max="600" inputmode="numeric" class="w-24 text-center" />
                    <span class="text-sm text-zinc-500">perc</span>
                    <flux:button type="submit" variant="ghost" size="sm">Beállít</flux:button>
                </form>
                <button type="button" wire:click="startTimer"
                        class="w-full rounded-xl bg-emerald-600 py-4 text-lg font-bold text-white transition [touch-action:manipulation] hover:bg-emerald-500 active:scale-[0.98]">
                    ▶ Mérkőzés indítása
                </button>
            </div>
            @endif
        @elseif($game->status === \App\Enums\GameStatus::Live)
            <div class="mt-3 flex items-center gap-2">
                <button type="button" wire:click="pauseTimer"
                        class="flex-1 rounded-xl bg-brand-400 py-3.5 text-lg font-bold text-zinc-950 transition [touch-action:manipulation] hover:bg-brand-300 active:scale-[0.98]">
                    ❚❚ Szünet
                </button>
                <button type="button" wire:click="finishGame"
                        wire:confirm="Biztosan lezárod a mérkőzést? Ez nem visszavonható a bírói felületen."
                        class="flex-none rounded-xl border border-red-300 px-4 py-3.5 text-sm font-bold text-red-600 transition [touch-action:manipulation] hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-950">
                    Befejezés
                </button>
            </div>
        @elseif($game->status === \App\Enums\GameStatus::Paused)
            <div class="mt-3 flex items-center gap-2">
                <button type="button" wire:click="startTimer"
                        class="flex-1 rounded-xl bg-emerald-600 py-3.5 text-lg font-bold text-white transition [touch-action:manipulation] hover:bg-emerald-500 active:scale-[0.98]">
                    ▶ Folytatás
                </button>
                <button type="button" wire:click="finishGame"
                        wire:confirm="Biztosan lezárod a mérkőzést? Ez nem visszavonható a bírói felületen."
                        class="flex-none rounded-xl border border-red-300 px-4 py-3.5 text-sm font-bold text-red-600 transition [touch-action:manipulation] hover:bg-red-50 dark:border-red-800 dark:text-red-400 dark:hover:bg-red-950">
                    Befejezés
                </button>
            </div>
        @endif
    </div>

    {{-- Hibák / üzenetek — közvetlenül a pontozás felett, hogy látszódjon --}}
    @error('scoring')
        <div class="rounded-xl border border-red-300 bg-red-50 px-4 py-2.5 text-center text-sm font-semibold text-red-700 dark:border-red-800 dark:bg-red-950 dark:text-red-300">{{ $message }}</div>
    @enderror
    @if(session('message'))
        <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-center text-sm font-semibold text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">{{ session('message') }}</div>
    @endif

    {{-- Pontozás — egymás melletti nagy érintési felületek --}}
    @php $scorable = $game->status->canBeScored(); @endphp
    <div class="grid grid-cols-2 gap-3">
        @foreach(['home' => $game->homeTeam, 'away' => $game->awayTeam] as $side => $team)
            @if(!$team)
                <div class="flex h-[42dvh] min-h-[300px] select-none flex-col items-center justify-center rounded-2xl border border-dashed border-zinc-300 dark:border-zinc-600">
                    <div class="text-center text-zinc-400 dark:text-zinc-500">
                        <div class="text-lg font-semibold">továbbjutó</div>
                        <div class="text-[11px] font-medium uppercase tracking-wide">{{ $side === 'home' ? 'Hazai' : 'Vendég' }}</div>
                        <div class="mt-2 text-xs">még nem ismert</div>
                    </div>
                </div>
            @else
            <div class="flex h-[42dvh] min-h-[300px] select-none flex-col rounded-2xl border border-zinc-200 bg-white p-3 shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
                <div class="flex-none text-center">
                    @if($team->color)
                        <div class="mx-auto mb-1.5 h-2.5 w-16 rounded-full" style="background-color: {{ $team->color }}"></div>
                    @endif
                    <div class="truncate text-base font-bold text-zinc-900 dark:text-white">{{ $team->name }}</div>
                    <div class="text-[11px] font-medium uppercase tracking-wide text-zinc-400">{{ $side === 'home' ? 'Hazai' : 'Vendég' }}</div>
                    <div class="my-1 text-7xl font-bold tabular-nums leading-none text-zinc-900 dark:text-white">
                        {{ $side === 'home' ? $game->home_score : $game->away_score }}
                    </div>
                </div>

                <button type="button" wire:click="addPoints('{{ $side }}', 1)" @disabled(! $scorable)
                        x-on:click="navigator.vibrate?.(15)"
                        class="mt-2 flex-1 rounded-2xl bg-emerald-600 text-5xl font-black text-white shadow-sm transition [touch-action:manipulation] hover:bg-emerald-500 active:scale-[0.96] active:bg-emerald-500 disabled:cursor-not-allowed disabled:opacity-25 disabled:active:scale-100">
                    +1
                </button>
                <button type="button" wire:click="addPoints('{{ $side }}', -1)" @disabled(! $scorable)
                        x-on:click="navigator.vibrate?.(15)"
                        class="mt-2 h-14 flex-none rounded-2xl bg-red-600 text-2xl font-black text-white transition [touch-action:manipulation] hover:bg-red-500 active:scale-[0.96] active:bg-red-500 disabled:cursor-not-allowed disabled:opacity-25 disabled:active:scale-100">
                    −1
                </button>
            </div>
            @endif
        @endforeach
    </div>

    @unless($scorable)
        <p class="text-center text-xs text-zinc-400">
            @if($game->status === \App\Enums\GameStatus::Scheduled)
                A pontozáshoz indítsd el a mérkőzést.
            @else
                Befejezett mérkőzés — korrekció csak az adminisztrátornál lehetséges.
            @endif
        </p>
    @endunless

    {{-- Eseménynapló — kompakt, gyors visszavonással --}}
    <div class="rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-700 dark:bg-zinc-800">
        <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-2.5 dark:border-zinc-700">
            <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">Eseménynapló</h2>
            <span class="text-xs text-zinc-400">az utolsó események visszavonhatók</span>
        </div>
        <div class="divide-y divide-zinc-100 dark:divide-zinc-700">
            @forelse($events->take(8) as $event)
                <div class="flex items-center justify-between gap-2 px-3 py-2 {{ $event->isUndone() ? 'opacity-40' : '' }}">
                    <div class="flex min-w-0 items-center gap-2.5">
                        <span class="inline-flex w-11 flex-none justify-center rounded-lg px-2 py-1 text-sm font-bold tabular-nums {{ $event->points > 0 ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900 dark:text-emerald-300' : 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300' }}">
                            {{ $event->points > 0 ? '+'.$event->points : $event->points }}
                        </span>
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $event->team->displayName() }}</div>
                            <div class="text-xs text-zinc-500">
                                {{ $event->created_at->format('H:i:s') }}
                                @if($event->note) · {{ $event->note }} @endif
                            </div>
                        </div>
                    </div>
                    <div class="flex-none">
                        @if($event->isUndone())
                            <span class="text-xs text-zinc-400">visszavonva</span>
                        @elseif($scorable)
                            <button type="button" wire:click="undoEvent({{ $event->id }})"
                                    class="rounded-lg bg-zinc-100 px-3 py-2 text-xs font-bold text-zinc-600 transition [touch-action:manipulation] hover:bg-zinc-200 active:scale-[0.97] dark:bg-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-600">
                                Visszavonás
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-5 text-center text-sm text-zinc-500">Még nincs rögzített esemény.</div>
            @endforelse
        </div>
    </div>
</div>
