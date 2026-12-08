{{--
    Price delta by city vs national median.
    Expects $by_ville = [{city, count, median, delta_pct}, …].
--}}
@if(count($by_ville ?? []))
<section class="arg-section">
    <h2>{{ __('argus.partials.ville.title') }}</h2>
    <p class="arg-section-sub">{{ __('argus.partials.ville.subtitle') }}</p>
    <div class="arg-city-grid">
        @foreach($by_ville as $c)
            @php
                $positive = ($c['delta_pct'] ?? 0) > 0;
                $neutral  = abs($c['delta_pct'] ?? 0) < 1.5;
            @endphp
            <div class="arg-city-tile {{ $neutral ? 'is-neutral' : ($positive ? 'is-higher' : 'is-lower') }}">
                <div class="arg-city-name">{{ $c['city'] }}</div>
                <div class="arg-city-median">{{ number_format($c['median'], 0, ',', ' ') }} {{ __('argus.partials.quick.currency') }}</div>
                <div class="arg-city-delta">
                    @if($c['delta_pct'] !== null)
                        {{ $positive ? '+' : '' }}{{ number_format($c['delta_pct'], 1, ',', ' ') }} %
                    @endif
                    <span class="arg-city-count">{{ __('argus.partials.ville.count', ['count' => $c['count']]) }}</span>
                </div>
            </div>
        @endforeach
    </div>
</section>

<style>
    .arg-section-sub { margin:-6px 0 14px; color:#64748b; font-size:13px; }
    .arg-city-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(180px,1fr)); gap:10px; }
    .arg-city-tile { padding:12px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; }
    .arg-city-tile.is-higher { background:#fef2f2; border-color:#fecaca; }
    .arg-city-tile.is-lower  { background:#ecfdf5; border-color:#a7f3d0; }
    .arg-city-tile.is-neutral{ background:#f8fafc; border-color:#e2e8f0; }
    .arg-city-name   { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:#64748b; }
    .arg-city-median { font-size:17px; font-weight:900; margin-top:4px; font-variant-numeric:tabular-nums; color:#0f172a; }
    .arg-city-delta  { font-size:12px; margin-top:2px; font-weight:700; }
    .arg-city-tile.is-higher .arg-city-delta { color:#b91c1c; }
    .arg-city-tile.is-lower  .arg-city-delta { color:#047857; }
    .arg-city-tile.is-neutral .arg-city-delta { color:#475569; }
    .arg-city-count  { font-weight:500; color:#94a3b8; margin-left:4px; }
</style>
@endif
