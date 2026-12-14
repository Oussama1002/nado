<?php

namespace App\Services;

use App\Models\Client;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Historique d'activité d'un client — pour la fiche admin.
 *
 * Deux usages :
 *   1. `stats(Client)` → compteurs rapides (annonces, demandes, estimations,
 *      reprises, financements, vérifications légales, enchères, favoris,
 *      discussions). Utilisé dans la liste admin (colonne "Activité").
 *   2. `timeline(Client, int)` → flux chronologique unifié des N dernières
 *      actions (type, label, date, URL). Utilisé dans la fiche détail client.
 *
 * Résilient : chaque bloc est entouré d'un try/catch (si une table n'existe
 * pas, on skip proprement au lieu de 500).
 */
class ClientActivityService
{
    /** Compteurs par module. */
    public function stats(Client $client): array
    {
        return [
            'annonces'      => $this->safeCount(fn () => \App\Models\Annonces::where('phone', $client->phone)->count()),
            'demandes'      => $this->safeCount(fn () => \App\Models\Demande::where('client_id', $client->id)->count()),
            'estimations'   => $this->safeCount(fn () => \App\Models\Estimation::where('client_id', $client->id)->count()),
            'reprises'      => $this->safeCount(fn () => \App\Models\Reprise::where('phone', $client->phone)->count()),
            'financements'  => $this->safeCount(fn () => \App\Models\Financement::where('phone', $client->phone)->count()),
            'legal_checks'  => $this->safeCount(fn () => \App\Models\LegalCheck::where('client_id', $client->id)->count()),
            'encheres'      => $this->safeCount(fn () => \App\Models\NadoAutoEncheresBid::where('client_id', $client->id)->count()),
            'favorites'     => $this->safeCount(fn () => $client->favorites()->count()),
            'discussions'   => $this->safeCount(fn () => \App\Models\Discussion::where('client_id', $client->id)->count()),
            'propositions'  => $this->safeCount(fn () => \App\Models\DemandeReply::where('client_id', $client->id)->count()),
        ];
    }

