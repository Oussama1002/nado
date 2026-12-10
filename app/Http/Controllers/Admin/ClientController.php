<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Client;

use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function __construct()
    {
        $this->middleware('module.access');
    }
    public function create()
    {
        return view('admin.clients.create'); // you'll need to create this Blade file
    }
    public function index()
    {
        // Les clients "flotte&enchere" ont leur propre liste côté Auto Enchère.
        $clients = Client::where('is_approved', true)
            ->where('type', '!=', 'flotte&enchere')
            ->latest()
            ->get();
        // Compteurs d'activité par client (1 requête par module, pas N+1).
        $stats = app(\App\Services\ClientActivityService::class)->bulkStats($clients);
        return view('admin.clients.index', compact('clients', 'stats'));
    }

    /** Liste dédiée des clients Auto Enchère (type flotte&enchere). */
    public function encheresClients(Request $request)
    {
        // Filtre optionnel par rôle Auto Enchère (acheteur / vendeur) via ?role=.
        $role = in_array($request->query('role'), ['acheteur', 'vendeur'], true)
            ? $request->query('role')
            : null;

        $clients = Client::where('type', 'flotte&enchere')
            ->when($role, fn ($q) => $q->where('ae_role', $role))
            ->latest()
            ->get();

        $stats = app(\App\Services\ClientActivityService::class)->bulkStats($clients);

        return view('admin.clients.encheres', compact('clients', 'role', 'stats'));
    }
    public function approval()
    {
        $unapprovedClients = Client::where('is_approved', false)->latest()->get();
        return view('admin.clients.approval', compact('unapprovedClients'));
    }
    public function verify($id)
{
    $client = Client::find($id);

    if (!$client) {
        return response()->json(['error' => 'Client non trouvé'], 404);
    }

    return response()->json([
        'verified' => true,
        'client' => $client
    ]);
}

    public function toggleVerification(Request $request, $id)
{
    $client = Client::findOrFail($id);

    if ($request->has('verified') && $request->verified == '1') {
        $client->email_verified_at = now();
    } else {
        $client->email_verified_at = null;
    }

    $client->save();

    return response()->json(['success' => true]);
}

/**
 * Accorde / retire l'accès illimité (tokens illimités) à un client. Quand il
 * est actif, le client utilise toutes les fonctions payantes sans jamais être
 * débité (voir TokenService::spend / canAfford).
 */
public function toggleUnlimited(Request $request, $id)
{
    $client = Client::findOrFail($id);

    $client->unlimited_tokens = $request->boolean('unlimited');
    $client->save();

    return response()->json([
        'success'   => true,
        'unlimited' => (bool) $client->unlimited_tokens,
    ]);
}

public function updateType(Request $request, $id)
{
    $client = Client::findOrFail($id);

    $request->validate([
        'type' => 'required|in:pro,particulier,flotte&enchere',
    ]);

    $client->type = $request->type;
    // Changement de type fait par l'admin → l'accès enchères est validé d'office.
    if ($request->type === 'flotte&enchere') {
        $client->ae_approved = true;
    }
    $client->save();

    return response()->json(['success' => true, 'type' => $client->type]);
}

    public function approve($id)
    {
        $client = Client::findOrFail($id);
        $client->is_approved = true;
        $client->save();

        return back()->with('success', 'Client approuvé avec succès.');
    }

    /** Valide (ou retire) l'accès Auto Enchère d'un client flotte&enchere. */
    public function approveEnchere(Request $request, $id)
    {
        $client = Client::findOrFail($id);
        $client->ae_approved = ! $client->ae_approved;
        $client->save();

        // Prévenir le client UNIQUEMENT quand l'accès vient d'être accordé
        // (pas lors d'un retrait). Un échec d'envoi ne doit jamais bloquer
        // l'action admin — on journalise et on continue.
        if ($client->ae_approved && ! empty($client->email)) {
            try {
                $client->notify(new \App\Notifications\EnchereAccessApprovedNotification());
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error(
                    'Notification accès Auto Enchère échouée pour client #' . $client->id . ' : ' . $e->getMessage()
                );
            }
        }

        return back()->with('success', $client->ae_approved
            ? 'Accès Auto Enchère validé. Le client a été notifié par e-mail.'
            : 'Accès Auto Enchère retiré.');
    }
    public function show($id)
    {
        $client   = Client::findOrFail($id);
        $service  = app(\App\Services\ClientActivityService::class);
        $stats    = $service->stats($client);
        $timeline = $service->timeline($client, 80);
        return view('admin.clients.show', compact('client', 'stats', 'timeline'));
    }
    
    public function destroy($id)
    {
        Client::findOrFail($id)->delete();
        return back()->with('success', 'Client supprimé.');
    }
    public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255|unique:clients',
        'password' => 'required|string|min:6|confirmed',
        'type' => 'required|string',
        'phone' => 'required|string|max:20',
        'company' => 'nullable|string|max:255',
        'logo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
    ]);

    // Upload logo si présent
    $logoPath = null;
    if ($request->hasFile('logo')) {
        $logoPath = $request->file('logo')->store('logos', 'public');
    }

    $client = Client::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => bcrypt($request->password),
        'type' => $request->type,
        'phone' => $request->phone,
        'company' => $request->company,
        'logo' => $logoPath,
        'is_approved' => true, // ✅ créé directement approuvé si admin
    ]);

    return redirect()->route('admin.clients.index')->with('success', 'Client créé avec succès.');
}

}
