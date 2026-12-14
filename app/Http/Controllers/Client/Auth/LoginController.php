<?php
namespace App\Http\Controllers\Client\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Notifications\ClientVerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class LoginController extends Controller
{
    public function showLoginForm(Request $request) {
        if ($request->has('redirect')) {
            session(['url.intended' => $request->query('redirect')]);
        } elseif (! $request->session()->has('url.intended')) {
            // Pas de destination explicite → mémorise la page précédente (même domaine,
            // hors pages d'auth) pour y revenir après connexion.
            $ref = (string) $request->headers->get('referer');
            if ($ref && $this->isSafeRedirect($ref)
                && ! preg_match('#/(login|register|logout|verify|password|prelogin)#i', $ref)) {
                session(['url.intended' => $ref]);
            }
        }
        return view('client.auth.login');
    }
    protected function authenticated(Request $request, $user)
{
    if (!$user->is_verified) {
        Auth::guard('client')->logout();
        return redirect()->route('client.login')->withErrors(['Veuillez confirmer votre adresse e-mail avant de vous connecter.']);
    }
    if (!$user->is_approved) {
        Auth::guard('client')->logout();
        return redirect()->route('client.login')->withErrors(['Votre compte n\'est pas encore activé par l\'administrateur.']);
    }
}


public function login(Request $request) {
    $identifier = trim((string) $request->input('email'));
    $password   = (string) $request->input('password');

    $loggedIn = false;

    if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
        $loggedIn = Auth::guard('client')->attempt([
            'email'    => $identifier,
            'password' => $password,
        ]);
    } else {
        // Connexion par téléphone : la DB stocke les numéros en plusieurs
        // formes (« +212 6 12 34 56 78 », « +212612345678 », « 0612345678 »…).
        // On normalise, on EXIGE un numéro marocain complet (9 chiffres locaux
        // = GSM/fixe) et on matche sur UN SEUL candidat avec un suffixe exact.
        //
        // Sans ces deux garde-fous le flow était dangereux :
        //  - `email=1` → `$local="1"` → `LIKE '%1'` renvoyait ~10 % des
        //    clients → bcrypt dans une boucle = amplificateur de DoS ;
        //  - le premier candidat dont le mot de passe matchait celui tapé
        //    « gagnait » la session (credential-confusion : l'attaquant se
        //    connectait sous l'identité d'un inconnu).
        $digits = preg_replace('/\D+/', '', $identifier);
        $local  = null;
        if (strlen($digits) >= 9) {
            $last9 = substr($digits, -9);
            // Les numéros marocains locaux commencent par 5/6/7 (GSM/fixe
            // modernes). On rejette les formats partiels / tronqués.
            if (preg_match('/^[567]\d{8}$/', $last9)) {
                $local = $last9;
            }
        }
        if ($local !== null) {
            // UN SEUL candidat : on matche sur un suffixe EXACT de 10 caractères
            // (« 0XXXXXXXXX » ou « 212XXXXXXXXX ») après normalisation. Pas de
            // boucle bcrypt sur un set, pas de « %<fragment> » large.
            $candidate = Client::query()
                ->whereRaw(
                    "RIGHT(REPLACE(REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'+',''),'.',''), 10) IN (?, ?)",
                    ['0' . $local, '212' . $local]
                )
                ->limit(1)
                ->first();
            if ($candidate && Hash::check($password, $candidate->password)) {
                Auth::guard('client')->login($candidate);
                $loggedIn = true;
            }
        }
    }

    if ($loggedIn) {
        $client = Auth::guard('client')->user();
        // Trace de connexion pour l'historique admin (fire-and-forget).
        try {
            $client->forceFill([
                'last_login_at' => now(),
                'login_count'   => (int) ($client->login_count ?? 0) + 1,
            ])->saveQuietly();
        } catch (\Throwable $e) { /* ne bloque jamais la connexion */ }

        if (!$client->is_verified) {
            Auth::guard('client')->logout();

            // Re-send the verification link so the user is never stuck.
            try {
                $verifyUrl = URL::temporarySignedRoute(
                    'client.verify.email',
                    now()->addMinutes(60),
                    ['id' => $client->id, 'hash' => sha1($client->email)]
                );
                $client->notify(new ClientVerifyEmail($verifyUrl));
            } catch (\Throwable $e) {
                Log::error('Resend on login failed: ' . $e->getMessage());
            }

            return redirect()->route('client.login')->withErrors([
                'Votre compte n\'est pas encore confirmé. Un nouveau lien de confirmation vient de vous être envoyé par e-mail.'
            ]);
        }

        if (!$client->is_approved) {
            Auth::guard('client')->logout();
            return redirect()->route('client.login')->withErrors(['Votre compte n\'est pas encore activé par l\'administrateur.']);
        }

        // Honour the form's own destination (the auto-enchere login posts a hidden
        // "redirect" field). The /nadoautoenchere/login route invalidates the session,
        // so url.intended is gone by then and this field is the only thing left
        // carrying the target. Only same-host URLs are accepted, so the field cannot
        // be used to bounce a logged-in client to an external site.
        // On privilégie la destination demandée (champ "redirect" ou url.intended
        // posée par la page de login) AVANT le renvoi par défaut des comptes enchère,
        // sinon un clic « Discussion avec le vendeur » renvoie vers la prelogin enchère
        // au lieu de la page de l'annonce.
        $target = $request->input('redirect') ?: $request->session()->get('url.intended');
        if ($target && $this->isSafeRedirect($target)) {
            $request->session()->forget('url.intended');
            return redirect()->to($target);
        }

        // "Flotte & enchère" clients land directly on the auto-enchère categories page.
        if ($client->type === 'flotte&enchere') {
            return redirect()->route('nadoautoenchere.categories');
        }

        return redirect()->intended(route('client.dashboard'));
    }

    return back()->withErrors([
        'email' => __('messages.auth.invalid_credentials'),
    ])->withInput($request->only('email'));
}

/**
 * Accept only relative paths or absolute URLs on this application's host.
 */
private function isSafeRedirect(string $target): bool
{
    if (str_starts_with($target, '/') && !str_starts_with($target, '//')) {
        return true;
    }

    $host = parse_url($target, PHP_URL_HOST);
    if ($host === null) {
        return false;
    }

    // www et non-www du domaine de l'app sont équivalents (le client peut
    // naviguer sur nado.ma alors que APP_URL est www.nado.ma). On ne liste
    // QUE les hôtes dérivés de APP_URL — jamais `request()->getHost()`, qui
    // reflète l'entête Host du client et permettait à un attaquant de forger
    // n'importe quel domaine (open-redirect : `Host: evil.example` +
    // `redirect=https://evil.example/steal` passait la vérification).
    $strip = static fn ($h) => preg_replace('/^www\./i', '', strtolower((string) $h));
    $appHost = $strip(parse_url(config('app.url'), PHP_URL_HOST));
    if ($appHost === null || $appHost === '') {
        return false;
    }

    return $strip($host) === $appHost;
}

    protected function guard()
{
    return Auth::guard('client');
}

    
}

