{{--
    Trend chart — inline SVG, 12 points, no external chart lib.
    Expects $trend_12m = [{month, label, median, count}, ...].
--}}
@php
    $points = collect($trend_12m ?? [])->filter(fn ($p) => $p['median']);
@endphp

@if($points->count() >= 3)
<section class="arg-section">
    <h2>{{ __('argus.partials.trend.title') }}</h2>
    @php
        $vals  = $points->pluck('median')->all();
        $min   = min($vals);
        $max   = max($vals);
        $range = max(1, $max - $min);
        $W = 760; $H = 220; $P = 32; // padding
        $xs = fn ($i) => $P + ($i * (($W - 2 * $P) / max(1, count($trend_12m) - 1)));
        $ys = fn ($v) => $P + (($max - $v) / $range) * ($H - 2 * $P);
        $path = '';
        $area = '';
        foreach ($trend_12m as $i => $p) {
            if ($p['median'] === null) continue;
            $x = $xs($i); $y = $ys($p['median']);
            $path .= ($path === '' ? 'M' : ' L') . number_format($x, 1, '.', '') . ' ' . number_format($y, 1, '.', '');
        }
        // Area under the curve (first → path → bottom-right → bottom-left)
        $first = null; $last = null;
        foreach ($trend_12m as $i => $p) {
            if ($p['median'] === null) continue;
            if ($first === null) $first = $xs($i);
            $last = $xs($i);
        }
    @endphp
    <div class="arg-chart-wrap">
        <svg viewBox="0 0 {{ $W }} {{ $H }}" xmlns="http://www.w3.org/2000/svg" role="img"
             aria-label="{{ __('argus.partials.trend.aria_label') }}">
            <defs>
                <linearGradient id="argAreaGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%"  stop-color="#1459DD" stop-opacity=".25"/>
                    <stop offset="100%" stop-color="#1459DD" stop-opacity="0"/>
                </linearGradient>
            </defs>

            {{-- Grid --}}
            @for($g = 0; $g < 4; $g++)
                @php $gy = $P + $g * (($H - 2 * $P) / 3); @endphp
                <line x1="{{ $P }}" x2="{{ $W - $P }}" y1="{{ $gy }}" y2="{{ $gy }}"
                      stroke="#e2e8f0" stroke-width="1" stroke-dasharray="2 4"/>
            @endfor

            {{-- Area --}}
            @if($first !== null && $last !== null)
                <path d="{{ $path }} L{{ $last }} {{ $H - $P }} L{{ $first }} {{ $H - $P }} Z"
                      fill="url(#argAreaGrad)"/>
            @endif

            {{-- Line --}}
            <path d="{{ $path }}" stroke="#1459DD" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"/>

            {{-- Dots + x-labels --}}
            @foreach($trend_12m as $i => $p)
                @if($p['median'] !== null)
                    @php $x = $xs($i); $y = $ys($p['median']); @endphp
                    <circle cx="{{ number_format($x, 1, '.', '') }}" cy="{{ number_format($y, 1, '.', '') }}" r="3.5"
                            fill="#fff" stroke="#1459DD" stroke-width="2">
                        <title>{{ __('argus.partials.trend.tooltip', [
                            'label'  => $p['label'],
                            'median' => number_format($p['median'], 0, ',', ' '),
                            'count'  => $p['count'],
                        ]) }}</title>
                    </circle>
                @endif
                @if($i % 2 === 0)
                    <text x="{{ number_format($xs($i), 1, '.', '') }}" y="{{ $H - 8 }}"
                          text-anchor="middle" font-size="10" fill="#64748b" font-family="Inter, sans-serif">
                        {{ $p['label'] }}
                    </text>
                @endif
            @endforeach

            {{-- Y-axis labels (min / max) --}}
            <text x="{{ $P - 4 }}" y="{{ $P + 4 }}" text-anchor="end" font-size="10" fill="#64748b" font-family="Inter, sans-serif">
                {{ number_format($max, 0, ',', ' ') }}
            </text>
            <text x="{{ $P - 4 }}" y="{{ $H - $P + 4 }}" text-anchor="end" font-size="10" fill="#64748b" font-family="Inter, sans-serif">
                {{ number_format($min, 0, ',', ' ') }}
            </text>
        </svg>
    </div>
</section>

<style>
    .arg-chart-wrap { overflow-x:auto; }
    .arg-chart-wrap svg { width:100%; height:auto; min-width:360px; display:block; }
</style>
@endif
