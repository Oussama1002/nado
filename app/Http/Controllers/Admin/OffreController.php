<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Offre;
use Illuminate\Http\Request;

class OffreController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('admin.offres.index', ['offres' => Offre::all()]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function updatesc(Request $request)
    {
        // Inline edits from admin/offres: status (select) and comment (text) only.
        // Was: any column named by the request.
        $data = $request->validate([
            'pk'    => 'required|integer|exists:offres,id',
            'name'  => 'required|in:status,comment',
        ]);
        $value = $request->validate([
            'value' => $data['name'] === 'status'
                ? 'required|in:interesse,qualifie,supprime,se rappeler'
                : 'nullable|string|max:1000',
        ])['value'] ?? null;

        Offre::whereKey($data['pk'])->update([$data['name'] => $value]);

        return response()->json(['success' => true]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Offre $offre)
    {
        $offre->delete();

        return to_route('offres.index')->with('success', 'Vente deleted successfully');
    }
}
