@extends('admin.layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h1 class="mb-0"><i class="bi bi-broadcast"></i> Journal des diffusions</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.whatsapp.pros.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-people"></i> Pros WhatsApp
            </a>
        </div>
    </div>

    {{-- Tuiles stats 7 derniers jours --}}
    <div class="row g-3 mb-4">
        @php
            $tiles = [
                ['label' => 'WhatsApp — envoyés',  'val' => $stats['wa_sent'],    'color' => 'success', 'icon' => 'bi-whatsapp'],
                ['label' => 'WhatsApp — échoués',  'val' => $stats['wa_failed'],  'color' => 'danger',  'icon' => 'bi-whatsapp'],
                ['label' => 'Facebook — envoyés',  'val' => $stats['fb_sent'],    'color' => 'success', 'icon' => 'bi-facebook'],
                ['label' => 'Facebook — échoués',  'val' => $stats['fb_failed'],  'color' => 'danger',  'icon' => 'bi-facebook'],
                ['label' => 'Pros actifs',         'val' => $stats['pros_total'], 'color' => 'primary', 'icon' => 'bi-people'],
            ];
        @endphp
        @foreach ($tiles as $t)
            <div class="col-6 col-md-4 col-lg">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body py-3">
                        <div class="d-flex align-items-center gap-2 text-muted small">
                            <i class="bi {{ $t['icon'] }}"></i> {{ $t['label'] }}
                        </div>
                        <div class="fs-3 fw-bold text-{{ $t['color'] }} mt-1">{{ number_format($t['val'], 0, ',', ' ') }}</div>
                        <div class="small text-muted">7 derniers jours</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Filtres --}}
    <form method="GET" class="card shadow-sm mb-3 border-0">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">Canal</label>
                    <select name="channel" class="form-select form-select-sm">
                        <option value="">Tous</option>
                        <option value="whatsapp" @selected($filters['channel'] === 'whatsapp')>WhatsApp</option>
                        <option value="facebook" @selected($filters['channel'] === 'facebook')>Facebook</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">Source</label>
                    <select name="subject_type" class="form-select form-select-sm">
                        <option value="">Toutes</option>
                        <option value="demande" @selected($filters['subject_type'] === 'demande')>Demande</option>
                        <option value="annonce" @selected($filters['subject_type'] === 'annonce')>Annonce</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">Statut</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">Tous</option>
                        <option value="sent"    @selected($filters['status'] === 'sent')>Envoyés</option>
                        <option value="failed"  @selected($filters['status'] === 'failed')>Échoués</option>
                        <option value="skipped" @selected($filters['status'] === 'skipped')>Ignorés</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">Téléphone</label>
                    <input type="text" name="phone" value="{{ $filters['phone'] }}" placeholder="+212…" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">Du</label>
                    <input type="date" name="from" value="{{ $filters['from'] }}" class="form-control form-control-sm">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1">Au</label>
                    <input type="date" name="to" value="{{ $filters['to'] }}" class="form-control form-control-sm">
                </div>
                <div class="col-12 d-flex gap-2 mt-2">
                    <button class="btn btn-primary btn-sm" type="submit"><i class="bi bi-funnel"></i> Filtrer</button>
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('admin.whatsapp.broadcasts.index') }}">Réinitialiser</a>
                </div>
            </div>
        </div>
    </form>

    {{-- Liste --}}
    <div class="card shadow-sm border-0">
        <div style="overflow-x:auto;">
            <table class="table table-hover table-sm mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th class="text-nowrap">Date</th>
                        <th>Canal</th>
                        <th>Source</th>
                        <th class="text-nowrap">Destinataire</th>
                        <th>Template</th>
                        <th>Statut</th>
                        <th>Erreur</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($broadcasts as $b)
                        <tr>
                            <td class="text-nowrap small" title="{{ $b->created_at->format('d/m/Y H:i:s') }}">
                                {{ $b->created_at->diffForHumans() }}
                            </td>
                            <td>
                                @if ($b->channel === 'whatsapp')
                                    <span class="badge bg-success"><i class="bi bi-whatsapp"></i> WhatsApp</span>
                                @else
                                    <span class="badge bg-primary"><i class="bi bi-facebook"></i> Facebook</span>
                                @endif
                            </td>
                            <td>
                                @if ($b->subject_type === 'demande')
                                    <a href="{{ url('admin/demandes') }}#demande-{{ $b->subject_id }}" class="text-decoration-none">
                                        <span class="badge bg-info-subtle text-info-emphasis">Demande #{{ $b->subject_id }}</span>
                                    </a>
                                @else
                                    <a href="{{ route('admin.annonces.show', $b->subject_id) }}" class="text-decoration-none">
                                        <span class="badge bg-warning-subtle text-warning-emphasis">Annonce #{{ $b->subject_id }}</span>
                                    </a>
                                @endif
                            </td>
                            <td class="small text-nowrap">
                                @if ($b->recipient_phone)
                                    <code>{{ $b->recipient_phone }}</code>
                                    @if ($b->recipient && $b->recipient->name)
                                        <div class="text-muted" style="font-size:11px;">{{ $b->recipient->name }}</div>
                                    @endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="small"><code>{{ $b->template_name ?: '—' }}</code></td>
                            <td>
                                @if ($b->status === 'sent')
                                    <span class="badge bg-success">envoyé</span>
                                @elseif ($b->status === 'failed')
                                    <span class="badge bg-danger">échec</span>
                                @else
                                    <span class="badge bg-secondary">{{ $b->status }}</span>
                                @endif
                            </td>
                            <td class="small text-muted" style="max-width:420px;">
                                @if ($b->error_code)
                                    <span class="badge bg-light text-dark border">{{ $b->error_code }}</span>
                                @endif
                                @if ($b->error_text)
                                    <span title="{{ $b->error_text }}" style="display:inline-block;max-width:380px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:middle;">{{ \Illuminate\Support\Str::limit($b->error_text, 120) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Aucune diffusion pour ces filtres.
                                @if (array_filter($filters))
                                    <div class="mt-2"><a href="{{ route('admin.whatsapp.broadcasts.index') }}" class="btn btn-sm btn-outline-secondary">Réinitialiser</a></div>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($broadcasts->hasPages())
            <div class="card-footer bg-white">
                {{ $broadcasts->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
