@extends('admin.layouts.app')

@section('title', 'Nouveau PV de réception | nado.ma')

@section('content')
<div id="main-content">
    <div class="page-heading">
        <h3>
            Nouveau PV de réception
            <small class="text-muted" style="font-size:14px;">
                — {{ optional($ad->brand)->name ?? $ad->mark }}
                {{ optional($ad->modeleRelation)->name ?? $ad->modele }}
                ({{ $ad->year ?? '—' }})
            </small>
        </h3>
    </div>

    <style>
        .pv-wrap { background:#fff; border:1px solid #e5e7eb; border-radius:10px; padding:20px; max-width:1100px; }
        .pv-section { margin-bottom:24px; }
        .pv-section-title { font-size:15px; font-weight:700; color:#0f172a; margin:0 0 12px; border-bottom:1px solid #e5e7eb; padding-bottom:8px; }
        .form-row { display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:14px; }
        .form-label { font-weight:600; font-size:13px; color:#334155; }
        .cat-card { border:1px solid #e5e7eb; border-radius:8px; padding:14px; background:#fafafa; margin-bottom:10px; }
        .cat-head { display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; flex-wrap:wrap; gap:8px; }
        .cat-title { font-weight:600; color:#0f172a; font-size:15px; }
        .toggle-group { display:inline-flex; background:#fff; border-radius:999px; border:1px solid #e2e8f0; padding:3px; }
        .toggle-group input { display:none; }
        .toggle-group label { padding:5px 14px; border-radius:999px; cursor:pointer; font-size:13px; font-weight:600; color:#64748b; margin:0; transition:all .15s; }
        .toggle-group input:checked + label.ok  { background:#22c55e; color:#fff; }
        .toggle-group input:checked + label.ano { background:#ef4444; color:#fff; }
        .group-head { font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; color:#1459DD; margin:18px 0 8px; padding-bottom:6px; border-bottom:1px solid #e5e7eb; display:flex; align-items:center; }
        .group-dot { display:inline-block; width:8px; height:8px; border-radius:50%; background:#1459DD; margin-right:8px; }
        .pv-actions { display:flex; justify-content:space-between; align-items:center; margin-top:20px; gap:10px; flex-wrap:wrap; }
    </style>

    <div class="page-content">
        <section class="section">

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul style="margin:0; padding-left:20px;">
                        @foreach ($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('admin.annonces.fiche.pv.store', $ad->id) }}"
                  method="POST" enctype="multipart/form-data" class="pv-wrap">
                @csrf

                {{-- Infos générales --}}
                <div class="pv-section">
                    <h3 class="pv-section-title"><i class="bi bi-person-badge"></i> Inspecteur & date</h3>
                    <div class="form-row">
                        <div>
                            <label class="form-label">Nom de l'inspecteur *</label>
                            <input type="text" name="inspector_name" class="form-control" required
                                   value="{{ old('inspector_name') }}" placeholder="Nom et prénom de l'inspecteur">
                        </div>
                        <div>
                            <label class="form-label">Date d'inspection</label>
                            <input type="datetime-local" name="inspected_at" class="form-control"
                                   value="{{ old('inspected_at', now()->format('Y-m-d\TH:i')) }}">
                        </div>
                    </div>
                </div>

                {{-- Photos générales --}}
                <div class="pv-section">
                    <h3 class="pv-section-title"><i class="bi bi-images"></i> Photos générales (3 max)</h3>
                    <input type="file" name="photos_generales[]" accept="image/*" multiple
                           class="form-control" onchange="limitTo(this, 3)">
                    <small class="text-muted">JPG, PNG ou WEBP — 6 Mo max par photo.</small>
                </div>

                {{-- Postes de contrôle groupés --}}
                <div class="pv-section">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:12px;">
                        <h3 class="pv-section-title" style="margin:0; border:none; padding:0;">
                            <i class="bi bi-list-check"></i> Postes de contrôle
                            <small style="color:#64748b; font-size:12px; font-weight:400;">({{ count(\App\Models\VehicleInspection::CATEGORIES) }} postes)</small>
                        </h3>
                        <div style="display:flex; gap:6px;">
                            <button type="button" class="btn btn-sm btn-outline-success" onclick="setAllStatus('ok')">
                                <i class="bi bi-check-all"></i> Tout OK
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="setAllStatus('ano')">
                                <i class="bi bi-exclamation-circle"></i> Tout Anomalie
                            </button>
                        </div>
                    </div>

                    @foreach (\App\Models\VehicleInspection::categoriesByGroup() as $groupLabel => $items)
                        <div class="group-head">
                            <span class="group-dot"></span>{{ $groupLabel }}
                            <small style="color:#94a3b8; font-weight:400; margin-left:6px;">({{ count($items) }})</small>
                        </div>
                        @foreach ($items as $key => $meta)
                            <div class="cat-card">
                                <div class="cat-head">
                                    <div class="cat-title">{{ $meta['icon'] }} {{ $meta['label'] }}</div>
                                    <div class="toggle-group">
                                        <input type="radio" name="category[{{ $key }}][status]" id="{{ $key }}_ok" value="ok"
                                               {{ old("category.$key.status", 'ok') === 'ok' ? 'checked' : '' }}>
                                        <label for="{{ $key }}_ok" class="ok">OK</label>

                                        <input type="radio" name="category[{{ $key }}][status]" id="{{ $key }}_ano" value="anomalie"
                                               {{ old("category.$key.status") === 'anomalie' ? 'checked' : '' }}>
                                        <label for="{{ $key }}_ano" class="ano">Anomalie</label>
                                    </div>
                                </div>
                                <textarea name="category[{{ $key }}][notes]" rows="2" class="form-control"
                                          placeholder="Notes pour {{ strtolower($meta['label']) }} (optionnel)">{{ old("category.$key.notes") }}</textarea>
                                <div style="margin-top:8px;">
                                    <label class="form-label" style="font-size:12px; font-weight:500;">Photos ({{ strtolower($meta['label']) }}, 2 max)</label>
                                    <input type="file" name="category_photos[{{ $key }}][]" accept="image/*" multiple
                                           class="form-control form-control-sm" onchange="limitTo(this, 2)">
                                </div>
                            </div>
                        @endforeach
                    @endforeach
                </div>

                {{-- Notes libres --}}
                <div class="pv-section">
                    <h3 class="pv-section-title"><i class="bi bi-chat-left-text"></i> Notes générales</h3>
                    <textarea name="notes_general" rows="3" class="form-control"
                              placeholder="Observations générales sur le véhicule (optionnel)">{{ old('notes_general') }}</textarea>
                </div>

                <div class="pv-actions">
                    <a href="{{ route('admin.annonces.fiche', $ad->id) }}" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Annuler
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2-circle"></i> Enregistrer le PV
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

<script>
    function limitTo(input, max) {
        if (input.files && input.files.length > max) {
            alert('Vous avez sélectionné ' + input.files.length + ' fichiers, mais ' + max + ' max sont autorisés.');
            input.value = '';
        }
    }
    // Coche OK ou Anomalie pour TOUS les postes d'un coup — utile pour un
    // véhicule 100 % conforme (clic sur « Tout OK ») ou pour bulk-flagger
    // avant de rectifier les postes concernés.
    function setAllStatus(which) {
        const suffix = which === 'ano' ? '_ano' : '_ok';
        document.querySelectorAll('input[type="radio"][id$="' + suffix + '"]').forEach(r => { r.checked = true; });
    }
</script>
@endsection
