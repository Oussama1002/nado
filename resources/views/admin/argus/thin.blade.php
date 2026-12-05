@extends('admin.layouts.app')

@section('title', 'Argus — modèles sous le seuil')

@section('content')
<div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h3 class="mb-0"><i class="bi bi-eye-slash text-warning"></i> Argus — modèles sous le seuil</h3>
    <a href="{{ route('admin.argus.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Retour
    </a>
</div>

<div class="page-content">
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i>
        Ces modèles ont <strong>moins de {{ $minListings }} annonces actives</strong> — leurs pages Argus sont
        servies en <code>noindex</code>. Objectif : rameuter plus d'annonces (campagne vente, démarchage,
        import pros) pour les faire sortir de cette zone.
    </div>

    @if(empty($thin))
        <div class="card shadow-sm"><div class="card-body text-center text-muted py-5">
            Aucun modèle sous le seuil — tout ce qui a des annonces est publiable.
        </div></div>
    @else
        <div class="card shadow-sm"><div class="card-body">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Marque / Modèle</th>
                            <th class="text-end">Annonces actuelles</th>
                            <th class="text-end">Manque</th>
                            <th class="text-end">Lien</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($thin as $t)
                            <tr>
                                <td><strong>{{ $t['brand'] }}</strong> {{ $t['model'] }}</td>
                                <td class="text-end">{{ $t['count'] }}</td>
                                <td class="text-end">
                                    <span class="badge bg-warning text-dark">+{{ $t['needed'] }}</span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ $t['url'] }}" target="_blank" rel="noopener" class="small">
                                        Page publique <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div></div>
    @endif
</div>
@endsection
