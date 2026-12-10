@extends('admin.layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Liste des Clients</h1>
        <a href="{{ route('admin.export', 'clients') }}" class="btn btn-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
    </div>


    <style>
        .clients-table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .clients-table { width: auto; min-width: 100%; }
        .clients-table thead th { white-space: nowrap; vertical-align: middle; background:#f8f9fa; }
        .clients-table tbody td { vertical-align: middle; }
        .clients-table td.col-activity { min-width: 220px; }
        .clients-table td.col-nowrap, .clients-table th.col-nowrap { white-space: nowrap; }
    </style>

    <div class="clients-table-wrap">
    <table class="table table-bordered clients-table">
        <thead>
            <tr>
                <th class="col-nowrap">#ID</th>
                <th>Nom</th>
                <th>Email</th>
                <th class="col-nowrap">Téléphone</th>
                <th>Type</th>
                <th>Rôle enchère</th>
                <th>Entreprise</th>
                <th class="col-nowrap">Inscription</th>
                <th class="col-nowrap">Dernière connexion</th>
                <th style="min-width:220px;">Activité</th>
                <th>Coins</th>
                <th class="col-nowrap">Accès illimité</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($clients as $client)
                <tr>
                    <td>{{ $client->id }}</td>
                    <td>{{ $client->name }}</td>
                    <td>{{ $client->email }}</td>
                                        <td class="col-nowrap">{{ $client->phone ?? '-' }}</td>
                    <td>{{ $client->type ?? '-' }}</td>
                    <td>{{ $client->ae_role ? ucfirst($client->ae_role) : '-' }}</td>
                    <td>{{ $client->company ?: '-' }}</td>
                    <td class="col-nowrap"><small>{{ $client->created_at->format('d/m/Y') }}</small></td>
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
                    <td class="text-center">
                        <span class="badge bg-primary" style="font-size:13px;">
                            {{ $client->unlimited_tokens ? '∞' : number_format((int) $client->tokens_balance, 0, ',', ' ') }}
                        </span>
                    </td>
                    <td class="text-center">
                        <div class="form-check form-switch d-inline-block" title="Accès illimité à toutes les fonctions payantes">
                            <input class="form-check-input unlimited-toggle" type="checkbox"
                                   data-id="{{ $client->id }}"
                                   {{ $client->unlimited_tokens ? 'checked' : '' }}>
                        </div>
                        <span class="unlimited-label badge {{ $client->unlimited_tokens ? 'bg-success' : 'bg-secondary' }}">
                            {{ $client->unlimited_tokens ? 'Illimité' : 'Standard' }}
                        </span>
                    </td>
                    <td>
                        <form action="{{ route('admin.clients.destroy', $client->id) }}" method="POST"
                            onsubmit="return confirm('Supprimer ce client ?')">
                            @csrf
                            @method('DELETE')
                            @if(admin_can('clients','delete'))<button class="btn btn-sm btn-danger">Supprimer</button>@endif
                                                <a href="{{ route('admin.clients.show', $client->id) }}" class="btn btn-info btn-sm">Voir</a>

                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>
</div>
<script>
document.querySelectorAll('.unlimited-toggle').forEach(checkbox => {
    checkbox.addEventListener('change', function () {
        const el        = this;
        const clientId  = el.dataset.id;
        const unlimited = el.checked ? 1 : 0;
        const label     = el.closest('td').querySelector('.unlimited-label');

        // Jeton CSRF frais (le jeton de page peut être périmé → 419).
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
                if (label) {
                    label.textContent = data.unlimited ? 'Illimité' : 'Standard';
                    label.classList.toggle('bg-success', data.unlimited);
                    label.classList.toggle('bg-secondary', !data.unlimited);
                }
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
                this.checked = !this.checked; // revert if fail
            }
        })
        .catch(() => {
            alert('Erreur réseau.');
            this.checked = !this.checked; // revert if fail
        });
    });
});
</script>

@endsection
