@props(['graph'])

<div class="overflow-hidden rounded-xl border border-zinc-200 bg-zinc-900 dark:border-zinc-700">
    <svg
        viewBox="0 0 {{ $graph['width'] }} {{ $graph['height'] }}"
        class="block h-auto w-full"
        role="img"
        aria-label="Versenygráf"
    >
        {{-- Élek --}}
        @foreach ($graph['edges'] as $edge)
            @if ($edge['type'] === 'upcoming')
                <path
                    d="{{ $edge['path'] }}"
                    fill="none"
                    stroke="{{ $edge['color'] }}"
                    stroke-width="{{ $edge['width'] }}"
                    stroke-dasharray="5 7"
                    stroke-linecap="round"
                    opacity="0.7"
                >
                    <title>{{ $edge['title'] }}</title>
                </path>
            @else
                <path
                    d="{{ $edge['path'] }}"
                    fill="none"
                    stroke="{{ $edge['color'] }}"
                    stroke-width="{{ $edge['width'] }}"
                    stroke-linecap="round"
                    opacity="{{ $edge['type'] === 'draw' ? '0.75' : '0.9' }}"
                >
                    <title>{{ $edge['title'] }}</title>
                </path>

                @if ($edge['arrow'])
                    <polygon points="{{ $edge['arrow'] }}" fill="{{ $edge['color'] }}">
                        <title>{{ $edge['title'] }}</title>
                    </polygon>
                @endif

                @if ($edge['label'])
                    <text
                        x="{{ $edge['labelX'] }}"
                        y="{{ $edge['labelY'] }}"
                        text-anchor="middle"
                        dominant-baseline="central"
                        font-size="13"
                        font-weight="700"
                        fill="#fafafa"
                        style="paint-order: stroke; stroke: #09090b; stroke-width: 4px; stroke-linejoin: round;"
                    >{{ $edge['label'] }}</text>
                @endif
            @endif
        @endforeach

        {{-- Csapat-csomópontok --}}
        @foreach ($graph['nodes'] as $node)
            <circle
                cx="{{ $node['x'] }}"
                cy="{{ $node['y'] }}"
                r="{{ $graph['nodeRadius'] }}"
                fill="{{ $node['color'] }}"
                stroke="#09090b"
                stroke-width="3"
            >
                <title>{{ $node['name'] }}</title>
            </circle>
            <text
                x="{{ $node['x'] }}"
                y="{{ $node['y'] }}"
                text-anchor="middle"
                dominant-baseline="central"
                font-size="14"
                font-weight="800"
                fill="#ffffff"
                style="paint-order: stroke; stroke: rgba(0,0,0,0.55); stroke-width: 3px; stroke-linejoin: round;"
            >{{ $node['label'] }}</text>
            <text
                x="{{ $node['labelX'] }}"
                y="{{ $node['labelY'] }}"
                text-anchor="{{ $node['anchor'] }}"
                font-size="13"
                fill="#d4d4d8"
                style="paint-order: stroke; stroke: #09090b; stroke-width: 4px; stroke-linejoin: round;"
            >{{ $node['name'] }}</text>
        @endforeach
    </svg>
</div>
