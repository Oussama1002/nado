<?php

namespace App\Console\Commands;

use App\Models\Annonces;
use App\Models\Article;
use App\Models\Autoenchere;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Demande;
use App\Models\DemandeExpert;
use App\Models\Discussion;
use App\Models\Estimation;
use App\Models\LegalCheck;
use App\Models\ModelGuide;
use App\Models\NadoAutoEnchere;
use App\Models\NadoAutoEncheresBid;
use App\Models\Offre;
use App\Models\Reprise;
use App\Models\User;
use App\Models\Vente;
use App\Models\WhatsAppConversation;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Read-only smoke test of every GET page, as guest, as a client and as an admin.
 *
 *   php artisan nado:smoke --client=<client id> --admin=<admin id>
 *
 * Runs in-process (no HTTP, no password needed). Every request is wrapped in a DB
 * transaction that is ROLLED BACK, and mail / notifications / outgoing HTTP are
 * faked, so nothing is written or sent. Reports 5xx with the exception message.
 */
class SmokeTestRoutes extends Command
{
    protected $signature = 'nado:smoke
        {--client= : ID of a client account to act as}
        {--admin= : ID of an admin account (admin guard) to act as}
        {--only= : guest|client|admin}
        {--all : also list 2xx/3xx results}';

    protected $description = 'GET every page as guest/client/admin and report errors (read-only, rolled back)';

    /** URIs never requested (side effects, binary output, webhooks, framework). */
    private const SKIP = [
        '#export#', '#download#', '#/pdf/#', '#webhook#', '#^_ignition#', '#^sanctum#',
        '#^api/#', '#^csrf-token$#', '#logout#', '#^locale/#', '#reset-password#',
        '#verify/email#', '#screenshot#', '#/document/#', '#sitemap#',
    ];

    public function handle(): int
    {
        // Nothing may leave the server during the run.
        Mail::fake();
        Notification::fake();
        Http::fake();
        config(['mail.default' => 'array', 'queue.default' => 'sync']);

        $client = $this->option('client') ? Client::find($this->option('client')) : null;
        $admin = null;
        if ($this->option('admin')) {
            $model = config('auth.providers.' . config('auth.guards.admin.provider') . '.model');
            $admin = $model::find($this->option('admin'));
        }
        if ($this->option('client') && ! $client) { $this->error('Client not found.'); return 1; }
        if ($this->option('admin') && ! $admin) { $this->error('Admin not found.'); return 1; }

        $only = $this->option('only');
        $rows = [];
        $skipped = [];

        foreach (app('router')->getRoutes() as $route) {
            /** @var Route $route */
            if (! in_array('GET', $route->methods(), true)) continue;
            $uri = $route->uri();
            if ($this->skip($uri)) continue;

            $mw = implode(',', array_filter($route->gatherMiddleware(), 'is_string'));
            $personas = str_contains($mw, 'auth:admin') ? ['admin']
                : (preg_match('/auth:client|flotte\.enchere|client\.ae/', $mw) ? ['client']
                : (str_contains($mw, 'guest') ? ['guest'] : ['guest', 'client']));

            $urls = $this->urlsFor($route, $client);
            if ($urls === null) { $skipped[] = $uri; continue; }

            foreach ($personas as $p) {
                if ($only && $only !== $p) continue;
                if ($p === 'client' && ! $client) continue;
                if ($p === 'admin' && ! $admin) continue;
                foreach ($urls as $url) {
                    $rows[] = $this->hit($url, $p, $client, $admin);
                }
            }
        }

        $bad = array_filter($rows, fn ($r) => $r['status'] >= 500);
        $show = $this->option('all') ? $rows : array_filter($rows, fn ($r) => $r['status'] >= 400);
        usort($show, fn ($a, $b) => $b['status'] <=> $a['status']);

        $this->table(['Status', 'As', 'URL', 'Error'], array_map(
            fn ($r) => [$r['status'], $r['as'], $r['url'], $r['error']], $show
        ));

        $counts = array_count_values(array_map(fn ($r) => intdiv($r['status'], 100) . 'xx', $rows));
        ksort($counts);
        $this->info('Requests: ' . count($rows) . ' — ' . collect($counts)->map(fn ($n, $k) => "$k: $n")->implode(', '));
        if ($skipped) {
            $this->line('Not tested (needs a parameter with no sample): ' . count($skipped) . ' routes. Use -v to list.');
            if ($this->output->isVerbose()) foreach ($skipped as $s) $this->line('  - ' . $s);
        }

        return $bad ? 1 : 0;
    }

    private function skip(string $uri): bool
    {
        foreach (self::SKIP as $re) if (preg_match($re, $uri)) return true;
        return false;
    }

