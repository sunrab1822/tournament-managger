@props(['seconds' => 0, 'running' => false, 'clockId' => 'x'])

@once
<script>
    window.gameClockData = function (seconds, running) {
        return {
            remaining: seconds,
            interval: null,
            init() {
                if (running) {
                    this.interval = setInterval(() => {
                        if (this.remaining > 0) {
                            this.remaining--;
                        }
                    }, 1000);
                }
            },
            destroy() {
                if (this.interval) {
                    clearInterval(this.interval);
                }
            },
            get formatted() {
                const m = Math.floor(this.remaining / 60);
                const s = this.remaining % 60;
                return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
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
>{{ sprintf('%02d:%02d', intdiv(max(0, $seconds), 60), max(0, $seconds) % 60) }}</span>
