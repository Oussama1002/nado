{{-- Bloc véhicule réutilisable dans tous les documents --}}
<div class="block">
    <div class="block-title">Véhicule</div>
    <table class="lines">
        <thead>
            <tr>
                <th>Désignation</th>
                <th>Marque / Modèle</th>
                <th>Année</th>
                <th>Km</th>
                <th>VIN</th>
                <th>Matricule</th>
                <th class="r">Prix</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Véhicule d'occasion</td>
                <td>
                    <strong>{{ optional($ad->brand)->name ?? $ad->mark }}</strong>
                    {{ optional($ad->modeleRelation)->name ?? $ad->modele }}
                </td>
                <td>{{ $ad->year ?? '—' }}</td>
                <td>{{ $ad->km ? number_format($ad->km, 0, ',', ' ') : '—' }}</td>
                <td style="font-family:monospace; font-size:11px;">{{ $ad->vin ?? '—' }}</td>
                <td>{{ $ad->matricule ?? '—' }}</td>
                <td class="r">{{ $priceToUse !== null ? number_format((float) $priceToUse, 2, ',', ' ') . ' MAD' : '—' }}</td>
            </tr>
        </tbody>
    </table>
</div>
