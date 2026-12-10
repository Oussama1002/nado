@extends('admin.layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Clients Auto Enchère</h1>
        <a href="{{ route('admin.export', 'enchere-clients') }}" class="btn btn-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
    </div>


    <style>
        .enchere-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .enchere-table { width: auto; min-width: 100%; }
        .enchere-table thead th { white-space: nowrap; vertical-align: middle; background:#f8f9fa; }
        .enchere-table tbody td { vertical-align: middle; }
        .enchere-table td.col-activity { min-width: 220px; }
        .enchere-table td.col-nowrap, .enchere-table th.col-nowrap { white-space: nowrap; }
    </style>

    <div class="enchere-table-wrap">
    <table class="table table-bordered enchere-table">
        <thead>
            <tr>
                <th class="col-nowrap">#ID</th>
                <th>Nom</th>
                <th>Entreprise</th>
                <th>Email</th>
                <th class="col-nowrap">Téléphone</th>
                <th>Rôle</th>
                <th>Accès enchères</th>
                <th>Coins</th>
                <th class="col-nowrap">Inscription</th>
                <th class="col-nowrap">Dernière connexion</th>
                <th style="min-width:220px;">Activité</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @if(($role ?? null) !== 'acheteur')
            <tr style="background:#fff7ed;">
                <td><span class="badge" style="background:#0f172a;color:#fff;">NADO</span></td>
                <td><strong>NADO.ma</strong></td>
                <td>NADO</td>
                <td>contact@nado.ma</td>
                <td>07 70 08 00 09</td>
                <td><span class="badge" style="background:#F37021;color:#fff;">Vendeur</span></td>
                <td><span class="badge" style="background:#16a34a;color:#fff;">Validé</span></td>
                <td class="text-center">
                    <span class="badge bg-primary">∞</span>
                    <div class="mt-1"><small class="text-muted">Illimité</small></div>
                </td>
                <td>—</td>
                <td>—</td>
                <td><span class="text-muted small">—</span></td>
                <td><span class="text-muted small">Compte officiel</span></td>
            </tr>
            @endif
            @forelse ($clients as $client)
                <tr>
                    <td>{{ $client->id }}</td>
                    <td>{{ $client->name }}</td>
                    <td>{{ $client->company ?? '-' }}</td>
                    <td>{{ $client->email }}</td>
                    <td>{{ $client->phone ?? '-' }}</td>
                    <td>
                        @if ($client->ae_role === 'vendeur')
                            <span class="badge" style="background:#F37021;color:#fff;">Vendeur</span>
                        @elseif ($client->ae_role === 'acheteur')
                            <span class="badge" style="background:#1459DD;color:#fff;">Acheteur</span>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        @if ($client->ae_approved)
                            <span class="badge" style="background:#16a34a;color:#fff;">Validé</span>
                        @else
                            <span class="badge" style="background:#f59e0b;color:#fff;">En attente</span>
                        @endif
                        <button type="button"
                                onclick="aeApprove('{{ route('admin.nadoautoenchere.clients.approve', $client->id) }}')"
                                class="btn btn-sm {{ $client->ae_approved ? 'btn-outline-secondary' : 'btn-success' }}">
                            {{ $client->ae_approved ? 'Retirer' : 'Valider' }}
                        </button>
                    </td>
                    <td class="text-center">
                        <div>
                            <span class="badge bg-primary">
                                {{ $client->unlimited_tokens ? '∞' : number_format((int) $client->tokens_balance, 0, ',', ' ') }}
                            </span>
                        </div>
                        <div class="form-check form-switch d-inline-block mt-1" title="Accès illimité à toutes les fonctions payantes">
                            <input class="form-check-input unlimited-toggle" type="checkbox"
                                   data-id="{{ $client->id }}"
                                   {{ $client->unlimited_tokens ? 'checked' : '' }}>
                            <small class="unlimited-label text-muted">{{ $client->unlimited_tokens ? 'Illimité' : 'Standard' }}</small>
                        </div>
                    </td>
                    <td class="col-nowrap">{{ $client->created_at->format('d/m/Y') }}</td>
                    <td class="col-nowrap">
                        @if($client->last_login_at)
                            <small title="{{ $client->last_login_at->format('d/m/Y H:i') }}">
                                {{ $client->last_login_at->diffForHumans() }}
                                <span class="text-muted d-block" style="font-size:11px;">({{ (int) $client->login_count }} connexion{{ ((int)$client->login_count) > 1 ? 's' : '' }})</span>
                            </small>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td class="col-activity">
                        @php $s = $stats[$client->id] ?? []; @endphp
                        <div class="d-flex flex-wrap gap-1" style="max-width:260px;">
                            @if(($s['annonces'] ?? 0) > 0)
                                <span class="badge bg-primary" title="Annonces déposées"><i class="bi bi-car-front"></i> {{ $s['annonces'] }}</span>
                            @endif
                            @if(($s['demandes'] ?? 0) > 0)
                                <span class="badge bg-info" title="Demandes acheteur"><i class="bi bi-megaphone"></i> {{ $s['demandes'] }}</span>
                            @endif
                            @if(($s['estimations'] ?? 0) > 0)
                                <span class="badge bg-secondary" title="Estimations"><i class="bi bi-calculator"></i> {{ $s['estimations'] }}</span>
                            @endif
                            @if(($s['reprises'] ?? 0) > 0)
                                <span class="badge bg-warning text-dark" title="Reprises"><i class="bi bi-arrow-left-right"></i> {{ $s['reprises'] }}</span>
                            @endif
                            @if(($s['financements'] ?? 0) > 0)
                                <span class="badge bg-success" title="Financements"><i class="bi bi-cash-coin"></i> {{ $s['financements'] }}</span>
                            @endif
                            @if(($s['legal_checks'] ?? 0) > 0)
                                <span class="badge bg-dark" title="Vérifs légales"><i class="bi bi-shield-check"></i> {{ $s['legal_checks'] }}</span>
                            @endif
                            @if(($s['encheres'] ?? 0) > 0)
                                <span class="badge bg-danger" title="Enchères placées"><i class="bi bi-hammer"></i> {{ $s['encheres'] }}</span>
                            @endif
                            @if(($s['propositions'] ?? 0) > 0)
                                <span class="badge bg-info" title="Propositions sur demandes"><i class="bi bi-chat-left-text"></i> {{ $s['propositions'] }}</span>
                            @endif
                            @if(array_sum($s) === 0)
                                <span class="text-muted" style="font-size:12px;">Aucune activité</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <a href="{{ route('admin.clients.show', $client->id) }}" class="btn btn-info btn-sm">Voir</a>
                        @if(admin_can('clients','delete'))
                        <form action="{{ route('admin.clients.destroy', $client->id) }}" method="POST"
                            onsubmit="return confirm('Supprimer ce client ?')" style="display:inline;">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-danger">Supprimer</button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" class="text-center text-muted">Aucun client Auto Enchère pour le moment.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>
<script>
// Valider/retirer l'accès enchères : récupère un jeton CSRF frais avant de
// soumettre (évite le 419 « page expirée » quand le jeton de la page est périmé).
function aeApprove(url) {
    fetch('{{ route('csrf.token') }}', { credentials: 'same-origin', cache: 'no-store' })
        .then(r => r.json())
        .then(d => {
            const f = document.createElement('form');
            f.method = 'POST';
            f.action = url;
            const t = document.createElement('input');
            t.type = 'hidden';
            t.name = '_token';
            t.value = d.token;
            f.appendChild(t);
            document.body.appendChild(f);
            f.submit();
        })
        .catch(() => { alert('Erreur réseau, réessayez.'); });
}

document.querySelectorAll('.unlimited-toggle').forEach(checkbox => {
    checkbox.addEventListener('change', function () {
        const el        = this;
        const clientId  = el.dataset.id;
        const unlimited = el.checked ? 1 : 0;
        const label     = el.closest('.form-check').querySelector('.unlimited-label');

        fetch('{{ route('csrf.token') }}', { credentials: 'same-origin', cache: 'no-store' })
            .then(r => r.json())
            .then(tok => fetch(`/admin/clients/${clientId}/unlimited`, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': tok.token,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ unlimited })
            }))
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok || !data.success) {
                    throw new Error(data.message || ('HTTP ' + res.status));
                }
                if (label) label.textContent = data.unlimited ? 'Illimité' : 'Standard';
            })
            .catch(err => {
                alert('Erreur lors de la mise à jour : ' + err.message);
                el.checked = !el.checked;
            });
    });
});

document.querySelectorAll('.verify-toggle').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        const clientId = this.dataset.id;
        const verified = this.checked ? 1 : 0;

        fetch(`/admin/clients/${clientId}/verify`, {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ verified })
        })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                alert('Erreur lors de la mise à jour.');
                this.checked = !this.checked;
            }
        })
        .catch(() => {
            alert('Erreur réseau.');
            this.checked = !this.checked;
        });
    });
});
</script>
@endsection
