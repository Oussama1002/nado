@extends('admin.ads.docs._layout')

@section('content')

    <div class="parties">
        <div class="party">
            <h3>Remis par</h3>
            <p><strong>NADO — autoenchere.ma</strong></p>
            <p>contact@nado.ma</p>
        </div>
        <div class="party">
            <h3>Reçu par</h3>
            <p><strong>{{ $ad->buyer_name ?: '— à préciser —' }}</strong></p>
            @if ($ad->buyer_phone)<p>Tél : {{ $ad->buyer_phone }}</p>@endif
            @if ($ad->buyer_cin)<p>CIN : {{ $ad->buyer_cin }}</p>@endif
            @if ($ad->buyer_address)<p>{{ $ad->buyer_address }}</p>@endif
        </div>
    </div>

    @php $priceToUse = $ad->sale_price ?? $ad->prix; @endphp
    @include('admin.ads.docs._vehicle_block', ['ad' => $ad, 'priceToUse' => $priceToUse])

    <div class="block">
        <div class="block-title">Documents remis avec le véhicule</div>
        <table class="lines">
            <thead><tr><th style="width:40px;">✓</th><th>Document</th><th>Observations</th></tr></thead>
            <tbody>
                <tr><td>☐</td><td>Carte grise (certificat d'immatriculation)</td><td></td></tr>
                <tr><td>☐</td><td>Visite technique en cours de validité</td><td></td></tr>
                <tr><td>☐</td><td>Attestation d'assurance</td><td></td></tr>
                <tr><td>☐</td><td>Carnet d'entretien</td><td></td></tr>
                <tr><td>☐</td><td>Deuxième jeu de clés</td><td></td></tr>
                <tr><td>☐</td><td>Facture de vente originale</td><td></td></tr>
            </tbody>
        </table>
    </div>

    <div class="block">
        <div class="block-title">État de livraison</div>
        <table class="lines">
            <thead><tr><th>Poste</th><th>État</th></tr></thead>
            <tbody>
                <tr><td>Kilométrage à la livraison</td><td>{{ $ad->km ? number_format($ad->km, 0, ',', ' ') . ' km' : '…………………… km' }}</td></tr>
                <tr><td>Niveau carburant</td><td>☐ 1/4&nbsp;&nbsp; ☐ 1/2&nbsp;&nbsp; ☐ 3/4&nbsp;&nbsp; ☐ Plein</td></tr>
                <tr><td>Carrosserie</td><td>☐ Conforme PV&nbsp;&nbsp; ☐ Observations : ………………………………………………………</td></tr>
                <tr><td>Intérieur</td><td>☐ Conforme PV&nbsp;&nbsp; ☐ Observations : ………………………………………………………</td></tr>
                <tr><td>Essai en route effectué</td><td>☐ Oui&nbsp;&nbsp; ☐ Non</td></tr>
            </tbody>
        </table>
    </div>

    <p class="legal">
        L'acheteur reconnaît avoir pris possession du véhicule, l'avoir examiné et accepté
        en l'état décrit ci-dessus. La signature du présent bon vaut quittance de livraison
        et transfert de garde ; aucune réclamation ultérieure relative à l'état apparent
        du véhicule ne pourra être opposée au vendeur.
    </p>

    <div class="sig-grid">
        <div class="sig-box"><strong>Date & signature vendeur</strong>NADO</div>
        <div class="sig-box"><strong>Date & signature acheteur</strong>Lu et approuvé</div>
    </div>

@endsection
