@extends('layouts.app')

@section('title', __('argus.model.seo.title', ['brand' => $brand['name'], 'model' => $model['name']]))

@section('link')
    @php
        $priceLabel = ($headline['median'] ?? 0)
            ? number_format($headline['median'], 0, ',', ' ') . ' MAD'
            : __('argus.model.seo.price_pending');
    @endphp
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="fr" href="{{ url()->current() }}?lang=fr">
    <link rel="alternate" hreflang="ar" href="{{ url()->current() }}?lang=ar">
    <link rel="alternate" hreflang="x-default" href="{{ url()->current() }}">
    @if($is_thin_data ?? false)
        <meta name="robots" content="noindex,follow">
    @endif
    <meta name="description" content="{{ __('argus.model.seo.description', ['brand' => $brand['name'], 'model' => $model['name'], 'price' => $priceLabel]) }}">
    <meta property="og:title" content="{{ __('argus.model.seo.og_title', ['brand' => $brand['name'], 'model' => $model['name']]) }}">
    <meta property="og:description" content="{{ __('argus.model.seo.og_description') }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
@endsection

@section('content')
<style>
    .arg-wrap { max-width:1180px; margin:40px auto 60px; padding:0 20px; font-family:'Inter',sans-serif; color:#0f172a; box-sizing:border-box; }
    .arg-wrap * { box-sizing:border-box; }
    .arg-crumb { font-size:12px; color:#64748b; margin-bottom:12px; }
    .arg-crumb a { color:#1459DD; text-decoration:none; }
    .arg-hero { display:flex; gap:20px; align-items:flex-start; flex-wrap:wrap; justify-content:space-between; margin-bottom:28px; padding:22px; background:linear-gradient(135deg,#0f172a 0%,#1459DD 100%); border-radius:18px; color:#fff; }
    .arg-hero h1 { font-size:26px; font-weight:900; margin:0 0 6px; letter-spacing:-0.02em; }
    .arg-hero-sub { font-size:13px; color:rgba(255,255,255,.75); }
    .arg-hero-stat { text-align:right; }
    .arg-hero-median { font-size:34px; font-weight:900; letter-spacing:-0.02em; font-variant-numeric:tabular-nums; }
    .arg-hero-band  { font-size:13px; color:rgba(255,255,255,.80); margin-top:4px; }
    .arg-hero-count { font-size:12px; color:rgba(255,255,255,.70); margin-top:2px; }
    .arg-confidence { display:inline-block; font-size:10px; font-weight:800; letter-spacing:.1em; text-transform:uppercase; padding:3px 9px; border-radius:999px; margin-bottom:8px; }
    .arg-confidence.HIGH   { background:rgba(34,197,94,.18); color:#bbf7d0; }
    .arg-confidence.MEDIUM { background:rgba(253,216,23,.2); color:#FDD817; }
    .arg-confidence.LOW    { background:rgba(248,113,113,.18); color:#fecaca; }

    .arg-thin { padding:16px 18px; background:#fef3c7; border:1px solid #fde68a; color:#78350f; border-radius:12px; margin-bottom:22px; font-size:14px; }

    .arg-section { background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:22px; margin-bottom:18px; }
    .arg-section h2 { font-size:17px; font-weight:800; margin:0 0 14px; letter-spacing:-0.01em; }

    table.arg-table { width:100%; border-collapse:collapse; font-size:13px; font-variant-numeric:tabular-nums; }
    table.arg-table th, table.arg-table td { text-align:left; padding:10px 8px; border-bottom:1px solid #f1f5f9; }
    table.arg-table th { font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.06em; font-size:11px; }
    table.arg-table tr:last-child td { border-bottom:0; }
    table.arg-table .num { text-align:right; }

    .arg-listings { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:14px; }
    .arg-lcard { display:block; background:#fff; border:1px solid #e2e8f0; border-radius:14px; overflow:hidden; text-decoration:none; color:inherit; }
    .arg-lcard:hover { border-color:#cbd5e1; box-shadow:0 10px 24px -10px rgba(15,23,42,.12); text-decoration:none; color:inherit; }
    .arg-lcard-img { aspect-ratio:16/10; background:#f1f5f9; overflow:hidden; }
    .arg-lcard-img img { width:100%; height:100%; object-fit:cover; display:block; }
    .arg-lcard-body { padding:12px 14px; }
    .arg-lcard-title { font-size:14px; font-weight:800; margin:0 0 4px; }
    .arg-lcard-price { font-size:15px; font-weight:900; color:#1459DD; font-variant-numeric:tabular-nums; }
    .arg-lcard-meta  { font-size:11px; color:#64748b; margin-top:4px; }

    @media (max-width: 640px) {
        .arg-wrap { margin:20px auto 32px; padding:0 14px; }
        .arg-hero { padding:18px; flex-direction:column; gap:14px; }
        .arg-hero-stat { text-align:left; }
        .arg-hero h1 { font-size:20px; }
        .arg-hero-median { font-size:28px; }
        .arg-listings { grid-template-columns:repeat(2,1fr); gap:10px; }
        .arg-section { padding:16px; }
    }
</style>

<div class="arg-wrap">
    <div class="arg-crumb">
        <a href="{{ route('argus.index') }}">{{ __('argus.crumb.argus') }}</a>
        · <a href="{{ route('argus.brand', ['brand' => $brand['slug']]) }}">{{ $brand['name'] }}</a>
        · {{ $model['name'] }}
    </div>

    @if($is_thin_data)
        <div class="arg-thin">
            <strong>{{ __('argus.model.thin.prefix') }}</strong>
            {{ __('argus.model.thin.body', ['min' => settings('argus.min_listings_to_publish', 10)]) }}
        </div>
    @endif

    <section class="arg-hero">
        <div>
            <span class="arg-confidence {{ $confidence }}">{{ __('argus.model.confidence_label') }} {{ $confidence }}</span>
            <h1>{{ __('argus.model.hero.title', ['brand' => $brand['name'], 'model' => $model['name']]) }}</h1>
            <div class="arg-hero-sub">{{ __('argus.model.hero.subtitle') }}</div>
        </div>
        <div class="arg-hero-stat">
            @if($headline['median'])
                <div class="arg-hero-median">{{ number_format($headline['median'], 0, ',', ' ') }} <span style="font-size:14px; font-weight:700;">MAD</span></div>
                @if($headline['p25'] && $headline['p75'])
                    <div class="arg-hero-band">{{ __('argus.model.hero.range', ['min' => number_format($headline['p25'], 0, ',', ' '), 'max' => number_format($headline['p75'], 0, ',', ' ')]) }}</div>
                @endif
            @else
                <div class="arg-hero-median" style="font-size:18px;">{{ __('argus.model.hero.no_median') }}</div>
            @endif
            <div class="arg-hero-count">{{ __('argus.model.hero.count', [
                'count' => $headline['listings_count'],
                'km'    => $headline['km_median'] ? number_format($headline['km_median'], 0, ',', ' ') . ' km' : __('argus.model.hero.km_none'),
            ]) }}</div>
        </div>
    </section>

    @include('argus._partials.trend_chart')
    @include('argus._partials.quick_estimator')

    @if(count($by_year))
    <section class="arg-section">
        <h2>{{ __('argus.model.table.title') }}</h2>
        <div style="overflow-x:auto;">
            <table class="arg-table">
                <thead>
                    <tr>
                        <th>{{ __('argus.model.table.year') }}</th>
                        <th class="num">{{ __('argus.model.table.listings') }}</th>
                        <th class="num">{{ __('argus.model.table.median') }}</th>
                        <th class="num">{{ __('argus.model.table.range') }}</th>
                        <th class="num">{{ __('argus.model.table.km') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($by_year as $r)
                        <tr>
                            <td><strong>{{ $r['year'] }}</strong></td>
                            <td class="num">{{ $r['count'] }}</td>
                            <td class="num">{{ $r['median'] ? number_format($r['median'], 0, ',', ' ') . ' MAD' : '—' }}</td>
                            <td class="num">
                                @if($r['p25'] && $r['p75'])
                                    {{ number_format($r['p25'], 0, ',', ' ') }} – {{ number_format($r['p75'], 0, ',', ' ') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="num">{{ $r['km_median'] ? number_format($r['km_median'], 0, ',', ' ') . ' km' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif

    @include('argus._partials.ville_breakdown')
    @include('argus._partials.options_impact')
    @include('argus._partials.similar_models')
    @include('argus._partials.owner_reviews')
    @include('argus._partials.pro_insights')

    @if(count($live_listings))
    <section class="arg-section">
        <h2>{{ __('argus.model.listings_title') }}</h2>
        <div class="arg-listings">
            @foreach($live_listings as $ad)
                @php
                    $img = !empty($ad->images[0]) ? $ad->images[0] : optional($ad->media->first())->name;
                    $imgUrl = $img ? asset('storage/ads/'.$img) : null;
                    $slugUrl = route('achat.detail', [
                        'marque' => Str::slug($brand['name']),
                        'modele' => Str::slug($model['name']),
                        'id'     => $ad->id,
                    ]);
                @endphp
                <a href="{{ $slugUrl }}" class="arg-lcard">
                    <div class="arg-lcard-img">
                        @if($imgUrl)<img src="{{ $imgUrl }}" alt="{{ $brand['name'] }} {{ $model['name'] }}" loading="lazy">@endif
                    </div>
                    <div class="arg-lcard-body">
                        <h3 class="arg-lcard-title">{{ $brand['name'] }} {{ $model['name'] }}</h3>
                        <div class="arg-lcard-price">{{ number_format($ad->prix, 0, ',', ' ') }} MAD</div>
                        <div class="arg-lcard-meta">
                            {{ $ad->year ?? '—' }}
                            @if($ad->kilometrage) · {{ number_format($ad->kilometrage, 0, ',', ' ') }} km @endif
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
    @endif

    @include('argus._partials.faq')
    @include('argus._partials.jsonld_product')
</div>
@endsection
