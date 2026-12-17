<?php

namespace App\Providers;

use App\Models\Setting;
use App\Observers\SettingObserver;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Charge les helpers globaux settings()/feature_on() même sans
        // "composer dump-autoload" (certains hébergements n'ont pas composer).
        // Les fonctions sont protégées par function_exists → pas de double
        // définition si l'autoload composer les a déjà chargées.
        $helpers = base_path('app/helpers.php');
        if (is_file($helpers)) {
            require_once $helpers;
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(125);

        // Journalise chaque changement de configuration (doc 02 — §6.bis.4).
        Setting::observe(SettingObserver::class);

        // Paginator Bootstrap 5 — l'admin et le site utilisent Bootstrap ;
        // le Tailwind par défaut rendait des SVG nus énormes sans styles.
        Paginator::useBootstrapFive();

        // BCC automatique sur chaque mail sortant, pour que tous les envois
        // (vérifs client, notifs admin, propositions, etc.) soient aussi
        // consultables dans la boîte webmail configurée dans .env via
        // MAIL_ALWAYS_BCC. Invisible pour le destinataire. Désactivé si la
        // variable est vide ou absente. On évite le double-BCC quand un code
        // appelant a déjà mis la même adresse en BCC.
        Event::listen(function (MessageSending $event) {
            $bcc = env('MAIL_ALWAYS_BCC');
            if (! $bcc) {
                return;
            }
            $existing = array_map(
                fn ($a) => strtolower($a->getAddress()),
                $event->message->getBcc()
            );
            if (! in_array(strtolower($bcc), $existing, true)) {
                $event->message->addBcc($bcc);
            }
        });
    }
}
