<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Annonces;
use App\Models\VehicleInspection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class VehicleFicheController extends Controller
{
    /**
     * Fiche véhicule complète (vue DMS) pour une annonce.
     */
    public function show($id)
    {
        $ad = Annonces::findOrFail($id);
        $inspections = VehicleInspection::where('annonce_id', $ad->id)
            ->orderBy('inspected_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return view('admin.ads.fiche', [
            'ad' => $ad,
            'inspections' => $inspections,
        ]);
    }

    /**
     * Formulaire de création d'un nouveau PV de réception.
     */
    public function createInspection($id)
    {
        $ad = Annonces::findOrFail($id);

        return view('admin.ads.pv.create', [
            'ad' => $ad,
            'categories' => VehicleInspection::CATEGORIES,
        ]);
    }

    /**
     * Enregistre un nouveau PV.
     */
    public function storeInspection(Request $request, $id)
    {
        $ad = Annonces::findOrFail($id);

        $validated = $request->validate([
            'inspector_name' => 'required|string|max:120',
            'inspected_at'   => 'nullable|date',
            'notes_general'  => 'nullable|string|max:2000',
            'category'       => 'nullable|array',
            'photos_generales.*' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
        ]);

        // Photos générales (jusqu'à 3)
        $generalPaths = [];
        if ($request->hasFile('photos_generales')) {
            foreach (array_slice($request->file('photos_generales'), 0, 3) as $file) {
                if ($file && $file->isValid()) {
                    $generalPaths[] = $file->store('inspections/' . $ad->id, 'public');
                }
            }
        }

        // Catégories : construit un tableau propre
        $cats = [];
        $anomaliesCount = 0;
        foreach (array_keys(VehicleInspection::CATEGORIES) as $key) {
            $data = $request->input("category.$key", []);
            $status = in_array(($data['status'] ?? 'ok'), ['ok', 'anomalie'], true)
                ? ($data['status'] ?? 'ok')
                : 'ok';
            $notes = isset($data['notes']) ? trim((string) $data['notes']) : null;

            // Photos par catégorie (optionnelles, 2 max par poste)
            $catPhotos = [];
            $uploaded = $request->file("category_photos.$key", []);
            if (is_array($uploaded)) {
                foreach (array_slice($uploaded, 0, 2) as $file) {
                    if ($file && $file->isValid()) {
                        $catPhotos[] = $file->store('inspections/' . $ad->id, 'public');
                    }
                }
            }

            if ($status === 'anomalie') {
                $anomaliesCount++;
            }

            $cats[$key] = [
                'status' => $status,
                'notes'  => $notes ?: null,
                'photos' => $catPhotos,
            ];
        }

        $pv = VehicleInspection::create([
            'annonce_id'      => $ad->id,
            'admin_id'        => Auth::guard('admin')->id(),
            'inspector_name'  => $validated['inspector_name'],
            'inspected_at'    => $validated['inspected_at'] ?? now(),
            'categories'      => $cats,
            'photos_generales' => $generalPaths,
            'notes_general'   => $validated['notes_general'] ?? null,
            'anomalies_count' => $anomaliesCount,
        ]);

        return redirect()
            ->route('admin.annonces.fiche', $ad->id)
            ->with('success', 'PV de réception enregistré.');
    }

    /**
     * Supprime un PV (soft delete).
     */
    public function destroyInspection($id, $pvId)
    {
        $ad = Annonces::findOrFail($id);
        $pv = VehicleInspection::where('annonce_id', $ad->id)
            ->where('id', $pvId)
            ->firstOrFail();
        $pv->delete();

        return redirect()
            ->route('admin.annonces.fiche', $ad->id)
            ->with('success', 'PV supprimé.');
    }
}
