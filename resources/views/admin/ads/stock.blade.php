@extends('admin.layouts.app')

@section('title', 'Stock DMS | nado.ma')

@section('content')
<div id="main-content">
    <div class="page-heading">
        <h3>Stock véhicules — DMS</h3>
    </div>

    <style>
        .stock-tiles { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:12px; margin-bottom:20px; }
        .stock-tile { background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:16px; text-decoration:none; color:inherit; transition:all .15s; }
        .stock-tile:hover { border-color:#1459DD; box-shadow:0 2px 8px rgba(20,89,221,.08); text-decoration:none; }
        .stock-tile.active { border-color:#1459DD; background:#eff6ff; }
        .stock-tile .l { color:#64748b; font-size:12px; text-transform:uppercase; letter-spacing:.3px; }
        .stock-tile .v { color:#0f172a; font-weight:800; font-size:26px; margin-top:4px; }
        .stock-tile.en_stock .v { color:#475569; }
        .stock-tile.reserve  .v { color:#854d0e; }
        .stock-tile.vendu    .v { color:#166534; }
        .stock-table { width:100%; border-collapse:collapse; background:#fff; border-radius:10px; overflow:hidden; border:1px solid #e5e7eb; }
        .stock-table th, .stock-table td { padding:12px 14px; text-align:left; border-bottom:1px solid #f1f5f9; font-size:13px; vertical-align:middle; }
        .stock-table th { background:#f8fafc; color:#64748b; text-transform:uppercase; font-size:11px; letter-spacing:.3px; white-space:nowrap; }
        .stock-table td.r, .stock-table th.r { text-align:right; }
        .stock-table tr:hover td { background:#fafbfc; }
        .status-pill { padding:4px 10px; border-radius:999px; font-weight:600; font-size:12px; display:inline-block; }
        .status-en_stock{ background:#f1f5f9; color:#475569; }
        .status-reserve { background:#fef9c3; color:#854d0e; }
        .status-vendu   { background:#dcfce7; color:#166534; }
        .veh-cell strong { color:#0f172a; display:block; }
        .veh-cell small { color:#64748b; }
        .benef-plus  { color:#166534; font-weight:700; }
        .benef-minus { color:#b91c1c; font-weight:700; }
        .benef-none  { color:#94a3b8; }
        .wrap { overflow-x:auto; }
    </style>

    <div class="page-content">
        <section class="section">

            {{-- Tuiles de filtre par statut --}}
            <div class="stock-tiles">
                <a href="{{ route('admin.annonces.stock') }}" class="stock-tile {{ !$filterStatus ? 'active' : '' }}">
                    <div class="l">Tous</div>
                    <div class="v">{{ $counts['total'] }}</div>
                </a>
                <a href="{{ route('admin.annonces.stock', ['status' => 'en_stock']) }}" class="stock-tile en_stock {{ $filterStatus === 'en_stock' ? 'active' : '' }}">
                    <div class="l">📦 En stock</div>
                    <div class="v">{{ $counts['en_stock'] }}</div>
                </a>
                <a href="{{ route('admin.annonces.stock', ['status' => 'reserve']) }}" class="stock-tile reserve {{ $filterStatus === 'reserve' ? 'active' : '' }}">
                    <div class="l">⏳ Réservés</div>
                    <div class="v">{{ $counts['reserve'] }}</div>
                </a>
                <a href="{{ route('admin.annonces.stock', ['status' => 'vendu']) }}" class="stock-tile vendu {{ $filterStatus === 'vendu' ? 'active' : '' }}">
                    <div class="l">✅ Vendus</div>
                    <div class="v">{{ $counts['vendu'] }}</div>
                </a>
            </div>

            {{-- Tableau --}}
            <div class="wrap">
                <table class="stock-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Véhicule</th>
                            <th>Statut</th>
                            <th class="r">Prix achat</th>
                            <th class="r">Prix vente</th>
                            <th class="r">Bénéfice</th>
                            <th>Entrée</th>
                            <th>Jours stock</th>
                            <th>Acheteur</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ads as $ad)
                            @php
                                $expenses = \App\Models\VehicleExpense::where('annonce_id', $ad->id)->sum('amount');
                                $profit = ($ad->sale_price !== null && $ad->purchase_price !== null)
                                    ? ((float) $ad->sale_price - (float) $ad->purchase_price - (float) $expenses)
                                    : null;
                                $days = null;
                                if ($ad->entry_date) {
                                    $endDate = $ad->sale_date ?? now();
                                    $days = (int) $ad->entry_date->diffInDays($endDate);
                                }
                                $st = $ad->deal_status ?: 'en_stock';
                            @endphp
                            <tr>
                                <td>{{ $ad->id }}</td>
                                <td class="veh-cell">
                                    <strong>
                                        {{ optional($ad->brand)->name ?? $ad->mark }}
                                        {{ optional($ad->modeleRelation)->name ?? $ad->modele }}
                                    </strong>
                                    <small>
                                        {{ $ad->year ?? '—' }}
                                        · {{ $ad->km ? number_format($ad->km, 0, ',', ' ') . ' km' : '— km' }}
                                        · {{ $ad->matricule ?? '—' }}
                                    </small>
                                </td>
                                <td><span class="status-pill status-{{ $st }}">{{ $dealStatuses[$st] ?? $st }}</span></td>
                                <td class="r">{{ $ad->purchase_price !== null ? number_format((float) $ad->purchase_price, 0, ',', ' ') . ' MAD' : '—' }}</td>
                                <td class="r">{{ $ad->sale_price !== null ? number_format((float) $ad->sale_price, 0, ',', ' ') . ' MAD' : '—' }}</td>
                                <td class="r">
                                    @if ($profit === null)
                                        <span class="benef-none">—</span>
                                    @else
                                        <span class="{{ $profit >= 0 ? 'benef-plus' : 'benef-minus' }}">
                                            {{ number_format($profit, 0, ',', ' ') }} MAD
                                        </span>
                                    @endif
                                </td>
                                <td>{{ $ad->entry_date ? $ad->entry_date->format('d/m/Y') : '—' }}</td>
                                <td>{{ $days !== null ? $days . ' j' : '—' }}</td>
                                <td>
                                    @if ($ad->buyer_name)
                                        <strong style="color:#0f172a;">{{ $ad->buyer_name }}</strong>
                                        @if ($ad->buyer_phone)<br><small style="color:#64748b;">{{ $ad->buyer_phone }}</small>@endif
                                    @else
                                        <span style="color:#94a3b8;">—</span>
                                    @endif
                                </td>
                                <td class="r">
                                    <a href="{{ route('admin.annonces.fiche', $ad->id) }}" class="btn btn-sm btn-primary" title="Ouvrir la fiche">
                                        <i class="bi bi-clipboard2-check"></i> Fiche
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" style="text-align:center; color:#94a3b8; padding:40px;">Aucun véhicule dans cette catégorie.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="margin-top:16px;">{{ $ads->links() }}</div>

        </section>
    </div>
</div>
@endsection
