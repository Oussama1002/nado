@extends('admin.layouts.app')

@section('title', 'Fiche véhicule | nado.ma')

@section('content')
<div id="main-content">
    <div class="page-heading">
        <h3>Fiche véhicule <small class="text-muted" style="font-size:14px;">#{{ $ad->id }}</small></h3>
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
        .status-en_stock{ background:#f1f5f9; color:#475569; }
        .status-reserve { background:#fef9c3; color:#854d0e; }
        .status-vendu   { background:#dcfce7; color:#166534; }
        .kpi-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px,1fr)); gap:10px; margin-top:16px; }
        .kpi { background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 14px; }
        .kpi .l { color:#64748b; font-size:12px; text-transform:uppercase; letter-spacing:.3px; }
        .kpi .v { color:#0f172a; font-weight:700; font-size:18px; margin-top:4px; }
        .kpi.plus .v  { color:#166534; }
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
        .form-row { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:12px; }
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
        .expenses-table { width:100%; border-collapse:collapse; }
        .expenses-table th, .expenses-table td { padding:10px; text-align:left; border-bottom:1px solid #f1f5f9; font-size:13px; }
        .expenses-table th { color:#64748b; text-transform:uppercase; font-size:11px; letter-spacing:.3px; }
        .expenses-table tfoot td { font-weight:700; color:#0f172a; border-top:2px solid #e5e7eb; border-bottom:none; }
        .doc-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px,1fr)); gap:12px; }
        .doc-card { border:1px solid #e5e7eb; border-radius:8px; padding:14px; background:#f8fafc; }
        .doc-card .doc-t { font-weight:700; color:#0f172a; font-size:14px; }
        .doc-card .doc-d { color:#64748b; font-size:12px; margin-top:4px; }
        .doc-card a { margin-top:10px; display:inline-block; }
        .empty { color:#94a3b8; font-style:italic; padding:16px; text-align:center; }
        .tab-nav { display:flex; gap:6px; margin-bottom:6px; border-bottom:1px solid #e5e7eb; padding-bottom:0; flex-wrap:wrap; }
        .tab-nav a { padding:10px 14px; border-radius:6px 6px 0 0; color:#64748b; text-decoration:none; font-weight:500; font-size:14px; }
        .tab-nav a.active { background:#fff; color:#1459DD; border:1px solid #e5e7eb; border-bottom-color:#fff; margin-bottom:-1px; }
        details.inline-form summary { cursor:pointer; color:#1459DD; font-weight:600; font-size:13px; padding:4px 0; list-style:none; }
        details.inline-form summary::-webkit-details-marker { display:none; }
        details.inline-form[open] summary { margin-bottom:10px; }
    </style>

    <div class="page-content">
        <section class="section">

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul style="margin:0; padding-left:20px;">
                        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                    </ul>
                </div>
            @endif

            {{-- Barre d'onglets --}}
            <div class="tab-nav">
                <a href="{{ route('admin.annonces.showAnnonce', $ad->id) }}"><i class="bi bi-eye"></i> Aperçu annonce</a>
                @if(admin_can('annonces','modify'))
                    <a href="{{ route('admin.annonces.edit', $ad->id) }}"><i class="bi bi-pencil"></i> Éditer</a>
                @endif
                <a href="{{ route('admin.annonces.fiche', $ad->id) }}" class="active"><i class="bi bi-clipboard2-check"></i> Fiche véhicule</a>
            </div>

            <div class="veh-wrap">

                {{-- =====================  HEADER + STATUT + KPI  ===================== --}}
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
                                @if ($ad->acquisition_type)
                                    <span class="dot">·</span>
                                    <span class="badge-type">{{ $acquisitionTypes[$ad->acquisition_type] ?? $ad->acquisition_type }}</span>
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('admin.annonces.index') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Retour
                        </a>
                    </div>

                    <div class="status-row">
                        <span style="color:#64748b; font-size:13px;">Statut :</span>
                        @php $st = $ad->deal_status ?: 'en_stock'; @endphp
                        <span class="status-pill status-{{ $st }}">{{ $dealStatuses[$st] ?? $st }}</span>
                        @if ($daysInStock !== null)
                            <span style="color:#64748b; font-size:13px;">— {{ $daysInStock }} jour(s) en stock</span>
                        @endif
                    </div>

                    <div class="kpi-grid">
                        <div class="kpi">
                            <div class="l">Prix d'achat</div>
                            <div class="v">{{ $ad->purchase_price !== null ? number_format((float) $ad->purchase_price, 0, ',', ' ') . ' MAD' : '—' }}</div>
                        </div>
                        <div class="kpi minus">
                            <div class="l">Dépenses</div>
                            <div class="v">{{ number_format((float) $totalExpenses, 0, ',', ' ') }} MAD</div>
                        </div>
                        <div class="kpi">
                            <div class="l">Prix de vente</div>
                            <div class="v">{{ $ad->sale_price !== null ? number_format((float) $ad->sale_price, 0, ',', ' ') . ' MAD' : '—' }}</div>
                        </div>
                        <div class="kpi {{ ($profit ?? 0) >= 0 ? 'plus' : 'minus' }}">
                            <div class="l">Bénéfice réel</div>
                            <div class="v">
                                @if ($profit === null) —
                                @else {{ number_format($profit, 0, ',', ' ') }} MAD
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                {{-- =====================  DEAL — édition inline  ===================== --}}
                <div class="veh-card">
                    <h3 class="veh-section-title"><i class="bi bi-coin"></i> Deal : achat, vente, acheteur</h3>
                    <form method="POST" action="{{ route('admin.annonces.fiche.deal.update', $ad->id) }}">
                        @csrf
                        <div class="form-row">
                            <div>
                                <label>Type d'acquisition</label>
                                <select name="acquisition_type" class="form-control">
                                    <option value="">—</option>
                                    @foreach ($acquisitionTypes as $k => $lab)
                                        <option value="{{ $k }}" {{ $ad->acquisition_type === $k ? 'selected' : '' }}>{{ $lab }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label>Statut</label>
                                <select name="deal_status" class="form-control">
                                    @foreach ($dealStatuses as $k => $lab)
                                        <option value="{{ $k }}" {{ ($ad->deal_status ?: 'en_stock') === $k ? 'selected' : '' }}>{{ $lab }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label>Canal de vente</label>
                                <select name="sale_channel" class="form-control">
                                    <option value="">—</option>
                                    @foreach ($saleChannels as $k => $lab)
                                        <option value="{{ $k }}" {{ $ad->sale_channel === $k ? 'selected' : '' }}>{{ $lab }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label>Prix d'achat (MAD)</label>
                                <input type="number" step="0.01" min="0" name="purchase_price" class="form-control"
                                       value="{{ old('purchase_price', $ad->purchase_price) }}">
                            </div>
                            <div>
                                <label>Prix de vente (MAD)</label>
                                <input type="number" step="0.01" min="0" name="sale_price" class="form-control"
                                       value="{{ old('sale_price', $ad->sale_price) }}">
                            </div>
                            <div>
                                <label>Entrée en stock</label>
                                <input type="date" name="entry_date" class="form-control"
                                       value="{{ old('entry_date', optional($ad->entry_date)->format('Y-m-d')) }}">
                            </div>
                            <div>
                                <label>Date de vente</label>
                                <input type="date" name="sale_date" class="form-control"
                                       value="{{ old('sale_date', optional($ad->sale_date)->format('Y-m-d')) }}">
                            </div>
                        </div>

                        <hr style="margin:16px 0;">
                        <h4 style="font-size:13px; color:#64748b; text-transform:uppercase; letter-spacing:.3px;">Acheteur</h4>

                        <div class="form-row">
                            <div>
                                <label>Nom complet</label>
                                <input type="text" name="buyer_name" class="form-control"
                                       value="{{ old('buyer_name', $ad->buyer_name) }}">
                            </div>
                            <div>
                                <label>Téléphone</label>
                                <input type="tel" name="buyer_phone" class="form-control"
                                       value="{{ old('buyer_phone', $ad->buyer_phone) }}">
                            </div>
                            <div>
                                <label>Email</label>
                                <input type="email" name="buyer_email" class="form-control"
                                       value="{{ old('buyer_email', $ad->buyer_email) }}">
                            </div>
                            <div>
                                <label>CIN</label>
                                <input type="text" name="buyer_cin" class="form-control"
                                       value="{{ old('buyer_cin', $ad->buyer_cin) }}">
                            </div>
                            <div style="grid-column:1 / -1;">
                                <label>Adresse</label>
                                <input type="text" name="buyer_address" class="form-control"
                                       value="{{ old('buyer_address', $ad->buyer_address) }}">
                            </div>
                        </div>

                        <div style="margin-top:12px;">
                            <label>Notes (visibles admin uniquement)</label>
                            <textarea name="deal_notes" rows="2" class="form-control">{{ old('deal_notes', $ad->deal_notes) }}</textarea>
                        </div>

                        <div style="margin-top:12px; text-align:right;">
                            <button class="btn btn-primary"><i class="bi bi-check2-circle"></i> Enregistrer</button>
                        </div>
                    </form>
                </div>

                {{-- =====================  DÉTAILS TECHNIQUES  ===================== --}}
                <div class="veh-card">
                    <h3 class="veh-section-title"><i class="bi bi-info-circle"></i> Détails techniques</h3>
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
                        <div class="cell"><div class="l">Enregistré le</div><div class="v">{{ optional($ad->created_at)->format('d/m/Y') ?? '—' }}</div></div>
                    </div>
                </div>

                {{-- =====================  VENDEUR / ACHETEUR  ===================== --}}
                <div class="veh-card">
                    <h3 class="veh-section-title"><i class="bi bi-people"></i> Vendeur / Acheteur</h3>
                    <div class="people-grid">
                        <div class="person-box">
                            <div class="role">Vendeur</div>
                            @php
                                $client = $ad->client ?? null;
                                $sellerName = $client
                                    ? trim(($client->firstName ?? '') . ' ' . ($client->lastName ?? '')) ?: ($client->name ?? ($client->email ?? '—'))
                                    : ($ad->titre ?? 'Non renseigné');
                            @endphp
                            <div class="name">{{ $sellerName ?: 'Non renseigné' }}</div>
                            @if (!empty($ad->phone) || ($client && !empty($client->phone)))
                                <div class="ph"><i class="bi bi-telephone"></i> {{ $ad->phone ?? $client->phone }}</div>
                            @endif
                        </div>
                        <div class="person-box">
                            <div class="role">Acheteur</div>
                            @if ($ad->buyer_name)
                                <div class="name">{{ $ad->buyer_name }}</div>
                                @if ($ad->buyer_phone)<div class="ph"><i class="bi bi-telephone"></i> {{ $ad->buyer_phone }}</div>@endif
                                @if ($ad->buyer_email)<div class="ph"><i class="bi bi-envelope"></i> {{ $ad->buyer_email }}</div>@endif
                            @else
                                <div class="name" style="color:#94a3b8;">À renseigner (bloc deal ci-dessus)</div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- =====================  PV DE RÉCEPTION  ===================== --}}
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

                                    {{-- Rapport imprimable (PDF via navigateur) --}}
                                    <a href="{{ route('admin.annonces.fiche.pv.rapport', [$ad->id, $pv->id]) }}"
                                       target="_blank" class="btn btn-sm btn-outline-primary"
                                       title="Rapport imprimable (PDF)">
                                        <i class="bi bi-file-earmark-pdf"></i> Rapport
                                    </a>

                                    {{-- Envoi WhatsApp du PV --}}
                                    @php $defaultPhone = $ad->buyer_phone ?: ($ad->phone ?: ''); @endphp
                                    <details class="inline-form" style="margin:0;">
                                        <summary class="btn btn-sm btn-outline-success" style="display:inline-flex; gap:4px; align-items:center;">
                                            <i class="bi bi-whatsapp"></i> WhatsApp
                                        </summary>
                                        <form method="POST" action="{{ route('admin.annonces.fiche.pv.whatsapp', [$ad->id, $pv->id]) }}"
                                              style="position:absolute; z-index:10; background:#fff; padding:12px; border:1px solid #e5e7eb; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,.1); margin-top:4px; min-width:260px;">
                                            @csrf
                                            <label style="font-size:12px; color:#64748b; font-weight:600;">Numéro destinataire</label>
                                            <input type="tel" name="phone" class="form-control form-control-sm" required
                                                   value="{{ $defaultPhone }}" placeholder="+212 6…">
                                            <div style="display:flex; gap:6px; justify-content:flex-end; margin-top:8px;">
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="bi bi-send"></i> Envoyer
                                                </button>
                                            </div>
                                            @if (!settings('whatsapp.template_pv_name'))
                                                <div style="color:#b91c1c; font-size:11px; margin-top:6px;">⚠️ Template Meta non configuré (Settings &gt; WhatsApp)</div>
                                            @endif
                                        </form>
                                    </details>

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

                {{-- =====================  DÉPENSES  ===================== --}}
                <div class="veh-card">
                    <h3 class="veh-section-title"><i class="bi bi-cash-stack"></i> Dépenses ({{ $expenses->count() }})</h3>

                    @if ($expenses->count())
                        <table class="expenses-table">
                            <thead>
                                <tr><th>Date</th><th>Libellé</th><th>Notes</th><th style="text-align:right;">Montant</th><th></th></tr>
                            </thead>
                            <tbody>
                                @foreach ($expenses as $ex)
                                    <tr>
                                        <td>{{ optional($ex->happened_at)->format('d/m/Y') ?? '—' }}</td>
                                        <td><strong>{{ $ex->label }}</strong></td>
                                        <td style="color:#64748b;">{{ $ex->notes }}</td>
                                        <td style="text-align:right;">{{ number_format((float) $ex->amount, 2, ',', ' ') }} MAD</td>
                                        <td style="text-align:right;">
                                            <form action="{{ route('admin.annonces.fiche.expense.destroy', [$ad->id, $ex->id]) }}" method="POST" onsubmit="return confirm('Supprimer cette dépense ?');" style="margin:0;">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr><td colspan="3">Total dépenses</td><td style="text-align:right;">{{ number_format((float) $totalExpenses, 2, ',', ' ') }} MAD</td><td></td></tr>
                            </tfoot>
                        </table>
                    @else
                        <div class="empty">Aucune dépense enregistrée.</div>
                    @endif

                    <details class="inline-form" style="margin-top:14px;">
                        <summary>+ Ajouter une dépense</summary>
                        <form method="POST" action="{{ route('admin.annonces.fiche.expense.store', $ad->id) }}">
                            @csrf
                            <div class="form-row">
                                <div>
                                    <label>Libellé *</label>
                                    <input type="text" name="label" class="form-control" required placeholder="Ex. Vidange, pneu, nettoyage…">
                                </div>
                                <div>
                                    <label>Montant (MAD) *</label>
                                    <input type="number" step="0.01" min="0" name="amount" class="form-control" required>
                                </div>
                                <div>
                                    <label>Date</label>
                                    <input type="date" name="happened_at" class="form-control" value="{{ now()->format('Y-m-d') }}">
                                </div>
                                <div style="grid-column:1 / -1;">
                                    <label>Notes</label>
                                    <input type="text" name="notes" class="form-control" placeholder="Référence facture, atelier, etc.">
                                </div>
                            </div>
                            <div style="margin-top:12px; text-align:right;">
                                <button class="btn btn-primary btn-sm"><i class="bi bi-plus-circle"></i> Ajouter</button>
                            </div>
                        </form>
                    </details>
                </div>

                {{-- =====================  DOCUMENTS  ===================== --}}
                <div class="veh-card">
                    <h3 class="veh-section-title"><i class="bi bi-file-earmark-text"></i> Documents & Facturation</h3>

                    <div class="doc-grid">
                        <div class="doc-card">
                            <div class="doc-t">📄 Facture Proforma</div>
                            <div class="doc-d">Estimation de prix, non contractuelle</div>
                            <a href="{{ route('admin.annonces.fiche.document', [$ad->id, 'proforma']) }}" target="_blank" class="btn btn-outline-primary btn-sm">Ouvrir</a>
                        </div>
                        <div class="doc-card">
                            <div class="doc-t">🧾 Facture</div>
                            <div class="doc-d">Facture de vente définitive</div>
                            <a href="{{ route('admin.annonces.fiche.document', [$ad->id, 'facture']) }}" target="_blank" class="btn btn-outline-primary btn-sm">Ouvrir</a>
                        </div>
                        <div class="doc-card">
                            <div class="doc-t">📝 Bon de Réservation</div>
                            <div class="doc-d">Acompte + reste à payer + clause 5 jours</div>
                            <a href="{{ route('admin.annonces.fiche.document', [$ad->id, 'bon-reservation']) }}" target="_blank" class="btn btn-outline-primary btn-sm">Ouvrir</a>
                        </div>
                        <div class="doc-card">
                            <div class="doc-t">🚘 Bon de Livraison</div>
                            <div class="doc-d">Remise du véhicule + documents + réception</div>
                            <a href="{{ route('admin.annonces.fiche.document', [$ad->id, 'bon-livraison']) }}" target="_blank" class="btn btn-outline-primary btn-sm">Ouvrir</a>
                        </div>
                    </div>
                    <div style="color:#64748b; font-size:12px; margin-top:12px;">
                        Chaque document s'ouvre dans un nouvel onglet, prêt à imprimer (Ctrl + P) ou à enregistrer en PDF.
                    </div>
                </div>

            </div>
        </section>
    </div>
</div>
@endsection
