@extends('layouts.app')

@php
    $isAr = app()->getLocale() === 'ar';
@endphp

@section('title', $isAr ? 'مقارنة الأسعار — Argus Nado' : "Comparer les prix — Argus Nado")

@section('link')
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="alternate" hreflang="fr" href="{{ url()->current() }}?lang=fr">
    <link rel="alternate" hreflang="ar" href="{{ url()->current() }}?lang=ar">
    <meta name="description" content="{{ $isAr ? 'قارن بين موديلي سيارات: السعر الوسيط، عدد الإعلانات والكيلومتراج الوسيط.' : "Comparez deux modèles côte à côte : prix médian, nombre d'annonces et kilométrage médian." }}">
    <meta name="robots" content="noindex,follow">
@endsection

@section('content')
<style>
    .arg-cmp-wrap { max-width:1100px; margin:40px auto 60px; padding:0 20px; font-family:'Inter',sans-serif; color:#0f172a; box-sizing:border-box; }
    .arg-cmp-wrap * { box-sizing:border-box; }
    .arg-cmp-head { text-align:center; margin-bottom:28px; }
    .arg-cmp-eyebrow { display:inline-block; font-size:11px; font-weight:800; letter-spacing:.14em; text-transform:uppercase; color:#1459DD; background:#dbeafe; padding:5px 12px; border-radius:999px; margin-bottom:12px; }
    .arg-cmp-head h1 { font-size:30px; font-weight:900; margin:0 0 8px; letter-spacing:-0.02em; }
    .arg-cmp-head p  { font-size:15px; color:#475569; max-width:620px; margin:0 auto; line-height:1.5; }

    .arg-cmp-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:24px; }
    .arg-cmp-col { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:18px; min-height:280px; display:flex; flex-direction:column; }
    .arg-cmp-col h3 { font-size:14px; font-weight:800; color:#0f172a; margin:0 0 12px; letter-spacing:-0.01em; }

    .arg-cmp-select { display:flex; flex-direction:column; gap:8px; margin-bottom:12px; }
    .arg-cmp-select select { width:100%; padding:10px 12px; border:1px solid #e2e8f0; border-radius:10px; background:#f8fafc; font:inherit; color:#0f172a; }
    .arg-cmp-apply { align-self:flex-start; background:#1459DD; color:#fff; border:none; padding:10px 18px; border-radius:10px; font-weight:700; cursor:pointer; margin-top:8px; }
    .arg-cmp-apply:hover { background:#0f47b3; }

    .arg-cmp-card { flex:1; display:flex; flex-direction:column; justify-content:space-between; }
    .arg-cmp-model { font-size:19px; font-weight:900; margin:0; }
    .arg-cmp-brand { font-size:11px; font-weight:700; text-transform:uppercase; color:#94a3b8; letter-spacing:.06em; margin:0 0 10px; }
    .arg-cmp-stats { margin-top:14px; display:grid; grid-template-columns:1fr 1fr; gap:10px; }
    .arg-cmp-stat { background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:10px 12px; }
    .arg-cmp-stat .lab { font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.06em; }
    .arg-cmp-stat .val { font-size:16px; font-weight:900; color:#0f172a; font-variant-numeric:tabular-nums; margin-top:3px; }
    .arg-cmp-stat .val.price { color:#1459DD; }
    .arg-cmp-link { margin-top:14px; display:inline-block; font-size:13px; font-weight:700; color:#1459DD; text-decoration:none; }
    .arg-cmp-link:hover { text-decoration:underline; }

    .arg-cmp-empty { color:#94a3b8; font-size:14px; text-align:center; padding:30px 10px; border:1px dashed #cbd5e1; border-radius:10px; }

    .arg-cmp-winner { margin-top:28px; padding:16px 18px; background:#f0f9ff; border:1px solid #bae6fd; border-radius:12px; font-size:14px; color:#0c4a6e; }
    .arg-cmp-winner strong { font-weight:800; }

    @media (max-width: 720px) {
        .arg-cmp-wrap { margin:20px auto 32px; padding:0 14px; }
        .arg-cmp-head h1 { font-size:22px; }
        .arg-cmp-grid { grid-template-columns:1fr; }
        .arg-cmp-stats { grid-template-columns:1fr; }
    }
    html[dir="rtl"] .arg-cmp-brand { letter-spacing:0; }
</style>

<div class="arg-cmp-wrap">
    <div class="arg-cmp-head">
        <span class="arg-cmp-eyebrow">Argus Nado</span>
        <h1>{{ $isAr ? 'مقارنة موديلين' : 'Comparez deux modèles' }}</h1>
        <p>{{ $isAr ? 'اختر موديلين لعرض السعر الوسيط وعدد الإعلانات والكيلومتراج الوسيط جنبًا إلى جنب.' : "Sélectionnez deux modèles pour comparer prix médian, nombre d'annonces et kilométrage médian." }}</p>
    </div>

    <form method="GET" action="{{ route('argus.compare') }}">
        <div class="arg-cmp-grid">
            @foreach(['a','b'] as $slot)
                <div class="arg-cmp-col">
                    <div class="arg-cmp-select">
                        <label for="arg-cmp-{{ $slot }}" style="font-size:12px;font-weight:700;color:#64748b;">
                            {{ $isAr ? ($slot === 'a' ? 'الموديل الأول' : 'الموديل الثاني') : ($slot === 'a' ? 'Premier modèle' : 'Second modèle') }}
                        </label>
                        <select name="{{ $slot }}" id="arg-cmp-{{ $slot }}">
                            <option value="">{{ $isAr ? '— اختر موديلًا —' : '— choisir un modèle —' }}</option>
                            @foreach($topModels as $m)
                                @php $val = $m['brand_slug'].'/'.$m['model_slug']; @endphp
                                <option value="{{ $val }}" @selected(($picks[$slot]['brand_slug'] ?? null).'/'.($picks[$slot]['model_slug'] ?? null) === $val)>
                                    {{ $m['brand_name'] }} {{ $m['model_name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if(!empty($picks[$slot]) && !empty($summary[$slot]))
                        @php $s = $summary[$slot]; @endphp
                        <div class="arg-cmp-card">
                            <div>
                                <p class="arg-cmp-brand">{{ $picks[$slot]['brand_name'] }}</p>
                                <p class="arg-cmp-model">{{ $picks[$slot]['model_name'] }}</p>
                                <div class="arg-cmp-stats">
                                    <div class="arg-cmp-stat">
                                        <div class="lab">{{ $isAr ? 'السعر الوسيط' : 'Prix médian' }}</div>
                                        <div class="val price">{{ $s['median'] ? number_format($s['median'], 0, ',', ' ') . ' MAD' : '—' }}</div>
                                    </div>
                                    <div class="arg-cmp-stat">
                                        <div class="lab">{{ $isAr ? 'عدد الإعلانات' : 'Annonces' }}</div>
                                        <div class="val">{{ $s['listings_count'] ?? 0 }}</div>
                                    </div>
                                    <div class="arg-cmp-stat">
                                        <div class="lab">{{ $isAr ? 'الكيلومتراج الوسيط' : 'Km médian' }}</div>
                                        <div class="val">{{ !empty($s['km_median']) ? number_format($s['km_median'], 0, ',', ' ') . ' km' : '—' }}</div>
                                    </div>
                                </div>
                            </div>
                            <a class="arg-cmp-link" href="{{ route('argus.model', ['brand' => $picks[$slot]['brand_slug'], 'model' => $picks[$slot]['model_slug']]) }}">
                                {{ $isAr ? 'عرض صفحة الموديل ←' : 'Voir la page du modèle →' }}
                            </a>
                        </div>
                    @else
                        <div class="arg-cmp-empty">{{ $isAr ? 'لم يُختر بعد' : 'Aucune sélection' }}</div>
                    @endif
                </div>
            @endforeach
        </div>

        <div style="text-align:center;margin-top:18px;">
            <button type="submit" class="arg-cmp-apply">{{ $isAr ? 'قارن' : 'Comparer' }}</button>
        </div>
    </form>

    @php
        $ma = $summary['a']['median'] ?? null;
        $mb = $summary['b']['median'] ?? null;
    @endphp
    @if($ma && $mb)
        @php
            $diff = abs($ma - $mb);
            $cheaper = $ma < $mb ? 'a' : 'b';
            $cheaperName = ($picks[$cheaper]['brand_name'] ?? '') . ' ' . ($picks[$cheaper]['model_name'] ?? '');
            $pct = $ma > 0 && $mb > 0 ? round($diff / max($ma, $mb) * 100) : 0;
        @endphp
        <div class="arg-cmp-winner">
            @if($isAr)
                <strong>{{ $cheaperName }}</strong> أرخص بـ <strong>{{ number_format($diff, 0, ',', ' ') }} درهم</strong> ({{ $pct }}%) على أساس السعر الوسيط.
            @else
                <strong>{{ $cheaperName }}</strong> est en médiane plus abordable de <strong>{{ number_format($diff, 0, ',', ' ') }} MAD</strong> ({{ $pct }}%).
            @endif
        </div>
    @endif
</div>
@endsection
