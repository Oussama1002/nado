@extends('admin.layouts.app')

@section('content')
<div id="main-content">
    <div class="page-heading">
        <h3>{{ $recipient->exists ? 'Modifier un Pro' : 'Ajouter un Pro' }}</h3>
    </div>
    <div class="page-content">
        <section class="row">
            <div class="col-12 col-md-8">
                <div class="card">
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ $recipient->exists
                                ? route('admin.whatsapp.pros.update', $recipient->id)
                                : route('admin.whatsapp.pros.store') }}">
                            @csrf
                            @if($recipient->exists) @method('PUT') @endif

                            <div class="mb-3">
                                <label class="form-label">Nom / libellé</label>
                                <input type="text" name="name" class="form-control"
                                       value="{{ old('name', $recipient->name) }}"
                                       placeholder="ex. Garage El Harti — Casablanca">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Numéro WhatsApp <span class="text-danger">*</span></label>
                                <input type="tel" name="phone" class="form-control"
                                       value="{{ old('phone', $recipient->phone) }}"
                                       placeholder="+212 6XX XX XX XX" required>
                                <small class="text-muted">Format marocain : +212 6…, +212 5…, ou 06… / 05… / 07…</small>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Ville</label>
                                    <input type="text" name="city" class="form-control"
                                           value="{{ old('city', $recipient->city) }}" placeholder="Casablanca">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Spécialité / marques</label>
                                    <input type="text" name="specialty" class="form-control"
                                           value="{{ old('specialty', $recipient->specialty) }}"
                                           placeholder="BMW, Audi, Mercedes">
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Notes (interne)</label>
                                <textarea name="notes" rows="2" class="form-control">{{ old('notes', $recipient->notes) }}</textarea>
                            </div>

                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="active" id="active" value="1"
                                       {{ old('active', $recipient->active ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="active">Actif (reçoit les diffusions)</label>
                            </div>

                            <div>
                                <button type="submit" class="btn btn-primary">
                                    {{ $recipient->exists ? 'Enregistrer' : 'Ajouter' }}
                                </button>
                                <a href="{{ route('admin.whatsapp.pros.index') }}" class="btn btn-outline-secondary">Annuler</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection
