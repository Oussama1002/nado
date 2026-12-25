<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const CLIENT_HOME = '/client/dashboard';
    public const ADMIN_HOME = '/admin/annonces'; // or your admin dashboard
    
    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Formulaires publics de leads (contact / expert / accord, financement,
        // offre sur annonce, vente pro) : anti-spam par IP et par formulaire.
        RateLimiter::for('public-forms', function (Request $request) {
            $key = $request->ip().'|'.optional($request->route())->getName();

            return [
                Limit::perMinutes(10, 6)->by('pf10|'.$key)->response(self::tooManyResponse(...)),
                Limit::perDay(30)->by('pfday|'.$key)->response(self::tooManyResponse(...)),
            ];
        });

        // Points sensibles du compte (mot de passe oublié / reset, inscription
        // téléphone) : anti brute-force / anti flood d'emails et de comptes.
        RateLimiter::for('auth-forms', function (Request $request) {
            $key = $request->ip().'|'.optional($request->route())->getName();

            return [
                Limit::perMinute(5)->by('af1|'.$key)->response(self::tooManyResponse(...)),
                Limit::perHour(20)->by('af60|'.$key)->response(self::tooManyResponse(...)),
            ];
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));
        
            // ✅ Load regular web routes
            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        
            // ✅ Load client-specific routes
            Route::middleware('web')
                ->group(base_path('routes/client.php'));
        });

    }

    /**
     * Réponse 429 lisible : JSON au format des erreurs de validation (les
     * modals AJAX affichent errors.*), sinon retour au formulaire avec l'erreur
     * dans $errors et la saisie conservée.
     */
    public static function tooManyResponse(Request $request, array $headers)
    {
        $seconds = (int) ($headers['Retry-After'] ?? 60);
        $message = __('messages.too_many_requests', ['minutes' => max(1, (int) ceil($seconds / 60))]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
                'errors'  => ['throttle' => [$message]],
            ], 429, $headers);
        }

        return back()
            ->withInput($request->except(['password', 'password_confirmation', '_token']))
            ->withErrors(['throttle' => $message])
            ->with('error', $message);
    }
}
