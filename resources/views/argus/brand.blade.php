@extends('layouts.app')

@section('title', __('argus.brand.seo.title', ['brand' => $brand['name']]))

@section('link')
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="fr" href="{{ url()->current() }}?lang=fr">
    <link rel="alternate" hreflang="ar" href="{{ url()->current() }}?lang=ar">
    <meta name="description" content="{{ __('argus.brand.seo.description', ['brand' => $brand['name']]) }}">
@endsection

@section('content')
<style>
    .arg-wrap { max-width:1180px; margin:40px auto 60px; padding:0 20px; font-family:'Inter',sans-serif; color:#0f172a; box-sizing:border-box; }
    .arg-wrap * { box-sizing:border-box; }
    .arg-crumb { font-size:12px; color:#64748b; margin-bottom:12px; }
    .arg-crumb a { color:#1459DD; text-decoration:none; }
    .arg-brand-head { display:flex; align-items:center; gap:16px; margin-bottom:26px; }
    .arg-brand-logo { width:64px; height:64px; object-fit:contain; background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:8px; }
    .arg-brand-logo-ph { width:64px; height:64px; display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:800; color:#64748b; background:#f1f5f9; border:1px solid #e2e8f0; border-radius:12px; }
    .arg-brand-head h1 { font-size:28px; font-weight:900; margin:0; letter-spacing:-0.02em; }
    .arg-brand-head p  { margin:4px 0 0; color:#64748b; font-size:14px; }
    .arg-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:14px; }
    .arg-tile { display:block; background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:16px; text-decoration:none; color:inherit; }
    .arg-tile:hover { border-color:#cbd5e1; box-shadow:0 10px 24px -10px rgba(15,23,42,.12); text-decoration:none; color:inherit; }
    .arg-tile-model { font-size:17px; font-weight:800; margin:0 0 6px; }
    .arg-tile-median { font-size:17px; font-weight:900; color:#1459DD; font-variant-numeric:tabular-nums; }
    .arg-tile-meta { font-size:12px; color:#64748b; margin-top:4px; }
    .arg-empty { text-align:center; padding:60px 20px; color:#64748b; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:16px; }
    @media (max-width: 640px) {
        .arg-wrap { margin:20px auto 32px; padding:0 14px; }
        .arg-brand-head h1 { font-size:22px; }
        .arg-grid { grid-template-columns:1fr; }
    }
</style>

<div class="arg-wrap">
    <div class="arg-crumb">
        <a href="{{ route('argus.index') }}">{{ __('argus.crumb.argus') }}</a> · {{ $brand['name'] }}
    </div>

    <div class="arg-brand-head">
        @if(!empty($brand['logo']))
            <img src="{{ asset('storage/brands/'.$brand['logo']) }}" alt="{{ $brand['name'] }}" class="arg-brand-logo">
        @else
            <span class="arg-brand-logo-ph">{{ mb_strtoupper(mb_substr($brand['name'], 0, 1)) }}</span>
        @endif
        <div>
            <h1>{{ __('argus.brand.hero.title', ['brand' => $brand['name']]) }}</h1>
            <p>{{ __('argus.brand.hero.subtitle') }}</p>
        </div>
    </div>

    @if(count($models))
        <div class="arg-grid">
            @foreach($models as $m)
                <a class="arg-tile" href="{{ route('argus.model', ['brand' => $m['brand']['slug'], 'model' => $m['model']['slug']]) }}">
                    <h3 class="arg-tile-model">{{ $m['model']['name'] }}</h3>
                    @if($m['median'])
                        <div class="arg-tile-median">{{ number_format($m['median'], 0, ',', ' ') }} MAD</div>
                    @endif
                    <div class="arg-tile-meta">
                        {{ __('argus.brand.tile.listings', ['count' => $m['listings_count']]) }}
                        @if($m['km_median'])
                            · {{ __('argus.brand.tile.km_median', ['km' => number_format($m['km_median'], 0, ',', ' ')]) }}
                        @endif
                    </div>
                </a>
            @endforeach
        </div>
    @else
        <div class="arg-empty">
            <h3 style="margin:0 0 6px;">{{ __('argus.brand.empty.title') }}</h3>
            <p style="margin:0;">{{ __('argus.brand.empty.body', ['brand' => $brand['name']]) }}</p>
        </div>
    @endif
</div>
@endsection
