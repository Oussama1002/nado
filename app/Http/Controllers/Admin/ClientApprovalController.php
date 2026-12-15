<?php

namespace App\Http\Controllers\Admin;

use App\Models\Client;
use App\Models\ClientType;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\AccountApproved;

class ClientApprovalController extends Controller
{
    public function index()
    {
        $clients = Client::where('is_approved', false)->get();
        return view('admin.clients.approval', compact('clients'));
    }

    public function approve($id)
    {
        $client = Client::findOrFail($id);
        $client->is_approved = true;
        $client->save();

        // Envoi notification best-effort :
        //  - garde-fou d'email vide (comptes créés par téléphone sans email) ;
        //  - try/catch : si SMTP plante ou si l'adresse rebondit, l'admin
        //    voit quand même « compte approuvé » et on log l'erreur.
        if (! empty($client->email)) {
            try {
                Mail::to($client->email)->send(new AccountApproved($client));
            } catch (\Throwable $e) {
                Log::warning('AccountApproved mail failed for client #' . $client->id . ': ' . $e->getMessage());
            }
        }

        return back()->with('success', 'Compte approuvé avec succès.');
    }
}
