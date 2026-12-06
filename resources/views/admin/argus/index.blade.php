@extends('admin.layouts.app')

@section('title', 'Argus Nado')

@section('content')
<div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h3 class="mb-0"><i class="bi bi-graph-up-arrow text-primary"></i> Argus Nado</h3>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.argus.thin') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-eye-slash"></i> Modèles sous le seuil
        </a>
        <a href="{{ route('admin.settings.group', 'argus') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-sliders"></i> Paramètres
        </a>
    </div>
</div>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

<div class="page-content">
    @if(! $enabled)
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            <strong>Argus Nado est désactivé</strong> — les pages publiques renvoient 404 et la commande
            de rafraîchissement ne fait rien. Activez-le dans
            <a href="{{ route('admin.settings.group', 'argus') }}">Paramètres → Argus Nado</a>.
        </div>
    @endif

    {{-- KPIs --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Modèles détectés</div>
                <div class="h3 fw-bold mb-0">{{ number_format($counts['models_total'], 0, ',', ' ') }}</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100 border-success"><div class="card-body">
                <div class="text-success small"><i class="bi bi-check-circle"></i> Publiables</div>
                <div class="h3 fw-bold mb-0 text-success">{{ number_format($counts['models_indexable'], 0, ',', ' ') }}</div>
                <div class="small text-muted">≥ {{ $minListings }} annonces actives</div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100 border-warning"><div class="card-body">
                <div class="text-warning small"><i class="bi bi-eye-slash"></i> Sous le seuil</div>
                <div class="h3 fw-bold mb-0 text-warning">{{ number_format($counts['models_thin'], 0, ',', ' ') }}</div>
                <div class="small text-muted"><a href="{{ route('admin.argus.thin') }}">liste des opportunités →</a></div>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Annonces actives</div>
                <div class="h3 fw-bold mb-0">{{ number_format($counts['listings_active'], 0, ',', ' ') }}</div>
            </div></div>
        </div>
    </div>

    {{-- Refresh / cache controls --}}
    <div class="card shadow-sm mb-4"><div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
            <div>
                <h5 class="mb-1">Rafraîchissement</h5>
                <p class="text-muted small mb-0">
                    Dernier snapshot : <strong>{{ $lastRefreshAt?->diffForHumans() ?? 'jamais' }}</strong>
                    &middot; {{ number_format($totalSnapshots, 0, ',', ' ') }} snapshots au total.<br>
                    Le planificateur (<code>nado:argus-refresh</code>) tourne tous les jours à 03:00.
                </p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <form method="POST" action="{{ route('admin.argus.refresh') }}" class="d-inline">
                    @csrf
                    <div class="input-group input-group-sm">
                        <input type="number" name="limit" value="50" min="1" max="500" class="form-control" style="max-width:90px;">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-arrow-clockwise"></i> Lancer maintenant
                        </button>
                    </div>
                </form>
                <form method="POST" action="{{ route('admin.argus.flush') }}" class="d-inline"
                      onsubmit="return confirm('Purger tout le cache Argus ?');">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-trash"></i> Purger le cache
                    </button>
                </form>
            </div>
        </div>
    </div></div>

    {{-- Recent snapshots --}}
    <div class="card shadow-sm"><div class="card-body">
        <h5 class="mb-3">20 derniers snapshots</h5>
        @if($recentSnapshots->isEmpty())
            <p class="text-muted mb-0">Aucun snapshot — lancez un rafraîchissement.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Marque / Modèle</th>
                            <th class="text-end">Annonces</th>
                            <th class="text-end">Médiane</th>
                            <th class="text-end">Fourchette (p25–p75)</th>
                            <th class="text-end">Km médian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentSnapshots as $s)
                            <tr>
                                <td class="small text-muted">{{ $s->snapshot_at?->format('d/m H:i') }}</td>
                                <td>
                                    <a href="{{ route('argus.model', ['brand' => $s->brand_slug, 'model' => $s->model_slug]) }}"
                                       target="_blank" rel="noopener">
                                        {{ ucfirst($s->brand_slug) }} / {{ $s->model_slug }}
                                    </a>
                                </td>
                                <td class="text-end">{{ $s->listings_count }}</td>
                                <td class="text-end">{{ $s->price_median ? number_format($s->price_median, 0, ',', ' ') . ' MAD' : '—' }}</td>
                                <td class="text-end small">
                                    @if($s->price_p25 && $s->price_p75)
                                        {{ number_format($s->price_p25, 0, ',', ' ') }} – {{ number_format($s->price_p75, 0, ',', ' ') }}
                                    @else — @endif
                                </td>
                                <td class="text-end">{{ $s->km_median ? number_format($s->km_median, 0, ',', ' ') . ' km' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div></div>
</div>
@endsection
