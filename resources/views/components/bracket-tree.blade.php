@props(['bracket'])

<div class="overflow-x-auto rounded-xl border border-zinc-200 bg-zinc-900 dark:border-zinc-700">
    <svg
        viewBox="0 0 {{ $bracket['width'] }} {{ $bracket['height'] }}"
        class="block h-auto min-w-[540px] w-full"
        role="img"
        aria-label="Versenyfa"
    >
        {{-- Fordulófeliratok --}}
        @foreach ($bracket['roundLabels'] as $label)
            <text
                x="{{ $label['x'] }}"
                y="{{ $label['y'] }}"
                text-anchor="middle"
                font-size="13"
                font-weight="700"
                fill="#a1a1aa"
                letter-spacing="0.05em"
            >{{ mb_strtoupper($label['text']) }}</text>
        @endforeach

        {{-- Összekötő vonalak --}}
        @foreach ($bracket['connectors'] as $connector)
            <polyline
                points="{{ $connector['points'] }}"
                fill="none"
                stroke="{{ $connector['played'] ? '#71717a' : '#3f3f46' }}"
                stroke-width="2"
                stroke-linejoin="round"
            />
        @endforeach

        {{-- Meccsdobozok --}}
        @foreach ($bracket['boxes'] as $box)
            @php
                $rowH = $box['h'] / 2;
                $homeRowY = $box['y'];
                $awayRowY = $box['y'] + $rowH;
                $borderColor = $box['live'] ? '#ef4444' : '#52525b';
            @endphp
            <g>
                <rect
                    x="{{ $box['x'] }}"
                    y="{{ $box['y'] }}"
                    width="{{ $box['w'] }}"
                    height="{{ $box['h'] }}"
                    rx="8"
                    fill="#27272a"
                    stroke="{{ $borderColor }}"
                    stroke-width="{{ $box['live'] ? 2.5 : 1.5 }}"
                />
                <line
                    x1="{{ $box['x'] }}"
                    y1="{{ $awayRowY }}"
                    x2="{{ $box['x'] + $box['w'] }}"
                    y2="{{ $awayRowY }}"
                    stroke="#3f3f46"
                    stroke-width="1"
                />

                {{-- Hazai sor --}}
                @if ($box['homeColor'])
                    <circle cx="{{ $box['x'] + 13 }}" cy="{{ $homeRowY + $rowH / 2 }}" r="4.5" fill="{{ $box['homeColor'] }}" />
                @endif
                <text
                    x="{{ $box['x'] + 24 }}"
                    y="{{ $homeRowY + $rowH / 2 + 4 }}"
                    font-size="12.5"
                    font-weight="{{ $box['homeWinner'] ? '800' : '500' }}"
                    fill="{{ $box['homeWinner'] ? '#4ade80' : ($box['finished'] && ! $box['homeWinner'] ? '#71717a' : '#e4e4e7') }}"
                >{{ $box['homeLabel'] }}</text>
                @if ($box['homeScore'] !== null)
                    <text
                        x="{{ $box['x'] + $box['w'] - 12 }}"
                        y="{{ $homeRowY + $rowH / 2 + 4 }}"
                        text-anchor="end"
                        font-size="13"
                        font-weight="{{ $box['homeWinner'] ? '800' : '600' }}"
                        fill="{{ $box['homeWinner'] ? '#4ade80' : '#d4d4d8' }}"
                    >{{ $box['homeScore'] }}</text>
                @endif

                {{-- Vendég sor --}}
                @if ($box['awayColor'])
                    <circle cx="{{ $box['x'] + 13 }}" cy="{{ $awayRowY + $rowH / 2 }}" r="4.5" fill="{{ $box['awayColor'] }}" />
                @endif
                <text
                    x="{{ $box['x'] + 24 }}"
                    y="{{ $awayRowY + $rowH / 2 + 4 }}"
                    font-size="12.5"
                    font-weight="{{ $box['awayWinner'] ? '800' : '500' }}"
                    fill="{{ $box['awayWinner'] ? '#4ade80' : ($box['finished'] && ! $box['awayWinner'] ? '#71717a' : '#e4e4e7') }}"
                >{{ $box['awayLabel'] }}</text>
                @if ($box['awayScore'] !== null)
                    <text
                        x="{{ $box['x'] + $box['w'] - 12 }}"
                        y="{{ $awayRowY + $rowH / 2 + 4 }}"
                        text-anchor="end"
                        font-size="13"
                        font-weight="{{ $box['awayWinner'] ? '800' : '600' }}"
                        fill="{{ $box['awayWinner'] ? '#4ade80' : '#d4d4d8' }}"
                    >{{ $box['awayScore'] }}</text>
                @endif

                @if ($box['live'])
                    <text
                        x="{{ $box['x'] + $box['w'] - 8 }}"
                        y="{{ $box['y'] - 5 }}"
                        text-anchor="end"
                        font-size="10"
                        font-weight="800"
                        fill="#ef4444"
                    >ÉLŐ</text>
                @endif
            </g>
        @endforeach
    </svg>
</div>