    /**
     * Concrete URLs for a route: as-is when it has no parameters, otherwise filled
     * with the latest real record. null = no sample available (not tested).
     */
    private function urlsFor(Route $route, ?Client $client): ?array
    {
        $uri = $route->uri();
        $params = $route->parameterNames();
        if (! $params) return ['/' . ltrim($uri, '/')];

        $latest = fn (string $model, string $col = 'id') => rescue(fn () => $model::query()->latest('id')->value($col), null, false);

        $map = [
            'admin/annonces/{annonce}'                 => fn () => ['annonce' => $latest(Annonces::class)],
            'admin/annonces/showAnnonce/{id}'          => fn () => ['id' => $latest(Annonces::class)],
            'admin/annonces/{id}/fiche'                => fn () => ['id' => $latest(Annonces::class)],
            'admin/entretiens/create/{annonce}'        => fn () => ['annonce' => $latest(Annonces::class)],
            'admin/clients/{client}'                   => fn () => ['client' => $latest(Client::class)],
            'admin/clients/{id}'                       => fn () => ['id' => $latest(Client::class)],
            'admin/discussions/{discussion}'           => fn () => ['discussion' => $latest(Discussion::class)],
            'admin/estimations/{id}'                   => fn () => ['id' => $latest(Estimation::class)],
            'admin/nadoautoenchere/{id}/manage'        => fn () => ['id' => $latest(NadoAutoEnchere::class)],
            'admin/nadoautoencherebid/{nadoautoencherebid}' => fn () => ['nadoautoencherebid' => $latest(NadoAutoEncheresBid::class)],
            'admin/autoenchere/{autoenchere}'          => fn () => ['autoenchere' => $latest(Autoenchere::class)],
            'admin/offres/{offre}'                     => fn () => ['offre' => $latest(Offre::class)],
            'admin/ventes/{vente}'                     => fn () => ['vente' => $latest(Vente::class)],
            'admin/reprises/{reprise}'                 => fn () => ['reprise' => $latest(Reprise::class)],
            'admin/legal-checks/{legalCheck}'          => fn () => ['legalCheck' => $latest(LegalCheck::class)],
            'admin/whatsapp/{conversation}'            => fn () => ['conversation' => $latest(WhatsAppConversation::class)],
            'admin/demande-experts/{demande_expert}'   => fn () => ['demande_expert' => $latest(DemandeExpert::class)],
            'admin/users/{user}'                       => fn () => ['user' => $latest(User::class)],
            'admin/brands/{brand}'                     => fn () => ['brand' => $latest(Brand::class)],
            'achat/{id}'                               => fn () => ['id' => $latest(Annonces::class)],
            'annonces/{id}'                            => fn () => ['id' => $latest(Annonces::class)],
            'achat/voiture/{marque}_{modele}_{id}.html' => fn () => ['marque' => 'voiture', 'modele' => 'occasion',
                'id' => rescue(fn () => Annonces::where('active', 1)->latest('id')->value('id'), null, false)],
            'articles/{slug}'                          => fn () => ['slug' => $latest(Article::class, 'slug')],
            'guides/{slug}'                            => fn () => ['slug' => $latest(ModelGuide::class, 'slug')],
            'demandes/{demande}'                       => fn () => ['demande' => $latest(Demande::class)],
            'nadoautoenchere/{id}'                     => fn () => ['id' => $latest(NadoAutoEnchere::class)],
            'nadoautoenchere/{id}/state'               => fn () => ['id' => $latest(NadoAutoEnchere::class)],
            'vendeur/{seller}/avis'                    => fn () => ['seller' => $latest(Client::class)],
            'argus/{brand}'                            => fn () => ['brand' => Str::slug((string) $latest(Brand::class, 'name'))],
            'client/annonces/{annonce}'                => fn () => ['annonce' => $client
                ? rescue(fn () => Annonces::where('phone', $client->phone)->latest('id')->value('id'), null, false) : null],
        ];

        if ($uri === 'admin/settings/{group}') {
            $groups = defined(\App\Http\Controllers\Admin\SettingsController::class . '::GROUPS')
                ? array_keys(\App\Http\Controllers\Admin\SettingsController::GROUPS) : [];
            return array_map(fn ($g) => '/admin/settings/' . $g, $groups) ?: null;
        }

        if (! isset($map[$uri])) return null;
        $values = $map[$uri]();
        foreach ($values as $v) if ($v === null || $v === '') return null;

        $url = $uri;
        foreach ($values as $k => $v) $url = str_replace('{' . $k . '}', rawurlencode((string) $v), $url);
        return ['/' . ltrim($url, '/')];
    }

    private function hit(string $url, string $as, ?Client $client, $admin): array
    {
        $auth = app('auth');
        // Fresh guard state per request.
        foreach (['client', 'admin', 'web'] as $g) {
            rescue(fn () => $auth->guard($g)->forgetUser(), null, false);
        }
        if ($as === 'client') $auth->guard('client')->setUser($client);
        if ($as === 'admin') $auth->guard('admin')->setUser($admin);

        $kernel = app(HttpKernel::class);
        $request = Request::create($url, 'GET', [], [], [], ['HTTP_ACCEPT' => 'text/html', 'HTTPS' => 'on']);

        DB::beginTransaction();
        try {
            $response = $kernel->handle($request);
            $status = $response->getStatusCode();
            $e = $response->exception ?? null;
            $error = $e ? Str::limit(class_basename($e) . ': ' . $e->getMessage(), 160)
                . ' @ ' . str_replace(base_path() . '/', '', $e->getFile()) . ':' . $e->getLine() : '';
            if (! $error && $status >= 300 && $status < 400) $error = '→ ' . $response->headers->get('Location');
        } catch (\Throwable $e) {
            $status = 599;
            $error = Str::limit(class_basename($e) . ': ' . $e->getMessage(), 200);
        } finally {
            while (DB::transactionLevel() > 0) DB::rollBack();
        }

        return ['status' => $status, 'as' => $as, 'url' => $url, 'error' => $error];
    }
}
