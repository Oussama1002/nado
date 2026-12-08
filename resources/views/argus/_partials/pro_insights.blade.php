{{--
    Pro insights tile — gated. Visible when either:
     - the viewer is an authenticated admin, OR
     - the viewer is an authenticated client with type=flotte&enchere (proxy for Pro Plus).

    Content is intentionally conservative in v1 — the full set listed in the
    spec (days-to-sell curve, competitor count, suggested buy price with
    resale_margin_pct) depends on columns we haven't verified end-to-end yet;
    what ships now is the number of active competitor sellers plus a rough
    suggested buy price computed from argus.price_band_pct.
--}}
@php
    $showPro = false;
    if (feature_on('argus.show_pro_insights')) {
        if (auth('admin')->check()) {
            $showPro = true;
        } elseif (auth('client')->check()) {
            $client  = auth('client')->user();
            $showPro = ($client->type ?? null) === 'flotte&enchere';
        }
    }

    $competitorCount = null;
    $suggestedBuy    = null;
    if ($showPro) {
        $mName = $model['name'];
        $bName = $brand['name'];
        $competitorCount = (int) \App\Models\Annonces::query()
            ->where('active', 1)
            ->where(function ($w) use ($bName) {
                $w->where('mark', $bName)->orWhere('mark', (string) $brand['id']);
            })
            ->where(function ($w) use ($mName) {
                $w->where('modele', $mName)->orWhere('modele', (string) $model['id']);
            })
            ->distinct('phone')
            ->count('phone');

        if (($headline['median'] ?? 0) > 0) {
            $bandPct = max(1, (int) settings('argus.price_band_pct', 8));
            // Suggest buying at 1 band-width below the median (conservative).
            $suggestedBuy = (int) round($headline['median'] * (1 - $bandPct / 100));
        }
    }
@endphp

@if($showPro)
<section class="arg-section arg-pro">
    <div class="arg-pro-badge">{{ __('argus.partials.pro.badge') }}</div>
    <h2>{{ __('argus.partials.pro.title') }}</h2>
    <p class="arg-section-sub">{{ __('argus.partials.pro.subtitle') }}</p>

    <div class="arg-pro-grid">
        <div class="arg-pro-stat">
            <div class="arg-pro-label">{{ __('argus.partials.pro.sellers_label') }}</div>
            <div class="arg-pro-val">{{ $competitorCount ?? '—' }}</div>
            <div class="arg-pro-hint">{{ __('argus.partials.pro.sellers_hint') }}</div>
        </div>
        <div class="arg-pro-stat">
            <div class="arg-pro-label">{{ __('argus.partials.pro.suggested_label') }}</div>
            <div class="arg-pro-val">{{ $suggestedBuy ? number_format($suggestedBuy, 0, ',', ' ') . ' ' . __('argus.partials.quick.currency') : '—' }}</div>
            <div class="arg-pro-hint">{{ __('argus.partials.pro.suggested_hint', ['pct' => settings('argus.price_band_pct', 8)]) }}</div>
        </div>
        <div class="arg-pro-stat">
            <div class="arg-pro-label">{{ __('argus.partials.pro.confidence_label') }}</div>
            <div class="arg-pro-val">{{ $confidence ?? '—' }}</div>
            <div class="arg-pro-hint">{{ __('argus.partials.pro.confidence_hint', ['count' => $headline['listings_count'] ?? 0]) }}</div>
        </div>
    </div>
</section>

<style>
    .arg-pro { position:relative; background:linear-gradient(135deg,#0f172a 0%,#1e293b 100%); color:#fff; border-color:transparent; }
    .arg-pro h2 { color:#fff; }
    .arg-pro .arg-section-sub { color:rgba(255,255,255,.7); }
    .arg-pro-badge { position:absolute; top:14px; right:14px; background:#FDD817; color:#0f172a; padding:3px 10px; border-radius:999px; font-size:10px; font-weight:900; letter-spacing:.12em; text-transform:uppercase; }
    .arg-pro-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(180px,1fr)); gap:12px; }
    .arg-pro-stat { background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.1); border-radius:12px; padding:14px; }
    .arg-pro-label { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; color:rgba(255,255,255,.6); }
    .arg-pro-val   { font-size:22px; font-weight:900; margin-top:4px; font-variant-numeric:tabular-nums; }
    .arg-pro-hint  { font-size:11px; color:rgba(255,255,255,.55); margin-top:4px; line-height:1.4; }
</style>
@endif
