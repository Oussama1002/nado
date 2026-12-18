@extends('admin.ads.docs._layout')

@section('content')

    <div class="parties">
        <div class="party">
            <h3>Vendeur</h3>
            <p><strong>NADO — autoenchere.ma</strong></p>
            <p>contact@nado.ma</p>
        </div>
        <div class="party">
            <h3>Acheteur réservant</h3>
            <p><strong>{{ $ad->buyer_name ?: '— à préciser —' }}</strong></p>
            @if ($ad->buyer_phone)<p>Tél : {{ $ad->buyer_phone }}</p>@endif
            @if ($ad->buyer_email)<p>Email : {{ $ad->buyer_email }}</p>@endif
            @if ($ad->buyer_cin)<p>CIN : {{ $ad->buyer_cin }}</p>@endif
            @if ($ad->buyer_address)<p>{{ $ad->buyer_address }}</p>@endif
        </div>
    </div>

    @php
        $totalPrice = (float) ($ad->sale_price ?? $ad->prix ?? 0);
        $acompte    = $totalPrice > 0 ? round($totalPrice * 0.10, 2) : 0; // 10% par défaut
        $reste      = $totalPrice - $acompte;
        $priceToUse = $totalPrice;
    @endphp

    @include('admin.ads.docs._vehicle_block', ['ad' => $ad, 'priceToUse' => $priceToUse])

    <div class="totals">
        <div class="row"><span>Prix total convenu</span><span>{{ number_format($totalPrice, 2, ',', ' ') }} MAD</span></div>
        <div class="row"><span>Acompte versé (10 %)</span><span>{{ number_format($acompte, 2, ',', ' ') }} MAD</span></div>
        <div class="row total"><span>Reste à payer</span><span>{{ number_format($reste, 2, ',', ' ') }} MAD</span></div>
    </div>

    <p class="legal" style="margin-top:20px;">
        <strong>Clause de réservation :</strong><br>
        L'acheteur réserve le véhicule ci-dessus en versant un acompte non remboursable de
        {{ number_format($acompte, 2, ',', ' ') }} MAD. Le solde devra être réglé dans un délai
        de <strong>5 jours ouvrés</strong> à compter de la signature du présent bon.
        Passé ce délai, et sauf accord écrit entre les parties, la réservation sera annulée
        et l'acompte conservé par le vendeur à titre de dédommagement forfaitaire.
    </p>

    <p class="legal">
        Le véhicule est maintenu à la disposition exclusive de l'acheteur pendant la période
        de réservation et ne peut être proposé à un tiers durant cette période.
    </p>

    <div class="sig-grid">
        <div class="sig-box"><strong>Signature vendeur</strong>NADO</div>
        <div class="sig-box"><strong>Signature acheteur</strong>Lu et approuvé</div>
    </div>

@endsection
