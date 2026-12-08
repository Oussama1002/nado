{{--
    Options impact — median price difference WITH vs WITHOUT each option.
    Expects $options_impact = [{key, label, pct, with_count, without_count}, …].
--}}
@if(count($options_impact ?? []))
<section class="arg-section">
    <h2>{{ __('argus.partials.options.title') }}</h2>
    <p class="arg-section-sub">{{ __('argus.partials.options.sub') }}</p>
    <div class="arg-opt-list">
        @foreach($options_impact as $o)
            @php
                $positive = $o['pct'] >= 0;
                $barW = min(100, abs($o['pct']) * 4); // 4 = x-magnifier so a 15% impact is visible
            @endphp
            <div class="arg-opt-row">
                <div class="arg-opt-label">{{ $o['label'] }}
                    <span class="arg-opt-count">· {{ $o['with_count'] }} {{ __('argus.partials.options.with') }} / {{ $o['without_count'] }} {{ __('argus.partials.options.without') }}</span>
                </div>
                <div class="arg-opt-track">
                    <div class="arg-opt-bar {{ $positive ? 'is-pos' : 'is-neg' }}" style="width:{{ $barW }}%;"></div>
                </div>
                <div class="arg-opt-pct {{ $positive ? 'is-pos' : 'is-neg' }}">
                    {{ $positive ? '+' : '' }}{{ number_format($o['pct'], 1, ',', ' ') }} %
                </div>
            </div>
        @endforeach
    </div>
</section>

<style>
    .arg-opt-list { display:flex; flex-direction:column; gap:10px; }
    .arg-opt-row { display:grid; grid-template-columns:1fr 160px 72px; align-items:center; gap:10px; }
    .arg-opt-label { font-size:13px; font-weight:700; color:#0f172a; }
    .arg-opt-count { font-size:11px; color:#94a3b8; font-weight:500; }
    .arg-opt-track { height:8px; background:#f1f5f9; border-radius:999px; overflow:hidden; }
    .arg-opt-bar { height:100%; border-radius:999px; }
    .arg-opt-bar.is-pos { background:#1459DD; }
    .arg-opt-bar.is-neg { background:#ef4444; }
    .arg-opt-pct { font-size:13px; font-weight:800; text-align:right; font-variant-numeric:tabular-nums; }
    .arg-opt-pct.is-pos { color:#1459DD; }
    .arg-opt-pct.is-neg { color:#b91c1c; }
    @media (max-width: 640px) {
        .arg-opt-row { grid-template-columns:1fr 60px; }
        .arg-opt-track { display:none; }
    }
    html[dir="rtl"] .arg-opt-row { grid-template-columns:72px 160px 1fr; }
    html[dir="rtl"] .arg-opt-pct { text-align:left; }
</style>
@endif
