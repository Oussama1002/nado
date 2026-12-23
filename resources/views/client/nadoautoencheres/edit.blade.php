@extends('layouts.client')

{{-- Édition, par le vendeur, d'un véhicule Auto Enchère (NadoAutoEnchere).
     Seuls les champs descriptifs sont modifiables (cf. ClientNadoAutoEnchereController::EDITABLE) ;
     prix d'enchère, statut, dates et photos restent gérés par l'admin. --}}
@section('client_title', __('messages.cannonce.veh_edit_title'))
@section('client_subtitle', __('messages.cannonce.veh_edit_subtitle'))
@section('client_content')
<div class="container">
@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $e)
                <li>{{ $e }}</li>
            @endforeach
        </ul>
    </div>
@endif

    <form action="{{ route('client.nadoautoencheres.update', $vehicule->id) }}" method="POST">
        @csrf
        @method('PUT')

        {{-- SECTION 1 : Informations générales --}}
        <h4 class="mt-4">{{ __('messages.cannonce.sec_general') }}</h4>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label for="titre">{{ __('messages.cannonce.title') }}</label>
                <input type="text" name="titre" id="titre" class="form-control" maxlength="255"
                       value="{{ old('titre', $vehicule->titre) }}" required>
            </div>
            <div class="col-md-6 mb-3">
                <label for="prix">{{ __('messages.cannonce.price') }}</label>
                <input type="number" name="prix" id="prix" class="form-control" min="0" step="1"
                       value="{{ old('prix', $vehicule->prix) }}" required>
            </div>
        </div>

        {{-- SECTION 2 : Véhicule --}}
        <h4 class="mt-4">{{ __('messages.cannonce.sec_vehicle') }}</h4>
        <div class="row">
            <div class="col-md-4 mb-3">
                <label for="brand-select">{{ __('messages.ventemodal.marque') }}</label>
                <select name="mark" id="brand-select" class="form-control" required>
                    <option value="">{{ __('messages.cannonce.choose_brand') }}</option>
                    @foreach($brands as $brand)
                        <option value="{{ $brand->id }}" @selected((string) old('mark', $vehicule->mark) === (string) $brand->id)>
                            {{ $brand->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label for="model-select">{{ __('messages.ventemodal.modele') }}</label>
                <select name="modele" id="model-select" class="form-control" required>
                    <option value="">{{ __('messages.cannonce.select_model') }}</option>
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label for="color">{{ __('messages.cannonce.color') }}</label>
                <select name="colors" id="color" class="form-control">
                    <option value="">{{ __('messages.cannonce.select_color') }}</option>
                    @foreach($colors as $color)
                        <option value="{{ $color->name }}" @selected(old('colors', $vehicule->colors) == $color->name)>
                            {{ $color->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label for="km">{{ __('messages.cannonce.km') }}</label>
                <input type="number" name="km" id="km" class="form-control" min="0" step="1"
                       value="{{ old('km', $vehicule->km) }}">
            </div>

            <div class="col-md-4 mb-3">
                <label for="cv">{{ __('messages.cannonce.cv') }}</label>
                <select name="cv" id="cv" class="form-control">
                    <option value="">{{ __('messages.cannonce.select') }}</option>
                    @for ($i = 2; $i <= 60; $i++)
                        <option value="{{ $i }}" @selected((string) old('cv', $vehicule->cv) === (string) $i)>{{ $i }}</option>
                    @endfor
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label for="nb_Door">{{ __('messages.cannonce.doors') }}</label>
                <select name="nb_Door" id="nb_Door" class="form-control">
                    <option value="">{{ __('messages.cannonce.select') }}</option>
                    @for ($i = 2; $i <= 6; $i++)
                        <option value="{{ $i }}" @selected((string) old('nb_Door', $vehicule->nb_Door) === (string) $i)>{{ $i }}</option>
                    @endfor
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label for="year">{{ __('messages.ventemodal.year') }}</label>
                <select name="year" id="year" class="form-control">
                    <option value="">{{ __('messages.cannonce.select_year') }}</option>
                    @for ($y = now()->year + 1; $y >= 1950; $y--)
                        <option value="{{ $y }}" @selected((string) old('year', $vehicule->year) === (string) $y)>{{ $y }}</option>
                    @endfor
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label for="origine">{{ __('messages.ventemodal.origin') }}</label>
                <select name="origine" id="origine" class="form-control">
                    <option value="">{{ __('messages.cannonce.select') }}</option>
                    @foreach (['dédouané' => __('messages.ventemodal.origin_cleared'), 'WW au Maroc' => __('messages.ventemodal.origin_ww'), 'importé neuf' => 'Importé neuf', 'pas encore dédouané' => 'Pas encore dédouané'] as $val => $label)
                        <option value="{{ $val }}" @selected(old('origine', $vehicule->origine) === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label for="premiere_main">{{ __('messages.cannonce.first_main') }}</label>
                <select name="premiere_main" id="premiere_main" class="form-control">
                    <option value="">{{ __('messages.cannonce.select') }}</option>
                    <option value="1" @selected((string) old('premiere_main', $vehicule->premiere_main) === '1')>{{ __('messages.nadoae.yes') }}</option>
                    <option value="0" @selected((string) old('premiere_main', $vehicule->premiere_main) === '0')>{{ __('messages.nadoae.no') }}</option>
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label for="carburant">{{ __('messages.ventemodal.fuel') }}</label>
                <select name="carburant" id="carburant" class="form-control">
                    <option value="">{{ __('messages.cannonce.select') }}</option>
                    @foreach (['diesel' => 'fuel_diesel', 'essence' => 'fuel_essence', 'hybride' => 'fuel_hybrid', 'electrique' => 'fuel_electric'] as $val => $key)
                        <option value="{{ $val }}" @selected(old('carburant', $vehicule->carburant) === $val)>{{ __('messages.ventemodal.'.$key) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label for="box">{{ __('messages.ventemodal.box') }}</label>
                <select name="box" id="box" class="form-control">
                    <option value="">{{ __('messages.cannonce.select') }}</option>
                    <option value="automatique" @selected(old('box', $vehicule->box) === 'automatique')>{{ __('messages.ventemodal.box_auto') }}</option>
                    <option value="manuelle" @selected(old('box', $vehicule->box) === 'manuelle')>{{ __('messages.ventemodal.box_manual') }}</option>
                </select>
            </div>

            <div class="col-md-4 mb-3">
                <label for="city">{{ __('messages.ventemodal.city') }}</label>
                <select name="city" id="city" class="form-control" required>
                    <option value="">{{ __('messages.cannonce.select_city') }}</option>
                    @foreach ($villes as $ville)
                        <option value="{{ $ville->name }}" @selected(old('city', $vehicule->city) == $ville->name)>{{ $ville->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- SECTION 3 : Équipements (colonnes réelles du véhicule, libellés messages.equip) --}}
        @if (count($equipments))
            <h4 class="mt-4">{{ __('messages.cannonce.options') }}</h4>
            <div class="mb-2">
                <input type="checkbox" id="checkAllOptions" class="form-check-input">
                <label for="checkAllOptions" class="form-check-label fw-bold text-primary">{{ __('messages.cannonce.select_all') }}</label>
            </div>
            <div class="row">
                @foreach ($equipments as $field)
                    <div class="col-md-3 mb-2 form-check">
                        <input type="checkbox" class="form-check-input option-checkbox"
                               id="eq_{{ $field }}" name="{{ $field }}" value="1"
                               @checked(old($field, $vehicule->$field))>
                        <label class="form-check-label" for="eq_{{ $field }}">{{ __('messages.equip.'.$field) }}</label>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="mt-4">
            <button type="submit" class="btn btn-success">{{ __('messages.cannonce.update_btn') }}</button>
            <a href="{{ route('client.dashboard') }}" class="btn btn-secondary">{{ __('messages.cannonce.cancel') }}</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var brandSelect = document.getElementById('brand-select');
    var modelSelect = document.getElementById('model-select');
    var placeholder = @json(__('messages.cannonce.select_model'));
    var initialModel = @json((string) old('modele', $vehicule->modele));

    function loadModels(brandId, selectedId) {
        modelSelect.innerHTML = '<option value="">' + placeholder + '</option>';
        if (!brandId) return;

        fetch('/client/models-by-brand/' + encodeURIComponent(brandId), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function (models) {
                models.forEach(function (m) {
                    var opt = document.createElement('option');
                    opt.value = m.id;
                    opt.textContent = m.name;
                    if (selectedId && String(selectedId) === String(m.id)) opt.selected = true;
                    modelSelect.appendChild(opt);
                });
            })
            .catch(function (e) { console.error('Chargement des modèles impossible', e); });
    }

    brandSelect.addEventListener('change', function () { loadModels(this.value, null); });
    loadModels(brandSelect.value, initialModel);

    var checkAll = document.getElementById('checkAllOptions');
    if (checkAll) {
        var boxes = Array.prototype.slice.call(document.querySelectorAll('input.option-checkbox'));
        checkAll.checked = boxes.length > 0 && boxes.every(function (b) { return b.checked; });
        checkAll.addEventListener('change', function () {
            boxes.forEach(function (b) { b.checked = checkAll.checked; });
        });
    }
});
</script>
@endsection
