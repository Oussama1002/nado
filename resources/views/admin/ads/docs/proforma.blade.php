@extends('admin.ads.docs._layout')

@section('content')

    <div class="parties">
        <div class="party">
            <h3>Émetteur</h3>
            <p><strong>NADO — autoenchere.ma</strong></p>
            <p>contact@nado.ma</p>
        </div>
        <div class="party">
            <h3>Client (acheteur)</h3>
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
        <div class="row"><span>Sous-total HT</span><span>{{ number_format((float) ($priceToUse ?? 0), 2, ',', ' ') }} MAD</span></div>
        <div class="row"><span>TVA</span><span>Non applicable</span></div>
        <div class="row total"><span>Total estimé</span><span>{{ number_format((float) ($priceToUse ?? 0), 2, ',', ' ') }} MAD</span></div>
    </div>

    <p class="legal">
        Cette facture proforma est un document d'estimation, émis à titre indicatif.
        Elle ne constitue ni un engagement commercial définitif, ni un titre de propriété.
        Le prix peut varier en fonction de l'état constaté lors de la livraison, des frais
        administratifs ou de tout accord écrit ultérieur.
    </p>

    <div class="sig-grid">
        <div class="sig-box"><strong>Signature émetteur</strong>NADO</div>
        <div class="sig-box"><strong>Signature client</strong>Bon pour accord</div>
    </div>

@endsection