    /**
     * Timeline unifiée des N dernières actions, du plus récent au plus ancien.
     * Chaque entrée : ['date' => Carbon, 'icon' => bi-class, 'color' => tw,
     *                   'label' => string, 'detail' => string, 'url' => ?string].
     *
     * IMPORTANT : `$limit` est UN CAP POST-FUSION. Chaque module interroge
     * au plus 10–30 lignes (limites dures ci-dessous). Si tu as besoin de
     * plus (export, analytics), ajoute `->limit($limit)` dans chaque bloc,
     * mais sache que pour un `$limit` élevé × N modules, la charge SQL
     * explose vite. La timeline admin est plafonnée à 80 et c'est suffisant.
     */
    public function timeline(Client $client, int $limit = 60): Collection
    {
        $events = collect();

        // Annonces (via phone)
        $this->safe(function () use ($client, $events) {
            \App\Models\Annonces::where('phone', $client->phone)
                ->latest()->limit(30)
                ->get(['id', 'titre', 'mark', 'modele', 'prix', 'active', 'created_at'])
                ->each(function ($a) use ($events) {
                    $events->push([
                        'date'   => $a->created_at,
                        'icon'   => 'bi-car-front',
                        'color'  => 'primary',
                        'label'  => 'Dépôt d\'annonce',
                        'detail' => trim(($a->titre ?: ($a->mark . ' ' . $a->modele))) . ' — ' . number_format((int) $a->prix, 0, ',', ' ') . ' MAD' . ($a->active ? '' : ' (en attente)'),
                        'url'    => route('admin.annonces.show', $a->id),
                    ]);
                });
        });

        // Demandes
        $this->safe(function () use ($client, $events) {
            \App\Models\Demande::where('client_id', $client->id)
                ->latest()->limit(30)->with(['brand', 'modele', 'ville'])->get()
                ->each(function ($d) use ($events) {
                    $car = trim(($d->brand->name ?? '') . ' ' . ($d->modele->name ?? '')) ?: ($d->raw_query ?: 'recherche libre');
                    $events->push([
                        'date'   => $d->created_at,
                        'icon'   => 'bi-megaphone',
                        'color'  => 'info',
                        'label'  => 'Demande acheteur',
                        'detail' => $car . ($d->ville ? ' — ' . $d->ville->name : ''),
                        'url'    => route('admin.demandes.index') . '#demande-' . $d->id,
                    ]);
                });
        });

        // Estimations
        $this->safe(function () use ($client, $events) {
            \App\Models\Estimation::where('client_id', $client->id)
                ->latest()->limit(20)->get()
                ->each(function ($e) use ($events) {
                    $events->push([
                        'date'   => $e->created_at,
                        'icon'   => 'bi-calculator',
                        'color'  => 'secondary',
                        'label'  => 'Estimation',
                        'detail' => trim(($e->mark ?? '') . ' ' . ($e->modele ?? '')) ?: 'Estimation enregistrée',
                        'url'    => null,
                    ]);
                });
        });

        // Reprises
        $this->safe(function () use ($client, $events) {
            \App\Models\Reprise::where('phone', $client->phone)
                ->latest()->limit(10)->get()
                ->each(function ($r) use ($events) {
                    $events->push([
                        'date'   => $r->created_at,
                        'icon'   => 'bi-arrow-left-right',
                        'color'  => 'warning',
                        'label'  => 'Demande de reprise',
                        'detail' => trim(($r->mark ?? '') . ' ' . ($r->modele ?? '')) ?: 'Reprise',
                        'url'    => null,
                    ]);
                });
        });

        // Financements
        $this->safe(function () use ($client, $events) {
            \App\Models\Financement::where('phone', $client->phone)
                ->latest()->limit(10)->get()
                ->each(function ($f) use ($events) {
                    $events->push([
                        'date'   => $f->created_at,
                        'icon'   => 'bi-cash-coin',
                        'color'  => 'success',
                        'label'  => 'Simulation financement',
                        'detail' => trim(($f->mark ?? '') . ' ' . ($f->modele ?? '')) . ($f->montant ? ' — ' . number_format((int) $f->montant, 0, ',', ' ') . ' MAD' : ''),
                        'url'    => null,
                    ]);
                });
        });

        // Vérifications légales
        $this->safe(function () use ($client, $events) {
            \App\Models\LegalCheck::where('client_id', $client->id)
                ->latest()->limit(10)->get()
                ->each(function ($lc) use ($events) {
                    $events->push([
                        'date'   => $lc->created_at,
                        'icon'   => 'bi-shield-check',
                        'color'  => 'dark',
                        'label'  => 'Vérification légale',
                        'detail' => ($lc->matricule ?? '') . ' — ' . ($lc->declared_status ?? '—'),
                        'url'    => null,
                    ]);
                });
        });

        // Enchères (bids posées)
        $this->safe(function () use ($client, $events) {
            \App\Models\NadoAutoEncheresBid::where('client_id', $client->id)
                ->latest()->limit(20)->get()
                ->each(function ($b) use ($events) {
                    $events->push([
                        'date'   => $b->created_at,
                        'icon'   => 'bi-hammer',
                        'color'  => 'danger',
                        'label'  => 'Enchère placée',
                        'detail' => 'Montant ' . number_format((int) ($b->amount ?? 0), 0, ',', ' ') . ' MAD',
                        'url'    => null,
                    ]);
                });
        });

        // Propositions sur demandes
        $this->safe(function () use ($client, $events) {
            \App\Models\DemandeReply::where('client_id', $client->id)
                ->latest()->limit(20)->get()
                ->each(function ($r) use ($events) {
                    $events->push([
                        'date'   => $r->created_at,
                        'icon'   => 'bi-chat-left-text',
                        'color'  => 'info',
                        'label'  => 'Proposition sur demande',
                        'detail' => 'Demande #' . $r->demande_id,
                        'url'    => null,
                    ]);
                });
        });

        // Discussions ouvertes
        $this->safe(function () use ($client, $events) {
            \App\Models\Discussion::where('client_id', $client->id)
                ->latest()->limit(10)->get()
                ->each(function ($d) use ($events) {
                    $events->push([
                        'date'   => $d->created_at,
                        'icon'   => 'bi-chat-dots',
                        'color'  => 'secondary',
                        'label'  => 'Discussion vendeur',
                        'detail' => 'Annonce #' . ($d->annonce_id ?? '?'),
                        'url'    => null,
                    ]);
                });
        });

        // Transactions tokens
        $this->safe(function () use ($client, $events) {
            \App\Models\TokenTransaction::where('client_id', $client->id)
                ->latest()->limit(20)->get()
                ->each(function ($t) use ($events) {
                    $delta = (int) ($t->amount ?? 0);
                    $events->push([
                        'date'   => $t->created_at,
                        'icon'   => 'bi-coin',
                        'color'  => $delta >= 0 ? 'success' : 'warning',
                        'label'  => 'Tokens ' . ($delta >= 0 ? '+' . $delta : $delta),
                        'detail' => (string) ($t->reason ?? ''),
                        'url'    => null,
                    ]);
                });
        });

        // Dernière connexion (si connue)
        if ($client->last_login_at) {
            $events->push([
                'date'   => $client->last_login_at,
                'icon'   => 'bi-box-arrow-in-right',
                'color'  => 'primary',
                'label'  => 'Connexion',
                'detail' => 'Dernière connexion (total : ' . (int) $client->login_count . ')',
                'url'    => null,
            ]);
        }

        // Inscription
        $events->push([
            'date'   => $client->created_at,
            'icon'   => 'bi-person-plus',
            'color'  => 'success',
            'label'  => 'Inscription',
            'detail' => 'Compte créé',
            'url'    => null,
        ]);

        return $events
            ->filter(fn ($e) => $e['date'] !== null)
            ->sortByDesc(fn ($e) => $e['date']->getTimestamp())
            ->take($limit)
            ->values();
    }

