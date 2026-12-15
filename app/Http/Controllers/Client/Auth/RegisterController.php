<?php

namespace App\Http\Controllers\Client\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Notifications\ClientVerifyEmail;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        return view('client.auth.register');
    }

    public function register(Request $request)
    {
        // Si un compte NON vérifié porte déjà cet email, on NE l'écrase PAS
        // avec les credentials soumis : un attaquant pourrait « reprendre »
        // n'importe quel compte abandonné en re-soumettant son email avec son
        // propre mot de passe, puis la victime cliquait sur le lien de vérif
        // reçu et l'attaquant se connectait sous son identité.
        //
        // À la place : on renvoie le lien de vérification à l'adresse d'origine
        // (aucun champ modifié) et on explique au visiteur qu'un compte est
        // déjà en attente de confirmation sur cet email.
        $existing = Client::where('email', $request->email)->first();
        if ($existing && ! $existing->is_verified) {
            $this->sendVerificationEmail($existing);
            return redirect()->route('client.verify.pending')
                ->with('status', 'Un compte en attente de confirmation existe déjà pour cette adresse. Un nouveau lien de vérification vient d\'être envoyé à ' . $existing->email . '.');
        }

        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:clients,email',
            'password' => 'required|string|min:6|confirmed',
            'type'     => 'required|in:pro,particulier,flotte&enchere',
            'phone'    => 'required|string|max:20|unique:clients,phone',
            'company'  => 'nullable|string|max:255',
            'ae_role'  => 'nullable|in:vendeur,acheteur',
        ], [
            'email.unique' => 'Cette adresse email est déjà utilisée.',
            'phone.unique' => 'Ce numéro de téléphone est déjà utilisé.',
        ]);

        // Le compte reste inactif jusqu'à la confirmation de l'email.
        $attributes = [
            'name'        => $request->name,
            'email'       => $request->email,
            'password'    => Hash::make($request->password),
            'type'        => $request->type,
            'ae_role'     => $request->type === 'flotte&enchere' ? $request->ae_role : null,
            'ae_approved' => $request->type === 'flotte&enchere' && $request->ae_role === 'vendeur',
            'phone'       => $request->phone,
            'company'     => $request->company,
            'logo'        => null,
            'is_approved' => true,
            'is_verified' => false,
        ];

        try {
            $client = Client::create($attributes);
        } catch (QueryException $e) {
            // Parenthèses obligatoires : sans elles, `??` s'associe après `===`
            // et l'expression devient `$e->errorInfo[1] ?? (null === 1062)` =
            // `$e->errorInfo[1] ?? false`, donc truthy pour TOUT errorInfo
            // non nul (1048 NOT NULL, 1452 FK violation, 1213 deadlock…) et
            // on masquait la vraie erreur derrière un faux « email déjà pris ».
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw ValidationException::withMessages([
                    'email' => 'Un compte existe déjà avec cet email ou ce numéro de téléphone.',
                ]);
            }
            throw $e;
        }

        if ($client->type === 'flotte&enchere') {
            // Acheteur enchère → l'admin doit valider l'accès. Vendeur → auto-validé, rien à faire.
            if ($client->ae_role === 'acheteur') {
                \App\Services\EnchereNotifier::adminPending($client);
            }
        } else {
            $this->notifyAdminNewClient($client);
        }
        $ok = $this->sendVerificationEmail($client);

        // La page verify-pending lit `status` (succès vert) et `error` (rouge).
        // On flashe sur ces clés — un flash sur une clé inconnue serait ignoré
        // et le user verrait juste le texte statique « un email vient d'être
        // envoyé » même après un échec SMTP.
        return redirect()->route('client.verify.pending')
            ->with($ok ? 'status' : 'error', $ok
                ? 'Un email de confirmation a été envoyé à ' . $client->email . '.'
                : 'Votre compte a bien été créé, mais l\'envoi de l\'email de confirmation a échoué. Merci de cliquer sur « Renvoyer l\'e-mail » dans quelques minutes.');
    }

    /**
     * Notifie contact@nado.ma qu'un nouveau client vient de créer un compte.
     * N'interrompt jamais l'inscription si l'envoi échoue.
     */
    protected function notifyAdminNewClient(Client $client): void
    {
        try {
            $typeLabel = $client->type === 'flotte&enchere'
                ? 'Flotte & Enchère'
                : ucfirst((string) $client->type);

            $lines = [
                'Un nouveau client vient de créer un compte sur NADO.',
                '',
                'Nom      : ' . ($client->name ?: '—'),
                'Email    : ' . ($client->email ?: '—'),
                'Téléphone: ' . ($client->phone ?: '—'),
                'Type     : ' . ($typeLabel ?: '—'),
                'Société  : ' . ($client->company ?: '—'),
                '',
                '---',
                'Créé le ' . now()->format('d/m/Y H:i'),
                'ID interne : #' . $client->id,
            ];

            Mail::raw(implode("\n", $lines), function ($m) use ($client, $typeLabel) {
                $m->to(config('mail.admin_address'))
                  ->subject('Nouveau compte client ' . ($typeLabel ?: '') . ' — ' . ($client->name ?: ('#' . $client->id)));
                if ($client->email) {
                    $m->replyTo($client->email, $client->name ?: '');
                }
            });
        } catch (\Throwable $e) {
            Log::error('Notification nouveau client échouée: ' . $e->getMessage());
        }
    }

    /**
     * Lien signé affiché dans l'email : expire au bout de 60 minutes et inclut
     * le hash de l'email pour qu'un changement d'email invalide les anciens liens.
     *
     * Retourne true si l'envoi a réussi, false si SMTP a planté (ex. Gmail
     * injoignable depuis le serveur). On ne LAISSE PLUS l'exception remonter,
     * sinon toute l'inscription échoue et le client voit une page d'erreur
     * Laravel alors que son compte a bien été créé.
     */
    protected function sendVerificationEmail(Client $client): bool
    {
        $verifyUrl = URL::temporarySignedRoute(
            'client.verify.email',
            now()->addMinutes(60),
            [
                'id'   => $client->id,
                'hash' => sha1($client->email),
            ]
        );

        try {
            $client->notify(new ClientVerifyEmail($verifyUrl));
            return true;
        } catch (\Throwable $e) {
            Log::error('Email de vérification client #' . $client->id . ' échoué: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Page "vérifiez vos emails" affichée juste après l'inscription.
     */
    public function showVerifyPending()
    {
        return view('client.auth.verify-pending');
    }

    /**
     * Point d'arrivée du lien de l'email : valide la signature + le hash,
     * marque le compte comme vérifié et approuvé, puis connecte l'utilisateur.
     * Protégé par le middleware "signed" dans web.php.
     */
    public function verifyEmail(Request $request, $id)
    {
        $client = Client::findOrFail($id);

        // Second rempart : si l'email a été changé depuis l'envoi, le hash ne
        // correspond plus et le lien doit échouer même s'il est encore signé.
        if (! hash_equals(sha1($client->email), (string) $request->query('hash'))) {
            abort(403, 'Lien de confirmation invalide.');
        }

        if (! $client->is_verified) {
            // On met à jour UNIQUEMENT la vérification email. On ne force
            // PAS `is_approved=true` : si un admin a désactivé le compte
            // (fraude suspectée) avant la vérification, son blocage doit
            // tenir. `is_approved` reste à la valeur fixée à l'inscription
            // (true par défaut) ou à ce que l'admin a choisi depuis.
            $client->forceFill([
                'is_verified'    => true,
                'otp_code'       => null,
                'otp_expires_at' => null,
            ])->save();
        }

        // Redirect to login so the user signs in explicitly after activation.
        return redirect()->route('client.login')
            ->with('success', 'Votre compte a été activé avec succès. Veuillez vous connecter maintenant.');
    }

    /**
     * Permet au visiteur de redemander un email si le premier n'est pas arrivé.
     * Protégé par un throttle (voir la route).
     */
    public function resendVerification(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $client = Client::where('email', $request->email)->first();

        $sendFailed = false;
        if ($client && ! $client->is_verified) {
            $sendFailed = ! $this->sendVerificationEmail($client);
        }

        // Réponse volontairement indépendante de l'existence du compte quand
        // tout marche (pour ne pas divulguer la liste des emails inscrits).
        // Mais si l'ENVOI a planté côté SMTP, on le dit explicitement — le
        // message de succès générique ferait croire que l'email est parti.
        if ($sendFailed) {
            return back()->with('error',
                'L\'envoi de l\'email a échoué pour le moment. Merci de réessayer dans quelques minutes.');
        }
        return back()->with('status',
            'Si un compte existe pour cette adresse, un nouvel email vient d\'être envoyé.');
    }

    /**
     * Inscription rapide sans email : nom + téléphone + mot de passe.
     * Le téléphone sert d'identifiant de connexion.
     */
    public function registerWithPhone(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'phone'    => 'required|string|max:20|unique:clients,phone',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $client = Client::create([
            'name'        => $request->name,
            'email'       => null,
            'password'    => Hash::make($request->password),
            'type'        => 'particulier',
            'phone'       => $request->phone,
            'company'     => null,
            'logo'        => null,
            'is_approved' => true,
            'is_verified' => true,
        ]);

        $this->notifyAdminNewClient($client);

        Auth::guard('client')->login($client);
        try {
            $client->forceFill([
                'last_login_at' => now(),
                'login_count'   => 1,
            ])->saveQuietly();
        } catch (\Throwable $e) { /* best-effort */ }

        return redirect()->route('client.dashboard')
            ->with('success', 'Votre compte a été créé avec succès.');
    }
}
