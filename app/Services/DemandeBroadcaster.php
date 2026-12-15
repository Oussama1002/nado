<?php

namespace App\Services;

use App\Models\Demande;
use App\Models\ProWhatsappRecipient;
use App\Models\WhatsappBroadcast;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Diffusion d'une nouvelle demande acheteur sur les canaux NADO.
 *
 *   1. WhatsApp (template Meta) → liste des numéros "Pros"
 *      (ProWhatsappRecipient), si demandes.broadcast_whatsapp_enabled est ON
 *      et qu'un template approuvé est configuré.
 *   2. Facebook → publication sur la Page NADO (Graph API, Page Access Token),
 *      si demandes.broadcast_facebook_enabled est ON et que les credentials
 *      Page sont saisis. Les Groupes ne sont plus postables programmati-
 *      quement depuis la suppression de `publish_to_groups` par Meta (2020) :
 *      on génère un message prêt à partager qu'un admin colle à la main.
 *   3. Message prêt-à-partager : stocké sur la demande (`share_message`) pour
 *      que l'admin puisse le copier-coller dans la chaîne WhatsApp Nado
 *      (aucune API côté WhatsApp Channels) ou dans un groupe Facebook.
 *
 * Chaque canal est best-effort (try/catch + log) : un échec ne doit JAMAIS
 * bloquer la soumission de la demande par l'acheteur.
 */
class DemandeBroadcaster
{
    public function __construct(private WhatsAppService $wa)
    {
    }

    /** Point d'entrée : exécute toutes les diffusions activées pour la demande. */
    public function broadcast(Demande $demande): void
    {
        $demande->loadMissing(['brand', 'modele', 'ville']);

        // Message prêt-à-partager généré une fois et persisté : utilisé par la
        // chaîne WhatsApp (copier-coller admin) et par le post Facebook.
        $message = $this->buildShareMessage($demande);
        try {
            if (Schema::hasColumn('demandes', 'share_message') && $demande->share_message !== $message) {
                $demande->share_message = $message;
                $demande->saveQuietly();
            }
        } catch (\Throwable $e) {
            Log::warning('Demande share_message persist failed: ' . $e->getMessage());
        }

        if (feature_on('demandes.broadcast_whatsapp_enabled')) {
            $this->broadcastWhatsapp($demande);
        }

        if (feature_on('demandes.broadcast_facebook_enabled')) {
            $this->broadcastFacebook($demande, $message);
        }
    }

