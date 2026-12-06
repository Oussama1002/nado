@extends('admin.layouts.app')

@section('content')
<div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h3 class="mb-0"><i class="bi bi-activity text-success"></i> WhatsApp — Diagnostic notifications</h3>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.whatsapp.templates.index') }}" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Modèles
        </a>
    </div>
</div>

@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

<div class="page-content">
<div class="card">
<div class="card-body">

    <p class="text-muted">
        Cette page envoie un <strong>template approuvé</strong> à un numéro de test pour vérifier
        que les notifications WhatsApp automatiques fonctionnent. Les notifs listées ici sont celles
        déclenchées par l'application (pas via la boîte de réception).
    </p>

    @if(! $metaOk)
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle"></i>
            Impossible de lire les statuts Meta : {{ $metaError }}
        </div>
    @endif

    {{-- Résultat du dernier envoi de test --}}
    @if($lastResult)
        <div class="alert {{ $lastResult['ok'] ? 'alert-success' : 'alert-danger' }}">
            <div class="d-flex align-items-start gap-2">
                <i class="bi {{ $lastResult['ok'] ? 'bi-check-circle' : 'bi-exclamation-circle' }} fs-5"></i>
                <div style="flex:1;">
                    <strong>{{ $lastResult['ok'] ? 'Envoi accepté par Meta' : 'Envoi refusé' }}</strong>
                    &middot; <code>{{ $lastResult['template'] }}</code>
                    ({{ $lastResult['language'] }}) → <code>{{ $lastResult['phone'] }}</code>
                    &middot; <span class="small text-muted">{{ $lastResult['sent_at'] }}</span>
                    @if($lastResult['ok'])
                        <div class="small mt-1">
                            wamid : <code>{{ $lastResult['wamid'] }}</code><br>
                            <em>Meta a accepté le message. Vérifiez que WhatsApp sur le téléphone de test l'a bien reçu
                            — si c'est le cas, les notifications automatiques correspondantes fonctionnent.</em>
                        </div>
                    @else
                        <div class="small mt-1" style="white-space:pre-wrap;">{{ $lastResult['error'] }}</div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Template &amp; usage</th>
                    <th style="width:140px;">Status Meta</th>
                    <th style="width:460px;">Envoyer un test</th>
                </tr>
            </thead>
            <tbody>
            @foreach($templates as $name => $t)
                @php
                    $status = $metaStatus[$name] ?? [];
                @endphp
                <tr>
                    <td>
                        <div><strong>{{ $t['label'] }}</strong></div>
                        <div class="small text-muted">{{ $t['used_by'] }}</div>
                        <div class="small text-muted mt-1">
                            Variables : {{ implode(' · ', $t['variables']) }}
                        </div>
                    </td>
                    <td>
                        @if(empty($status))
                            <span class="badge bg-secondary">inconnu</span>
                        @else
                            @foreach($status as $lang => $s)
                                @php
                                    $color = match($s) {
                                        'APPROVED' => 'success',
                                        'PENDING'  => 'warning',
                                        'REJECTED' => 'danger',
                                        default    => 'secondary',
                                    };
                                @endphp
                                <div><span class="badge bg-{{ $color }}">{{ $lang }} · {{ $s }}</span></div>
                            @endforeach
                        @endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.whatsapp.templates.diagnostics.run') }}" class="d-flex flex-column gap-2">
                            @csrf
                            <input type="hidden" name="template" value="{{ $name }}">
                            <div class="d-flex gap-2">
                                <input type="tel" name="phone" class="form-control form-control-sm"
                                       placeholder="+2126XXXXXXXX" required
                                       value="{{ old('phone') }}">
                                <select name="language" class="form-select form-select-sm" style="width:90px;">
                                    <option value="fr">fr</option>
                                    <option value="ar">ar</option>
                                    <option value="en">en</option>
                                </select>
                            </div>
                            @foreach($t['variables'] as $i => $label)
                                <input type="text" name="variables[]" class="form-control form-control-sm"
                                       placeholder="{{ $label }}"
                                       value="{{ $t['sample'][$i] ?? '' }}">
                            @endforeach
                            <button type="submit" class="btn btn-sm btn-success">
                                <i class="bi bi-send"></i> Envoyer test
                            </button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="alert alert-info mt-3">
        <strong><i class="bi bi-info-circle"></i> Comment lire ce diagnostic</strong>
        <ul class="small mb-0 mt-2">
            <li><strong>Status Meta = APPROVED</strong> + envoi « accepté par Meta » + message reçu sur le téléphone = la notification fonctionne de bout en bout.</li>
            <li><strong>Status ≠ APPROVED</strong> → la notification sera rejetée par Meta en production, quel que soit le code. Faites approuver le template dans Meta Business.</li>
            <li><strong>Accepté par Meta mais pas reçu sur le téléphone</strong> → vérifiez que le numéro de test est valide, qu'il n'a pas bloqué WhatsApp Business, et que la langue du template est bien celle demandée.</li>
            <li><strong>« Identifiants Meta manquants »</strong> → renseignez Phone Number ID &amp; Access Token dans <a href="{{ route('admin.settings.group', 'whatsapp') }}">Paramètres → WhatsApp</a>.</li>
        </ul>
    </div>

</div>
</div>
</div>
@endsection
