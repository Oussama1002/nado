@extends('admin.ads.docs._layout')

@section('content')

    <div class="parties">
        <div class="party">
            <h3>Véhicule</h3>
            <p><strong>
                {{ optional($ad->brand)->name ?? $ad->mark }}
                {{ optional($ad->modeleRelation)->name ?? $ad->modele }}
            </strong></p>
            <p>Année : {{ $ad->year ?? '—' }}</p>
            <p>Km : {{ $ad->km ? number_format($ad->km, 0, ',', ' ') : '—' }}</p>
            <p>Matricule : {{ $ad->matricule ?? '—' }}</p>
            @if ($ad->vin)<p>VIN : <span style="font-family:monospace; font-size:12px;">{{ $ad->vin }}</span></p>@endif
        </div>
        <div class="party">
            <h3>Inspection</h3>
            <p><strong>Inspecteur :</strong> {{ $pv->inspector_name ?? '—' }}</p>
            <p><strong>Date :</strong> {{ optional($pv->inspected_at)->format('d/m/Y H:i') ?? $pv->created_at->format('d/m/Y H:i') }}</p>
            <p><strong>Résultat :</strong>
                @if ($pv->anomalies_count > 0)
                    <span style="color:#b91c1c; font-weight:700;">{{ $pv->anomalies_count }} anomalie{{ $pv->anomalies_count > 1 ? 's' : '' }}</span>
                @else
                    <span style="color:#166534; font-weight:700;">Conforme (tout OK)</span>
                @endif
            </p>
        </div>
    </div>

    {{-- Photos générales --}}
    @if (!empty($pv->photos_generales))
        <div class="block">
            <div class="block-title">Photos générales</div>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                @foreach ($pv->photos_generales as $p)
                    <img src="{{ asset('storage/' . $p) }}"
                         style="width:150px; height:120px; object-fit:cover; border-radius:6px; border:1px solid #cbd5e1;">
                @endforeach
            </div>
        </div>
    @endif

    {{-- Postes de contrôle groupés par thème --}}
    @php $cats = $pv->categories ?? []; @endphp
    @foreach (\App\Models\VehicleInspection::categoriesByGroup() as $groupLabel => $items)
        <div class="block">
            <div class="block-title">{{ $groupLabel }}</div>
            <table class="lines" style="margin-top:0;">
                <thead>
                    <tr><th style="width:36px;"></th><th>Poste</th><th style="width:100px;">Statut</th><th>Notes</th></tr>
                </thead>
                <tbody>
                    @foreach ($items as $key => $meta)
                        @php $c = $cats[$key] ?? ['status' => 'ok', 'notes' => null, 'photos' => []]; @endphp
                        <tr>
                            <td style="font-size:20px;">{{ $meta['icon'] }}</td>
                            <td><strong>{{ $meta['label'] }}</strong></td>
                            <td>
                                @if (($c['status'] ?? 'ok') === 'anomalie')
                                    <span style="background:#fee2e2; color:#b91c1c; padding:3px 8px; border-radius:999px; font-size:11px; font-weight:700;">ANOMALIE</span>
                                @else
                                    <span style="background:#dcfce7; color:#166534; padding:3px 8px; border-radius:999px; font-size:11px; font-weight:700;">OK</span>
                                @endif
                            </td>
                            <td>
                                @if (!empty($c['notes']))
                                    <div style="color:#334155;">{{ $c['notes'] }}</div>
                                @else
                                    <span style="color:#94a3b8;">—</span>
                                @endif
                                @if (!empty($c['photos']))
                                    <div style="display:flex; gap:6px; flex-wrap:wrap; margin-top:6px;">
                                        @foreach ($c['photos'] as $p)
                                            <img src="{{ asset('storage/' . $p) }}" style="width:70px; height:70px; object-fit:cover; border-radius:4px; border:1px solid #cbd5e1;">
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach

    {{-- Notes générales --}}
    @if (!empty($pv->notes_general))
        <div class="block">
            <div class="block-title">Notes générales</div>
            <p style="color:#334155; margin:0; font-size:13px; line-height:1.6; white-space:pre-line;">{{ $pv->notes_general }}</p>
        </div>
    @endif

    <p class="legal">
        Le présent rapport de PV de réception atteste de l'état du véhicule au jour de
        l'inspection. Il reflète les observations constatées par l'inspecteur désigné
        ci-dessus. Toute évolution de l'état du véhicule postérieure à la date d'inspection
        ne saurait engager la responsabilité de NADO ni de l'inspecteur.
    </p>

    <div class="sig-grid">
        <div class="sig-box"><strong>Signature inspecteur</strong>{{ $pv->inspector_name ?? '…' }}</div>
        <div class="sig-box"><strong>Signature client</strong>Lu et approuvé</div>
    </div>

@endsection