    /** Agrège les stats de plusieurs clients en UNE requête par module (pour la liste admin). */
    public function bulkStats(Collection $clients): array
    {
        if ($clients->isEmpty()) return [];

        $ids     = $clients->pluck('id')->filter()->all();
        $phones  = $clients->pluck('phone')->filter()->unique()->all();

        $byId    = fn (string $table, array $cols = ['client_id']) => DB::table($table)
            ->selectRaw($cols[0] . ' as k, COUNT(*) as c')
            ->whereIn($cols[0], $ids)
            ->groupBy($cols[0])->pluck('c', 'k')->all();

        $byPhone = fn (string $table) => DB::table($table)
            ->selectRaw('phone as k, COUNT(*) as c')
            ->whereIn('phone', $phones)
            ->groupBy('phone')->pluck('c', 'k')->all();

        $annonces     = Schema::hasTable('annonces')         ? $byPhone('annonces')          : [];
        $demandes     = Schema::hasTable('demandes')         ? $byId('demandes')             : [];
        $estimations  = Schema::hasTable('estimations')      ? $byId('estimations')          : [];
        $reprises     = Schema::hasTable('reprises')         ? $byPhone('reprises')          : [];
        $financements = Schema::hasTable('financements')     ? $byPhone('financements')      : [];
        $legalChecks  = Schema::hasTable('legal_checks')     ? $byId('legal_checks')         : [];
        $bids         = Schema::hasTable('nado_auto_encheres_bid') ? $byId('nado_auto_encheres_bid') : [];
        $replies      = Schema::hasTable('demande_replies')  ? $byId('demande_replies')      : [];

        $out = [];
        foreach ($clients as $c) {
            $out[$c->id] = [
                'annonces'     => (int) ($annonces[$c->phone]     ?? 0),
                'demandes'     => (int) ($demandes[$c->id]        ?? 0),
                'estimations'  => (int) ($estimations[$c->id]     ?? 0),
                'reprises'     => (int) ($reprises[$c->phone]     ?? 0),
                'financements' => (int) ($financements[$c->phone] ?? 0),
                'legal_checks' => (int) ($legalChecks[$c->id]     ?? 0),
                'encheres'     => (int) ($bids[$c->id]            ?? 0),
                'propositions' => (int) ($replies[$c->id]         ?? 0),
            ];
        }
        return $out;
    }

    private function safeCount(callable $fn): int
    {
        try { return (int) $fn(); } catch (\Throwable $e) { return 0; }
    }

    private function safe(callable $fn): void
    {
        try { $fn(); } catch (\Throwable $e) { /* skip ce bloc */ }
    }
}
