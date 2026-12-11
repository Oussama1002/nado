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
        // Phone login: DB stores phones in several shapes ("+212 6 12 34 56 78",
        // "+212612345678", "0612345678", …). Strip non-digits on both sides and
        // match on the last 9 digits (= Moroccan local part, country-code
        // agnostic) so the user can type whichever form they remember.
        $digits = preg_replace('/\D+/', '', $identifier);
        if ($digits !== '') {
            $local = substr($digits, -9); // 9 = length of a MA number without the leading 0 or 212
            $candidates = Client::query()
                ->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'+',''),'.','') LIKE ?", ['%' . $local])
                ->get();
            foreach ($candidates as $candidate) {
                if (Hash::check($password, $candidate->password)) {
                    Auth::guard('client')->login($candidate);
                    $loggedIn = true;
                    break;
                }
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

    // www et non-www du domaine de l'app sont équivalents (le client peut naviguer
    // sur nado.ma alors que APP_URL est www.nado.ma).
    $strip = static fn ($h) => preg_replace('/^www\./i', '', strtolower((string) $h));
    $allowed = [
        $strip(parse_url(config('app.url'), PHP_URL_HOST)),
        $strip(request()->getHost()),
    ];

    return in_array($strip($host), $allowed, true);
}

    protected function guard()
{
    return Auth::guard('client');
}

    
}

