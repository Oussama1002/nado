@extends('admin.layouts.app')

@section('content')
<div id="main-content">
    <div class="page-heading d-flex justify-content-between align-items-center">
        <div>
            <h3>Pros WhatsApp — Carnet de diffusion</h3>
            <p class="text-muted mb-0" style="font-size:14px;">
                Carnet unique des professionnels à notifier par WhatsApp (template Meta). Utilisé
                aujourd'hui pour les nouvelles demandes acheteurs, et demain pour pousser des annonces
                ou des enchères à ces mêmes numéros.
                <a href="{{ route('admin.settings.group','demandes') }}">Paramètres de diffusion →</a>
            </p>
        </div>
        <a href="{{ route('admin.whatsapp.pros.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Ajouter un Pro
        </a>
    </div>

    <div class="page-content">
        <section class="row">
            <div class="col-12">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                <div class="card">
                    <div class="card-body p-0">
                        <table class="table table-striped mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Nom</th>
                                    <th>Numéro</th>
                                    <th>Ville</th>
                                    <th>Spécialité</th>
                                    <th class="text-center">Diffusions</th>
                                    <th class="text-center">Dernière</th>
                                    <th class="text-center">Actif</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recipients as $r)
                                    <tr>
                                        <td><strong>{{ $r->name ?: '—' }}</strong></td>
                                        <td><span style="font-family:monospace;">{{ $r->phone }}</span></td>
                                        <td>{{ $r->city ?: '—' }}</td>
                                        <td>{{ $r->specialty ?: '—' }}</td>
                                        <td class="text-center">{{ (int) $r->broadcast_count }}</td>
                                        <td class="text-center">
                                            {{ $r->last_broadcast_at ? $r->last_broadcast_at->diffForHumans() : '—' }}
                                        </td>
                                        <td class="text-center">
                                            <form method="POST" action="{{ route('admin.whatsapp.pros.toggle', $r->id) }}" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm {{ $r->active ? 'btn-success' : 'btn-secondary' }}">
                                                    {{ $r->active ? 'ON' : 'OFF' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('admin.whatsapp.pros.edit', $r->id) }}" class="btn btn-sm btn-outline-primary">Éditer</a>
                                            <form method="POST" action="{{ route('admin.whatsapp.pros.destroy', $r->id) }}" class="d-inline"
                                                  onsubmit="return confirm('Supprimer ce Pro de la liste de diffusion ?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="text-center text-muted py-4">
                                        Aucun Pro dans la liste. Ajoutez-en un pour activer la diffusion.
                                    </td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-3">{{ $recipients->links() }}</div>
            </div>
        </section>
    </div>
</div>
@endsection
