@extends('admin.layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Clients Auto Enchère</h1>
        <a href="{{ route('admin.export', 'enchere-clients') }}" class="btn btn-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <table class="table table-bordered">
        <thead>
            <tr>
                <th>#ID</th>
                <th>Nom</th>
                <th>Entreprise</th>
                <th>Email</th>
                <th>Téléphone</th>
                <th>Rôle</th>
                <th>Accès enchères</th>
                <th>Coins</th>
                <th>Date d’inscription</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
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
                <td><span class="text-muted small">Compte officiel</span></td>
            </tr>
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
                    <td>{{ $client->created_at->format('d/m/Y') }}</td>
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
                    <td colspan="10" class="text-center text-muted">Aucun client Auto Enchère pour le moment.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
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
