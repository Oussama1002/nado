@extends('admin.layouts.app')

@section('content')
<div id="main-content">
    <div class="page-heading d-flex justify-content-between align-items-center">
        <div>
            <h3 class="mb-0">Fiche client — {{ $client->name ?: '#'.$client->id }}</h3>
            <small class="text-muted">
                @if($client->last_login_at)
                    Dernière connexion {{ $client->last_login_at->diffForHumans() }}
                    — {{ (int) $client->login_count }} connexion{{ ((int)$client->login_count) > 1 ? 's' : '' }} au total
                @else
                    Jamais connecté
                @endif
            </small>
        </div>
        <a href="{{ route('admin.clients.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Retour à la liste
        </a>
    </div>

    <div class="page-content">
        <section class="row">
            {{-- Colonne gauche : identité + actions --}}
            <div class="col-12 col-lg-4">
                <div class="card mb-3">
                    <div class="card-body">
                        <h5 class="mb-3">Identité</h5>
                        <dl class="row mb-0" style="font-size:14px;">
                            <dt class="col-5">ID</dt>                <dd class="col-7">#{{ $client->id }}</dd>
                            <dt class="col-5">Nom</dt>               <dd class="col-7">{{ $client->name ?: '—' }}</dd>
                            <dt class="col-5">Email</dt>             <dd class="col-7">{{ $client->email ?: '—' }}</dd>
                            <dt class="col-5">Téléphone</dt>         <dd class="col-7">{{ $client->phone ?: '—' }}</dd>
                            <dt class="col-5">Entreprise</dt>        <dd class="col-7">{{ $client->company ?: '—' }}</dd>
                            <dt class="col-5">Type</dt>              <dd class="col-7">{{ $client->type ?: '—' }}</dd>
                            <dt class="col-5">Rôle enchère</dt>      <dd class="col-7">{{ $client->ae_role ? ucfirst($client->ae_role) : '—' }}</dd>
                            <dt class="col-5">Inscription</dt>       <dd class="col-7">{{ $client->created_at->format('d/m/Y H:i') }}</dd>
                            <dt class="col-5">Vérifié</dt>           <dd class="col-7">{!! $client->is_verified ? '<span class="badge bg-success">Oui</span>' : '<span class="badge bg-secondary">Non</span>' !!}</dd>
                            <dt class="col-5">Approuvé</dt>          <dd class="col-7">{!! $client->is_approved ? '<span class="badge bg-success">Oui</span>' : '<span class="badge bg-secondary">Non</span>' !!}</dd>
                            <dt class="col-5">Accès enchère</dt>     <dd class="col-7">{!! $client->ae_approved ? '<span class="badge bg-success">Oui</span>' : '<span class="badge bg-secondary">Non</span>' !!}</dd>
                            <dt class="col-5">Tokens</dt>            <dd class="col-7"><span class="badge bg-primary">{{ $client->unlimited_tokens ? '∞' : number_format((int) $client->tokens_balance, 0, ',', ' ') }}</span></dd>
                        </dl>

                        <hr>

                        <p class="mb-2"><strong>Type de client</strong></p>
                        <select id="client-type" class="form-control form-select form-select-sm">
                            <option value="pro" {{ $client->type == 'pro' ? 'selected' : '' }}>Pro</option>
                            <option value="particulier" {{ $client->type == 'particulier' ? 'selected' : '' }}>Particulier</option>
                            <option value="flotte&enchere" {{ $client->type == 'flotte&enchere' ? 'selected' : '' }}>Flotte & Enchère</option>
                        </select>
                        <div id="type-status" style="margin-top:8px;font-size:13px;"></div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="mb-3">Activité — résumé</h6>
                        <div class="d-flex flex-wrap gap-2">
                            <span class="badge bg-primary"      style="font-size:13px;"><i class="bi bi-car-front"></i> Annonces {{ $stats['annonces'] ?? 0 }}</span>
                            <span class="badge bg-info"         style="font-size:13px;"><i class="bi bi-megaphone"></i> Demandes {{ $stats['demandes'] ?? 0 }}</span>
                            <span class="badge bg-secondary"    style="font-size:13px;"><i class="bi bi-calculator"></i> Estimations {{ $stats['estimations'] ?? 0 }}</span>
                            <span class="badge bg-warning text-dark" style="font-size:13px;"><i class="bi bi-arrow-left-right"></i> Reprises {{ $stats['reprises'] ?? 0 }}</span>
                            <span class="badge bg-success"      style="font-size:13px;"><i class="bi bi-cash-coin"></i> Financements {{ $stats['financements'] ?? 0 }}</span>
                            <span class="badge bg-dark"         style="font-size:13px;"><i class="bi bi-shield-check"></i> Vérifs légales {{ $stats['legal_checks'] ?? 0 }}</span>
                            <span class="badge bg-danger"       style="font-size:13px;"><i class="bi bi-hammer"></i> Enchères {{ $stats['encheres'] ?? 0 }}</span>
                            <span class="badge bg-info"         style="font-size:13px;"><i class="bi bi-chat-left-text"></i> Propositions {{ $stats['propositions'] ?? 0 }}</span>
                            <span class="badge bg-secondary"    style="font-size:13px;"><i class="bi bi-chat-dots"></i> Discussions {{ $stats['discussions'] ?? 0 }}</span>
                            <span class="badge bg-primary"      style="font-size:13px;"><i class="bi bi-heart"></i> Favoris {{ $stats['favorites'] ?? 0 }}</span>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h6 class="mb-3">Actions</h6>
                        @if(! $client->is_approved)
                            <form action="{{ route('admin.clients.approve', $client->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Approuver</button>
                            </form>
                        @endif
                        <form action="{{ route('admin.clients.destroy', $client->id) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Supprimer ce client ?');">
                            @csrf @method('DELETE')
                            @if(admin_can('clients','delete'))
                                <button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Supprimer</button>
                            @endif
                        </form>
                    </div>
                </div>
            </div>

            {{-- Colonne droite : timeline chronologique --}}
            <div class="col-12 col-lg-8">
                <div class="card">
                    <div class="card-body">
                        <h5 class="mb-3"><i class="bi bi-clock-history"></i> Historique d'activité</h5>

                        @if($timeline->isEmpty())
                            <p class="text-muted mb-0">Aucune action enregistrée pour ce client.</p>
                        @else
                            <style>
                                .activity-timeline { position:relative; padding-left:28px; }
                                .activity-timeline::before {
                                    content:''; position:absolute; left:11px; top:0; bottom:0;
                                    width:2px; background:#e5e7eb;
                                }
                                .activity-item { position:relative; margin-bottom:18px; }
                                .activity-item:last-child { margin-bottom:0; }
                                .activity-dot {
                                    position:absolute; left:-28px; top:2px;
                                    width:24px; height:24px; border-radius:50%;
                                    display:flex; align-items:center; justify-content:center;
                                    color:#fff; font-size:12px; box-shadow:0 0 0 3px #fff;
                                }
                                .activity-dot.bg-primary   { background:#2563eb; }
                                .activity-dot.bg-info      { background:#0ea5e9; }
                                .activity-dot.bg-secondary { background:#64748b; }
                                .activity-dot.bg-success   { background:#16a34a; }
                                .activity-dot.bg-warning   { background:#eab308; }
                                .activity-dot.bg-danger    { background:#dc2626; }
                                .activity-dot.bg-dark      { background:#0f172a; }
                                .activity-label { font-weight:600; font-size:14px; }
                                .activity-detail { color:#374151; font-size:13px; }
                                .activity-date { color:#6b7280; font-size:12px; }
                                .activity-day { font-weight:700; color:#111827; margin:14px 0 10px; font-size:13px; text-transform:uppercase; letter-spacing:.5px; }
                            </style>

                            @php
                                $grouped = $timeline->groupBy(fn ($e) => $e['date']->format('Y-m-d'));
                            @endphp

                            <div class="activity-timeline">
                                @foreach ($grouped as $day => $events)
                                    <div class="activity-day">{{ \Carbon\Carbon::parse($day)->isoFormat('dddd D MMMM Y') }}</div>
                                    @foreach ($events as $e)
                                        <div class="activity-item">
                                            <span class="activity-dot bg-{{ $e['color'] }}"><i class="bi {{ $e['icon'] }}"></i></span>
                                            <div class="activity-label">{{ $e['label'] }}</div>
                                            @if(!empty($e['detail']))
                                                <div class="activity-detail">{{ $e['detail'] }}</div>
                                            @endif
                                            <div class="activity-date">
                                                {{ $e['date']->format('H:i') }}
                                                @if(!empty($e['url']))
                                                    · <a href="{{ $e['url'] }}" target="_blank">ouvrir →</a>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<script>
document.getElementById('client-type').addEventListener('change', function() {
    const newType = this.value;
    fetch("{{ route('admin.clients.updateType', $client->id) }}", {
        method: 'PATCH',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: newType })
    })
    .then(r => r.json())
    .then(data => {
        const el = document.getElementById('type-status');
        el.innerHTML = data.success
            ? '<span class="text-success">Type mis à jour → ' + data.type + '</span>'
            : '<span class="text-danger">Erreur de mise à jour</span>';
    })
    .catch(() => {
        document.getElementById('type-status').innerHTML = '<span class="text-danger">Erreur serveur</span>';
    });
});
</script>
@endsection
