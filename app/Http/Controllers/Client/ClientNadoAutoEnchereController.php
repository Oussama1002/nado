<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\NadoAutoEnchere;
use App\Models\Annonces;
use App\Models\Brand;
use App\Models\Modele;
use App\Models\Ville;
use App\Models\Color;
use Illuminate\Support\Facades\Schema;

class ClientNadoAutoEnchereController extends Controller
{
    public function index()
    {
        $client = Auth::guard('client')->user();

        // Get all encheres belonging to the authenticated client by phone
        $vehicules = NadoAutoEnchere::where('phone', $client->phone)->latest()->get();
        // Ses annonces classiques (même téléphone).
        $annonces  = Annonces::where('phone', $client->phone)->latest()->get();

        $brands = Brand::all();
        $cities = Ville::pluck('name');

        return view('client.nadoautoencheres.index', compact('vehicules', 'annonces', 'brands', 'cities'));
    }

    /**
     * Champs descriptifs que le VENDEUR peut modifier. Jamais : téléphone
     * (propriété), prix d'enchère (départ / réserve / courant / pas), statut,
     * gagnant, dates, active / verified — gérés par l'admin. L'ancien
     * update($request->all()) laissait un client s'auto-déclarer gagnant,
     * changer le prix de réserve ou se « vérifier ».
     */
    private const EDITABLE = [
        'titre', 'prix', 'mark', 'modele', 'year', 'km', 'carburant', 'box',
        'cv', 'nb_Door', 'origine', 'premiere_main', 'colors', 'city',
    ];

    /** Véhicule du client connecté (rattaché par téléphone), sinon 404. */
    private function ownedVehicule($id): NadoAutoEnchere
    {
        $client = Auth::guard('client')->user();

        return NadoAutoEnchere::where('phone', $client->phone)
            ->where('id', $id)
            ->firstOrFail();
    }

    /**
     * Une enchère en cours, terminée ou ayant reçu des offres ne peut plus être
     * modifiée ni supprimée par le vendeur (les acheteurs ont enchéri sur ces
     * informations ; supprimer orphelinerait leurs offres).
     */
    private function isLocked(NadoAutoEnchere $vehicule): bool
    {
        return in_array($vehicule->status, ['live', 'ended'], true)
            || ($vehicule->active && $vehicule->isLive())
            || $vehicule->bids()->exists();
    }

    /** Équipements (booléens) : clés traduites dans messages.equip ET colonnes réelles. */
    private function equipmentFields(NadoAutoEnchere $vehicule): array
    {
        $columns  = Schema::getColumnListing($vehicule->getTable());
        $fillable = $vehicule->getFillable();

        return array_values(array_filter(
            array_keys((array) trans('messages.equip', [], 'fr')),
            fn ($key) => in_array($key, $columns, true) && in_array($key, $fillable, true)
        ));
    }

    /** Show edit form */
    public function edit($id)
    {
        $vehicule = $this->ownedVehicule($id);

        if ($this->isLocked($vehicule)) {
            return redirect()->route('client.dashboard')
                ->with('error', __('messages.cannonce.veh_locked'));
        }

        return view('client.nadoautoencheres.edit', [
            'vehicule'   => $vehicule,
            'brands'     => Brand::orderBy('name')->get(),
            'colors'     => Color::orderBy('name')->get(),
            'villes'     => Ville::orderBy('name')->get(),
            'equipments' => $this->equipmentFields($vehicule),
        ]);
    }

    /** Update annonce */
    public function update(Request $request, $id)
    {
        $vehicule = $this->ownedVehicule($id);

        if ($this->isLocked($vehicule)) {
            return redirect()->route('client.dashboard')
                ->with('error', __('messages.cannonce.veh_locked'));
        }

        $data = $request->validate([
            'titre'         => 'required|string|max:255',
            'prix'          => 'required|numeric|min:0',
            'mark'          => 'required|integer|exists:brands,id',
            'modele'        => 'required|integer|exists:models,id',
            'year'          => 'nullable|integer|min:1950|max:' . (now()->year + 1),
            'km'            => 'nullable|integer|min:0|max:2000000',
            'carburant'     => 'nullable|in:essence,diesel,hybride,electrique',
            'box'           => 'nullable|in:manuelle,automatique',
            'cv'            => 'nullable|integer|min:1|max:2000',
            'nb_Door'       => 'nullable|integer|min:2|max:7',
            'origine'       => 'nullable|in:dédouané,WW au Maroc,importé neuf,pas encore dédouané',
            'premiere_main' => 'nullable|in:0,1',
            'colors'        => 'nullable|string|max:50',
            'city'          => 'required|string|max:100|exists:villes,name',
        ]);

        // Le modèle doit appartenir à la marque choisie.
        if (! Modele::where('id', $data['modele'])->where('brand_id', $data['mark'])->exists()) {
            return back()->withInput()->withErrors(['modele' => __('messages.cannonce.select_model')]);
        }

        $data = array_intersect_key($data, array_flip(self::EDITABLE));
        foreach ($this->equipmentFields($vehicule) as $field) {
            $data[$field] = $request->boolean($field) ? 1 : 0;
        }

        $vehicule->update($data);

        return redirect()->route('client.dashboard')
            ->with('success', __('messages.cannonce.veh_updated'));
    }

    /** Delete annonce */
    public function destroy($id)
    {
        $vehicule = $this->ownedVehicule($id);

        if ($this->isLocked($vehicule)) {
            return redirect()->route('client.dashboard')
                ->with('error', __('messages.cannonce.veh_locked'));
        }

        $vehicule->delete();

        return redirect()->route('client.dashboard')
            ->with('success', __('messages.cannonce.veh_deleted'));
    }
}