    /** --- WhatsApp Pros (template Meta) --- */
    private function broadcastWhatsapp(Demande $demande): void
    {
        $templateName = (string) (settings('demandes.whatsapp_template_name') ?: '');
        $templateLang = (string) (settings('demandes.whatsapp_template_lang') ?: 'fr');

        if ($templateName === '') {
            Log::info('Demande WA broadcast skipped: template name not configured.');
            return;
        }

        $vars = $this->buildTemplateVariables($demande);

        $recipients = ProWhatsappRecipient::active()->get();
        if ($recipients->isEmpty()) {
            Log::info('Demande WA broadcast skipped: no active Pro recipients.');
            return;
        }

        foreach ($recipients as $r) {
            $base = [
                'channel'         => 'whatsapp',
                'subject_type'    => 'demande',
                'subject_id'      => $demande->id,
                'recipient_phone' => $r->phone,
                'recipient_id'    => $r->id,
                'template_name'   => $templateName,
            ];
            try {
                $res = $this->wa->sendTemplate($r->phone, $templateName, $templateLang, $vars);
                if (! empty($res['ok'])) {
                    $r->last_broadcast_at = now();
                    $r->broadcast_count = ($r->broadcast_count ?? 0) + 1;
                    $r->saveQuietly();
                    WhatsappBroadcast::record($base + ['status' => 'sent']);
                } else {
                    $err = $res['error'] ?? 'unknown';
                    Log::warning('Demande WA template failed for ' . $r->phone . ': ' . $err);
                    WhatsappBroadcast::record($base + [
                        'status'     => 'failed',
                        'error_code' => isset($res['code']) ? (string) $res['code'] : null,
                        'error_text' => (string) $err,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Demande WA template exception for ' . $r->phone . ': ' . $e->getMessage());
                WhatsappBroadcast::record($base + [
                    'status'     => 'failed',
                    'error_text' => $e->getMessage(),
                ]);
            }
        }
    }

    /** --- Facebook Page (Graph API, publication automatique) --- */
    private function broadcastFacebook(Demande $demande, string $message): void
    {
        $pageId = (string) (settings('demandes.facebook_page_id') ?: config('services.facebook.page_id') ?: '');
        $token  = (string) (settings('demandes.facebook_page_access_token') ?: config('services.facebook.page_access_token') ?: '');
        $apiVer = (string) (config('services.facebook.graph_api_version', 'v21.0'));

        if ($pageId === '' || $token === '') {
            Log::info('Demande FB broadcast skipped: Page id or access token missing.');
            return;
        }

        $base = [
            'channel'      => 'facebook',
            'subject_type' => 'demande',
            'subject_id'   => $demande->id,
        ];
        try {
            $response = Http::timeout(8)->asForm()->post(
                "https://graph.facebook.com/{$apiVer}/{$pageId}/feed",
                [
                    'message'      => $message,
                    'link'         => route('demandes.show', $demande->id),
                    'access_token' => $token,
                ]
            );

            if ($response->successful()) {
                WhatsappBroadcast::record($base + ['status' => 'sent']);
            } else {
                Log::warning('Demande FB post failed: HTTP ' . $response->status() . ' — ' . $response->body());
                WhatsappBroadcast::record($base + [
                    'status'     => 'failed',
                    'error_code' => (string) $response->status(),
                    'error_text' => (string) $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Demande FB post exception: ' . $e->getMessage());
            WhatsappBroadcast::record($base + [
                'status'     => 'failed',
                'error_text' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Variables du template WhatsApp (dans l'ordre {{1}}, {{2}}, …).
     *   {{1}} marque + modèle (ou texte libre)
     *   {{2}} ville
     *   {{3}} budget (fourchette formatée MAD)
     *   {{4}} année (fourchette)
     *   {{5}} URL de la demande
     *
     * Si le template Meta est défini avec moins de variables, celles en
     * trop sont ignorées côté API.
     */
    private function buildTemplateVariables(Demande $demande): array
    {
        $car = trim(($demande->brand->name ?? '') . ' ' . ($demande->modele->name ?? ''))
            ?: ($demande->raw_query ?: 'Recherche libre');

        $ville = $demande->ville->name ?? 'Maroc';

        $budget = match (true) {
            $demande->price_min && $demande->price_max =>
                number_format((int) $demande->price_min, 0, ',', ' ') . ' – ' .
                number_format((int) $demande->price_max, 0, ',', ' ') . ' MAD',
            (bool) $demande->price_max => '≤ ' . number_format((int) $demande->price_max, 0, ',', ' ') . ' MAD',
            (bool) $demande->price_min => '≥ ' . number_format((int) $demande->price_min, 0, ',', ' ') . ' MAD',
            default => 'À discuter',
        };

        $annee = match (true) {
            $demande->year_min && $demande->year_max =>
                $demande->year_min == $demande->year_max
                    ? (string) $demande->year_min
                    : $demande->year_min . ' – ' . $demande->year_max,
            (bool) $demande->year_max => '≤ ' . $demande->year_max,
            (bool) $demande->year_min => '≥ ' . $demande->year_min,
            default => 'Toutes',
        };

        return [$car, $ville, $budget, $annee, route('demandes.show', $demande->id)];
    }

    /**
     * Message prêt-à-coller (WhatsApp Channel / groupe Facebook).
     * Format compact, emojis, bilingue soft (FR dominant). Lien court à la fin.
     */
    public function buildShareMessage(Demande $demande): string
    {
        $car = trim(($demande->brand->name ?? '') . ' ' . ($demande->modele->name ?? ''))
            ?: ($demande->raw_query ?: 'Recherche libre');

        $ville = $demande->ville->name ?? 'Maroc';

        $lines = [];
        $lines[] = '🚗 Nouvelle demande d\'achat sur NADO';
        $lines[] = '';
        $lines[] = '🔎 Recherche : ' . $car;
        $lines[] = '📍 Ville : ' . $ville;

        if ($demande->year_min || $demande->year_max) {
            $years = $demande->year_min && $demande->year_max
                ? ($demande->year_min == $demande->year_max
                    ? (string) $demande->year_min
                    : $demande->year_min . ' – ' . $demande->year_max)
                : ($demande->year_max ? '≤ ' . $demande->year_max : '≥ ' . $demande->year_min);
            $lines[] = '📅 Année : ' . $years;
        }

        if ($demande->price_min || $demande->price_max) {
            $budget = $demande->price_min && $demande->price_max
                ? number_format((int) $demande->price_min, 0, ',', ' ') . ' – ' .
                  number_format((int) $demande->price_max, 0, ',', ' ') . ' MAD'
                : ($demande->price_max
                    ? '≤ ' . number_format((int) $demande->price_max, 0, ',', ' ') . ' MAD'
                    : '≥ ' . number_format((int) $demande->price_min, 0, ',', ' ') . ' MAD');
            $lines[] = '💰 Budget : ' . $budget;
        }

        if ($demande->km_max) {
            $lines[] = '🛣 Kilométrage max : ' . number_format((int) $demande->km_max, 0, ',', ' ') . ' km';
        }

        if ($demande->boite && $demande->boite !== 'any') {
            $lines[] = '⚙️ Boîte : ' . ucfirst($demande->boite);
        }

        if ($demande->carburant) {
            $lines[] = '⛽ Carburant : ' . ucfirst($demande->carburant);
        }

        if (! empty($demande->comment)) {
            $lines[] = '';
            $lines[] = '📝 ' . trim($demande->comment);
        }

        $lines[] = '';
        $lines[] = '📢 Si vous avez cette voiture, répondez directement sur NADO.';
        $lines[] = '👉 ' . route('demandes.show', $demande->id);

        return implode("\n", $lines);
    }
}
