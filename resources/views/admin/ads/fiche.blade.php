@extends('admin.layouts.app')

@section('title', 'Fiche véhicule | nado.ma')

@section('content')
<div id="main-content">
    <div class="page-heading">
        <h3>
            Fiche véhicule
            <small class="text-muted" style="font-size:14px;">#{{ $ad->id }}</small>
        </h3>
    </div>

    <style>
        .veh-wrap { display:flex; flex-direction:column; gap:16px; }
        .veh-card { background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:18px; }
        .veh-header { display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:12px; }
        .veh-title { font-size:22px; font-weight:700; color:#0f172a; margin:0; }
        .veh-sub { color:#64748b; font-size:14px; margin-top:4px; }
        .veh-sub .dot { color:#cbd5e1; padding:0 8px; }
        .badge-type { background:#eef2ff; color:#4338ca; padding:4px 10px; border-radius:6px; font-size:12px; font-weight:600; }
        .status-row { margin-top:14px; display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
        .status-pill { padding:6px 14px; border-radius:999px; font-weight:600; font-size:13px; }
        .status-active  { background:#dcfce7; color:#166534; }
        .status-pending { background:#fef9c3; color:#854d0e; }
        .status-sold    { background:#e0e7ff; color:#3730a3; }
        .status-inactive{ background:#f1f5f9; color:#475569; }
        .kpi-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px,1fr)); gap:10px; margin-top:16px; }
        .kpi { background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px; }
        .kpi .l { color:#64748b; font-size:12px; text-transform:uppercase; letter-spacing:.3px; }
        .kpi .v { color:#0f172a; font-weight:700; font-size:18px; margin-top:4px; }
        .kpi.plus .v { color:#166534; }
        .kpi.minus .v { color:#b91c1c; }
        .veh-section-title { font-size:15px; font-weight:700; color:#0f172a; margin:0 0 12px; border-bottom:1px solid #e5e7eb; padding-bottom:8px; }
        .veh-section-title i { color:#64748b; margin-right:6px; }
        .details-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px,1fr)); gap:14px; }
        .details-grid .cell .l { color:#64748b; font-size:12px; }
        .details-grid .cell .v { color:#0f172a; font-weight:600; font-size:14px; margin-top:2px; }
        .people-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(240px,1fr)); gap:14px; }
        .person-box { background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px; }
        .person-box .role { color:#64748b; font-size:12px; text-transform:uppercase; letter-spacing:.3px; }
        .person-box .name { color:#0f172a; font-weight:700; font-size:15px; margin-top:2px; }
        .person-box .ph { color:#334155; font-size:13px; margin-top:4px; }
        .pv-row { padding:14px; border:1px solid #e5e7eb; border-radius:8px; margin-bottom:10px; background:#fafafa; }
        .pv-row-head { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; }
        .pv-row-title { font-weight:600; color:#0f172a; }
        .pv-anom-badge { background:#fee2e2; color:#b91c1c; padding:3px 9px; border-radius:999px; font-size:12px; font-weight:600; }
        .pv-ok-badge   { background:#dcfce7; color:#166534; padding:3px 9px; border-radius:999px; font-size:12px; font-weight:600; }
        .cat-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px,1fr)); gap:8px; margin-top:12px; }
        .cat-chip { padding:8px 10px; border-radius:6px; background:#fff; border:1px solid #e5e7eb; font-size:13px; }
        .cat-chip.ok  { border-left:3px solid #22c55e; }
        .cat-chip.ano { border-left:3px solid #ef4444; }
        .veh-photos { display:flex; gap:8px; flex-wrap:wrap; margin-top:10px; }
        .veh-photos a img { width:84px; height:84px; object-fit:cover; border-radius:6px; border:1px solid #e5e7eb; }
        .empty { color:#94a3b8; font-style:italic; padding:16px; text-align:center; }
        .btn-back { color:#64748b; }
        .btn-back:hover { color:#0f172a; }
        .tab-nav { display:flex; gap:6px; margin-bottom:6px; border-bottom:1px solid #e5e7eb; padding-bottom:0; flex-wrap:wrap; }
        .tab-nav a { padding:10px 14px; border-radius:6px 6px 0 0; color:#64748b; text-decoration:none; font-weight:500; font-size:14px; }
        .tab-nav a.active { background:#fff; color:#1459DD; border:1px solid #e5e7eb; border-bottom-color:#fff; margin-bottom:-1px; }
    </style>

    <div class="page-content">
        <section class="section">

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            {{-- Barre d'onglets --}}
            <div class="tab-nav">
                <a href="{{ route('admin.annonces.showAnnonce', $ad->id) }}">
                    <i class="bi bi-eye"></i> Aperçu annonce
                </a>
                <a href="{{ route('admin.annonces.edit', $ad->id) }}">
                    <i class="bi bi-pencil"></i> Éditer
                </a>
                <a href="{{ route('admin.annonces.fiche', $ad->id) }}" class="active">
                    <i class="bi bi-clipboard2-check"></i> Fiche véhicule
                </a>
            </div>

            <div class="veh-wrap">

                {{-- Header véhicule --}}
                <div class="veh-card">
                    <div class="veh-header">
                        <div>
                            <h2 class="veh-title">
                                {{ optional($ad->brand)->name ?? $ad->mark }}
                                {{ optional($ad->modeleRelation)->name ?? $ad->modele }}
                            </h2>
                            <div class="veh-sub">
                                {{ $ad->year ?? '—' }}
                                <span class="dot">·</span>
                                {{ $ad->km ? number_format($ad->km, 0, ',', ' ') . ' km' : '— km' }}
                                <span class="dot">·</span>
                                {{ $ad->matricule ?? '—' }}
                            </div>
                        </div>
                        <div style="display:flex; gap:8px; align-items:center;">
                            @php $type = strtolower((string) ($ad->type ?? '')); @endphp
                            @if ($type)
                                <span class="badge-type">{{ ucfirst($ad->type) }}</span>
                            @endif
                            <a href="{{ route('admin.annonces.index') }}" class="btn btn-sm btn-outline-secondary btn-back">
                                <i class="bi bi-arrow-left"></i> Retour
                            </a>
                        </div>
                    </div>

                    <div class="status-row">
                        <span style="color:#64748b; font-size:13px;">Statut :</span>
                        @if ($ad->active)
                            <span class="status-pill status-active">Actif</span>
                        @else
                            <span class="status-pill status-inactive">Inactif</span>
                        @endif
                        @if ($ad->verified)
                            <span class="status-pill status-sold">Vérifié</span>
                        @endif
                    </div>

                    {{-- KPI financiers (placeholders — remplis par la future Phase 2 DMS) --}}
                    <div class="kpi-grid">
                        <div class="kpi">
                            <div class="l">Prix demandé</div>
                            <div class="v">{{ $ad->prix ? number_format($ad->prix, 0, ',', ' ') . ' MAD' : '—' }}</div>
                        </div>
                        <div class="kpi">
                            <div class="l">Prix d'achat</div>
                            <div class="v" style="color:#94a3b8;">— MAD</div>
                        </div>
                        <div class="kpi">
                            <div class="l">Dépenses</div>
                            <div class="v" style="color:#94a3b8;">0 MAD</div>
                        </div>
                        <div class="kpi plus">
                            <div class="l">Bénéfice réel</div>
                            <div class="v" style="color:#94a3b8;">— MAD</div>
                        </div>
                    </div>
                </div>

                {{-- Détails véhicule --}}
                <div class="veh-card">
                    <h3 class="veh-section-title"><i class="bi bi-info-circle"></i> Détails</h3>
                    <div class="details-grid">
                        <div class="cell"><div class="l">Carburant</div><div class="v">{{ $ad->carburant ?? '—' }}</div></div>
                        <div class="cell"><div class="l">Boîte</div><div class="v">{{ $ad->box ?? '—' }}</div></div>
                        <div class="cell"><div class="l">Couleur</div><div class="v">{{ $ad->color ?? '—' }}</div></div>
                        <div class="cell"><div class="l">Carrosserie</div><div class="v">{{ $ad->bodywork ?? '—' }}</div></div>
                        <div class="cell"><div class="l">Puissance (CV)</div><div class="v">{{ $ad->cv ?? '—' }}</div></div>
                        <div class="cell"><div class="l">Portes</div><div class="v">{{ $ad->nb_Door ?? '—' }}</div></div>
                        <div class="cell"><div class="l">Origine</div><div class="v">{{ $ad->origine ?? '—' }}</div></div>
                        <div class="cell"><div class="l">Première main</div><div class="v">{{ $ad->premiere_main ? 'Oui' : 'Non' }}</div></div>
                        <div class="cell"><div class="l">Ville</div><div class="v">{{ $ad->city ?? '—' }}</div></div>
                        <div class="cell"><div class="l">VIN</div><div class="v" style="font-family:monospace; font-size:12px;">{{ $ad->vin ?? '—' }}</div></div>
                        <div class="cell"><div class="l">État</div><div class="v">{{ $ad->etat ?? '—' }}</div></div>
                        <div class="cell"><div class="l">Entrée en stock</div><div class="v">{{ optional($ad->created_at)->format('d/m/Y') ?? '—' }}</div></div>
                    </div>
                </div>

                {{-- Vendeur / Acheteur --}}
                <div class="veh-card">
                    <h3 class="veh-section-title"><i class="bi bi-people"></i> Vendeur / Acheteur</h3>
                    <div class="people-grid">
                        <div class="person-box">
                            <div class="role">Vendeur</div>
                            <div class="name">
                                @php
                                    $client = $ad->client ?? null;
                                    $sellerName = $client
                                        ? trim(($client->firstName ?? '') . ' ' . ($client->lastName ?? '')) ?: $client->name ?? ($client->email ?? '—')
                                        : ($ad->titre ?? 'Non renseigné');
                                @endphp
                                {{ $sellerName ?: 'Non renseigné' }}
                            </div>
                            @if (!empty($ad->phone) || ($client && !empty($client->phone)))
                                <div class="ph"><i class="bi bi-telephone"></i> {{ $ad->phone ?? $client->phone }}</div>
                            @endif
                        </div>
                        <div class="person-box">
                            <div class="role">Acheteur</div>
                            <div class="name" style="color:#94a3b8;">À renseigner après la vente</div>
                        </div>
                    </div>
                </div>

                {{-- PV de réception --}}
                <div class="veh-card">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:8px;">
                        <h3 class="veh-section-title" style="border:none; margin:0; padding:0;">
                            <i class="bi bi-clipboard2-check"></i> PV de réception
                            <span style="color:#64748b; font-size:13px; font-weight:400;">({{ $inspections->count() }})</span>
                        </h3>
                        <a href="{{ route('admin.annonces.fiche.pv.create', $ad->id) }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus-circle"></i> Nouveau PV
                        </a>
                    </div>

                    @forelse ($inspections as $pv)
                        <div class="pv-row">
                            <div class="pv-row-head">
                                <div>
                                    <div class="pv-row-title">
                                        PV du {{ optional($pv->inspected_at)->format('d M Y H:i') ?? $pv->created_at->format('d M Y H:i') }}
                                    </div>
                                    <div style="color:#64748b; font-size:13px; margin-top:2px;">
                                        Inspecteur : <strong>{{ $pv->inspector_name ?? '—' }}</strong>
                                    </div>
                                </div>
                                <div style="display:flex; gap:8px; align-items:center;">
                                    @if ($pv->anomalies_count > 0)
                                        <span class="pv-anom-badge">{{ $pv->anomalies_count }} anomalie{{ $pv->anomalies_count > 1 ? 's' : '' }}</span>
                                    @else
                                        <span class="pv-ok-badge">Tout OK</span>
                                    @endif
                                    <form action="{{ route('admin.annonces.fiche.pv.destroy', [$ad->id, $pv->id]) }}" method="POST" onsubmit="return confirm('Supprimer ce PV ?');" style="margin:0;">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </div>

                            @php $cats = $pv->categories ?? []; @endphp
                            <div class="cat-grid">
                                @foreach (\App\Models\VehicleInspection::CATEGORIES as $key => $meta)
                                    @php $c = $cats[$key] ?? ['status' => 'ok', 'notes' => null, 'photos' => []]; @endphp
                                    <div class="cat-chip {{ ($c['status'] ?? 'ok') === 'anomalie' ? 'ano' : 'ok' }}">
                                        <div style="display:flex; justify-content:space-between; align-items:center;">
                                            <span>{{ $meta['icon'] }} {{ $meta['label'] }}</span>
                                            <strong style="color:{{ ($c['status'] ?? 'ok') === 'anomalie' ? '#b91c1c' : '#166534' }}; font-size:12px;">
                                                {{ ($c['status'] ?? 'ok') === 'anomalie' ? 'Anomalie' : 'OK' }}
                                            </strong>
                                        </div>
                                        @if (!empty($c['notes']))
                                            <div style="color:#475569; font-size:12px; margin-top:4px;">{{ $c['notes'] }}</div>
                                        @endif
                                        @if (!empty($c['photos']))
                                            <div class="veh-photos" style="margin-top:6px;">
                                                @foreach ($c['photos'] as $p)
                                                    <a href="{{ asset('storage/' . $p) }}" target="_blank"><img src="{{ asset('storage/' . $p) }}" alt=""></a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            @if (!empty($pv->notes_general))
                                <div style="margin-top:12px; color:#334155; font-size:13px;">
                                    <strong>Notes :</strong> {{ $pv->notes_general }}
                                </div>
                            @endif

                            @if (!empty($pv->photos_generales))
                                <div style="margin-top:12px;">
                                    <strong style="font-size:13px; color:#334155;">Photos générales :</strong>
                                    <div class="veh-photos">
                                        @foreach ($pv->photos_generales as $p)
                                            <a href="{{ asset('storage/' . $p) }}" target="_blank"><img src="{{ asset('storage/' . $p) }}" alt=""></a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="empty">Aucun PV de réception enregistré pour ce véhicule.</div>
                    @endforelse
                </div>

                {{-- Dépenses (placeholder Phase 3) --}}
                <div class="veh-card">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                        <h3 class="veh-section-title" style="border:none; margin:0; padding:0;">
                            <i class="bi bi-cash-stack"></i> Dépenses
                        </h3>
                        <button class="btn btn-sm btn-outline-primary" disabled title="À venir — Phase 3">
                            <i class="bi bi-plus-circle"></i> Ajouter
                        </button>
                    </div>
                    <div class="empty">Module dépenses à venir.</div>
                </div>

                {{-- Documents (placeholder Phase 4) --}}
                <div class="veh-card">
                    <h3 class="veh-section-title"><i class="bi bi-file-earmark-text"></i> Documents & Facturation</h3>
                    <div class="empty">Module facturation à venir : Facture Proforma, Facture, Bon de Réservation, Bon de Livraison.</div>
                </div>

            </div>
        </section>
    </div>
</div>
@endsection
