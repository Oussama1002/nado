@extends('admin.ads.docs._layout')

@section('content')

    <div class="parties">
        <div class="party">
            <h3>Vendeur</h3>
            <p><strong>NADO — autoenchere.ma</strong></p>
            <p>contact@nado.ma</p>
        </div>
        <div class="party">
            <h3>Acheteur</h3>
            <p><strong>{{ $ad->buyer_name ?: '— à préciser —' }}</strong></p>
            @if ($ad->buyer_phone)<p>Tél : {{ $ad->buyer_phone }}</p>@endif
            @if ($ad->buyer_email)<p>Email : {{ $ad->buyer_email }}</p>@endif
            @if ($ad->buyer_cin)<p>CIN : {{ $ad->buyer_cin }}</p>@endif
            @if ($ad->buyer_address)<p>{{ $ad->buyer_address }}</p>@endif
        </div>
    </div>

    @php $priceToUse = $ad->sale_price ?? $ad->prix; @endphp
    @include('admin.ads.docs._vehicle_block', ['ad' => $ad, 'priceToUse' => $priceToUse])

    <div class="totals">
        <div class="row"><span>Prix de vente</span><span>{{ number_format((float) ($priceToUse ?? 0), 2, ',', ' ') }} MAD</span></div>
        <div class="row"><span>TVA</span><span>Non applicable</span></div>
        <div class="row total"><span>Total à payer</span><span>{{ number_format((float) ($priceToUse ?? 0), 2, ',', ' ') }} MAD</span></div>
    </div>

    @if ($ad->sale_date)
        <p style="margin-top:14px; font-size:13px;">
            <strong>Date de vente :</strong> {{ $ad->sale_date->format('d/m/Y') }}
            @if ($ad->sale_channel) · <strong>Canal :</strong> {{ \App\Http\Controllers\Admin\VehicleFicheController::SALE_CHANNELS[$ad->sale_channel] ?? $ad->sale_channel }} @endif
        </p>
    @endif

    <p class="legal">
        Facture définitive de vente d'un véhicule d'occasion. Le véhicule est vendu en l'état,
        tel que vu et accepté par l'acheteur. Le vendeur atteste être le propriétaire légal du
        véhicule et garantit l'absence de gage, d'opposition ou de litige à la date de la vente.
        Le transfert de propriété s'opère à la remise du véhicule et à l'encaissement complet du prix.
    </p>

    <div class="sig-grid">
        <div class="sig-box"><strong>Signature vendeur</strong>NADO</div>
        <div class="sig-box"><strong>Signature acheteur</strong>Lu et approuvé</div>
    </div>

@endsection
