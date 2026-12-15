<?php

namespace App\Services;

use App\Models\Annonces;
use App\Models\ProWhatsappRecipient;
use App\Models\WhatsappBroadcast;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Diffusion d'une nouvelle annonce (vendeur particulier/pro) vers les
 * numéros WhatsApp Pros + la Page Facebook NADO. Même pattern que
 * `DemandeBroadcaster` : chaque canal est best-effort, et chaque essai
 * est journalisé dans `whatsapp_broadcasts` pour l'admin.
 *
 * Déclenché depuis `Admin\AnnoncesController::approve` (pas à la création,
 * sinon on diffuse des annonces encore en attente de modération).
 */
class AnnonceBroadcaster
{
    public function __construct(private WhatsAppService $wa)
    {
    }

    public function broadcast(Annonces $annonce): void
    {
        $annonce->loadMissing(['brand', 'modeleRelation']);

        if (feature_on('annonces.broadcast_whatsapp_enabled')) {
            $this->broadcastWhatsapp($annonce);
        }
        if (feature_on('annonces.broadcast_facebook_enabled')) {
            $this->broadcastFacebook($annonce);
        }
    }

    private function broadcastWhatsapp(Annonces $annonce): void
    {
        $templateName = (string) (settings('annonces.whatsapp_template_name') ?: '');
        $templateLang = (string) (settings('annonces.whatsapp_template_lang') ?: 'fr');
        if ($templateName === '') {
            Log::info('Annonce WA broadcast skipped: template name not configured.');
            WhatsappBroadcast::record([
                'channel' => 'whatsapp', 'subject_type' => 'annonce', 'subject_id' => $annonce->id,
                'status'  => 'skipped', 'error_text' => 'template name not configured',
            ]);
            return;
        }

        $vars = $this->buildTemplateVariables($annonce);

        $recipients = ProWhatsappRecipient::active()->get();
        if ($recipients->isEmpty()) {
            Log::info('Annonce WA broadcast skipped: no active Pro recipients.');
            WhatsappBroadcast::record([
                'channel' => 'whatsapp', 'subject_type' => 'annonce', 'subject_id' => $annonce->id,
                'status'  => 'skipped', 'error_text' => 'no active Pro recipients',
            ]);
            return;
        }

        foreach ($recipients as $r) {
            $base = [
                'channel'         => 'whatsapp',
                'subject_type'    => 'annonce',
                'subject_id'      => $annonce->id,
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
                    Log::warning('Annonce WA template failed for ' . $r->phone . ': ' . $err);
                    WhatsappBroadcast::record($base + [
                        'status'     => 'failed',
                        'error_code' => isset($res['code']) ? (string) $res['code'] : null,
                        'error_text' => (string) $err,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Annonce WA template exception for ' . $r->phone . ': ' . $e->getMessage());
                WhatsappBroadcast::record($base + [
                    'status'     => 'failed',
                    'error_text' => $e->getMessage(),
                ]);
            }
        }
    }

    private function broadcastFacebook(Annonces $annonce): void
    {
        $pageId = (string) (settings('annonces.facebook_page_id') ?: settings('demandes.facebook_page_id') ?: config('services.facebook.page_id') ?: '');
        $token  = (string) (settings('annonces.facebook_page_access_token') ?: settings('demandes.facebook_page_access_token') ?: config('services.facebook.page_access_token') ?: '');
        $apiVer = (string) (config('services.facebook.graph_api_version', 'v21.0'));

        if ($pageId === '' || $token === '') {
            Log::info('Annonce FB broadcast skipped: Page id or access token missing.');
            return;
        }

        $brand   = $annonce->brand->name ?? (string) ($annonce->mark ?? '');
        $model   = $annonce->modeleRelation->name ?? (string) ($annonce->modele ?? '');
        $message = $this->buildShareMessage($annonce);
        $link    = $this->detailUrl($annonce, $brand, $model);

        $base = [
            'channel'      => 'facebook',
            'subject_type' => 'annonce',
            'subject_id'   => $annonce->id,
        ];
        try {
            $response = Http::timeout(8)->asForm()->post(
                "https://graph.facebook.com/{$apiVer}/{$pageId}/feed",
                ['message' => $message, 'link' => $link, 'access_token' => $token]
            );
            if ($response->successful()) {
                WhatsappBroadcast::record($base + ['status' => 'sent']);
            } else {
                Log::warning('Annonce FB post failed: HTTP ' . $response->status() . ' — ' . $response->body());
                WhatsappBroadcast::record($base + [
                    'status'     => 'failed',
                    'error_code' => (string) $response->status(),
                    'error_text' => (string) $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Annonce FB post exception: ' . $e->getMessage());
            WhatsappBroadcast::record($base + [
                'status'     => 'failed',
                'error_text' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Variables template Meta pour une NOUVELLE annonce :
     *   {{1}} marque + modèle         (ex. « BMW Série 3 »)
     *   {{2}} année                   (ex. « 2021 »)
     *   {{3}} prix formaté MAD        (ex. « 185 000 MAD »)
     *   {{4}} ville                   (ex. « Casablanca »)
     *   {{5}} URL de l'annonce
     */
    private function buildTemplateVariables(Annonces $annonce): array
    {
        $brand  = $annonce->brand->name ?? (string) ($annonce->mark ?? '');
        $model  = $annonce->modeleRelation->name ?? (string) ($annonce->modele ?? '');
        $car    = trim($brand . ' ' . $model) ?: 'Véhicule';
        $year   = (string) ($annonce->year ?? '—');
        $price  = $annonce->prix
            ? number_format((int) $annonce->prix, 0, ',', ' ') . ' MAD'
            : 'Prix sur demande';
        $city   = (string) ($annonce->city ?? 'Maroc');
        $url    = $this->detailUrl($annonce, $brand, $model);

        return [$car, $year, $price, $city, $url];
    }

    private function detailUrl(Annonces $annonce, string $brand, string $model): string
    {
        $slug = fn ($s) => str_replace(' ', '-', trim((string) $s)) ?: '-';
        return route('achat.detail', [
            'marque' => $slug($brand),
            'modele' => $slug($model),
            'id'     => $annonce->id,
        ]);
    }

    /** Message prêt-à-coller (chaîne WhatsApp / groupe Facebook). */
    public function buildShareMessage(Annonces $annonce): string
    {
        $brand  = $annonce->brand->name ?? (string) ($annonce->mark ?? '');
        $model  = $annonce->modeleRelation->name ?? (string) ($annonce->modele ?? '');
        $car    = trim($brand . ' ' . $model) ?: 'Véhicule';
        $year   = $annonce->year ?: null;
        $price  = $annonce->prix ? number_format((int) $annonce->prix, 0, ',', ' ') . ' MAD' : null;
        $city   = $annonce->city ?: null;
        $km     = $annonce->km ?: null;
        $url    = $this->detailUrl($annonce, $brand, $model);

        $lines = [];
        $lines[] = '🚗 Nouvelle annonce sur NADO';
        $lines[] = '';
        $lines[] = '📍 ' . $car . ($year ? ' (' . $year . ')' : '');
        if ($price) $lines[] = '💰 ' . $price;
        if ($city)  $lines[] = '🏙 ' . $city;
        if ($km)    $lines[] = '🛣 ' . number_format((int) $km, 0, ',', ' ') . ' km';
        $lines[] = '';
        $lines[] = '👉 ' . $url;

        return implode("\n", $lines);
    }
}
