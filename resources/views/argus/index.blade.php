@extends('layouts.app')

@section('title', 'Prix voitures d\'occasion au Maroc — Argus Nado')

@section('link')
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="fr" href="{{ url()->current() }}?lang=fr">
    <link rel="alternate" hreflang="ar" href="{{ url()->current() }}?lang=ar">
    <meta name="description" content="Combien vaut une voiture d'occasion au Maroc ? Prix médians, tendances et comparables basés sur les annonces NADO actives.">
@endsection

@section('content')
<style>
    .arg-wrap { max-width:1180px; margin:40px auto 60px; padding:0 20px; font-family:'Inter',sans-serif; color:#0f172a; box-sizing:border-box; }
    .arg-wrap * { box-sizing:border-box; }
    .arg-hero { text-align:center; margin-bottom:36px; }
    .arg-eyebrow { display:inline-block; font-size:11px; font-weight:800; letter-spacing:.14em; text-transform:uppercase; color:#1459DD; background:#dbeafe; padding:5px 12px; border-radius:999px; margin-bottom:12px; }
    .arg-hero h1 { font-size:34px; font-weight:900; margin:0 0 10px; letter-spacing:-0.02em; }
    .arg-hero p  { font-size:16px; color:#475569; max-width:720px; margin:0 auto; line-height:1.5; }
    .arg-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:14px; }
    .arg-tile { display:block; background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:16px; text-decoration:none; color:inherit; transition:transform .15s, box-shadow .15s, border-color .15s; }
    .arg-tile:hover { transform:translateY(-2px); box-shadow:0 12px 28px -10px rgba(15,23,42,.14); border-color:#cbd5e1; text-decoration:none; color:inherit; }
    .arg-tile-top { display:flex; align-items:center; gap:10px; margin-bottom:10px; }
    .arg-tile-logo { width:40px; height:40px; object-fit:contain; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:4px; }
    .arg-tile-logo-ph { width:40px; height:40px; display:flex; align-items:center; justify-content:center; font-weight:800; color:#64748b; background:#f1f5f9; border:1px solid #e2e8f0; border-radius:8px; }
    .arg-tile-brand { font-size:11px; font-weight:700; text-transform:uppercase; color:#94a3b8; letter-spacing:.06em; }
    .arg-tile-model { font-size:17px; font-weight:800; margin:0; }
    .arg-tile-meta { font-size:12px; color:#64748b; margin-top:6px; }
    .arg-tile-median { font-size:16px; font-weight:900; color:#1459DD; margin-top:8px; font-variant-numeric:tabular-nums; }
    .arg-empty { text-align:center; padding:60px 20px; color:#64748b; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:16px; }
    @media (max-width: 640px) {
        .arg-wrap { margin:20px auto 32px; padding:0 14px; }
        .arg-hero h1 { font-size:24px; }
        .arg-hero p  { font-size:14px; }
        .arg-grid { grid-template-columns:repeat(2, 1fr); gap:10px; }
        .arg-tile { padding:12px; border-radius:12px; }
        .arg-tile-logo, .arg-tile-logo-ph { width:34px; height:34px; }
        .arg-tile-model { font-size:14px; }
    }
</style>

<div class="arg-wrap">
    <div class="arg-hero">
        <span class="arg-eyebrow">Argus Nado</span>
        <h1>Combien vaut une voiture d'occasion au Maroc ?</h1>
        <p>Prix médians, tendances et comparables basés sur des milliers d'annonces NADO actives.
           Choisissez le modèle qui vous intéresse.</p>
    </div>

    @if(count($topModels))
        <div class="arg-grid">
            @foreach($topModels as $m)
                <a class="arg-tile" href="{{ route('argus.model', ['brand' => $m['brand_slug'], 'model' => $m['model_slug']]) }}">
                    <div class="arg-tile-top">
                        @if(!empty($m['brand_logo']))
                            <img src="{{ asset('storage/brands/'.$m['brand_logo']) }}" alt="{{ $m['brand_name'] }}" class="arg-tile-logo" loading="lazy">
                        @else
                            <span class="arg-tile-logo-ph">{{ mb_strtoupper(mb_substr($m['brand_name'], 0, 1)) }}</span>
                        @endif
                        <div>
                            <div class="arg-tile-brand">{{ $m['brand_name'] }}</div>
                            <h3 class="arg-tile-model">{{ $m['model_name'] }}</h3>
                        </div>
                    </div>
                    <div class="arg-tile-meta">{{ $m['listings_count'] }} annonces actives</div>
                </a>
            @endforeach
        </div>
    @else
        <div class="arg-empty">
            <h3 style="margin:0 0 6px;">Pas encore de données</h3>
            <p style="margin:0;">Revenez quand quelques annonces auront été publiées.</p>
        </div>
    @endif
</div>
@endsection
