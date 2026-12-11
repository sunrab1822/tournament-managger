@props(['seconds' => 0, 'running' => false, 'clockId' => 'x'])

@php
    $absoluteSeconds = abs((int) $seconds);
    $initialFormatted = ($seconds < 0 ? '-' : '').sprintf('%02d:%02d', intdiv($absoluteSeconds, 60), $absoluteSeconds % 60);
@endphp

@once
<script>
    window.gameClockData = function (seconds, running) {
        return {
            remaining: seconds,
            interval: null,
            init() {
                if (running) {
                    this.interval = setInterval(() => {
                        this.remaining--;
                    }, 1000);
                }
            },
            destroy() {
                if (this.interval) {
                    clearInterval(this.interval);
                }
            },
            get formatted() {
                const negative = this.remaining < 0;
                const absolute = Math.abs(this.remaining);
                const m = Math.floor(absolute / 60);
                const s = absolute % 60;
                return (negative ? '-' : '') + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            },
        };
    };
</script>
@endonce

{{-- A wire:key tartalmazza az értékeket: így minden szerver-frissítésnél újraépül az Alpine-állapot a friss idővel --}}
<span
    wire:key="clock-{{ $clockId }}-{{ $seconds }}-{{ $running ? 1 : 0 }}"
    x-data="gameClockData({{ (int) $seconds }}, {{ $running ? 'true' : 'false' }})"
    x-init="init()"
    x-text="formatted"
    class="tabular-nums"
>{{ $initialFormatted }}</span>
