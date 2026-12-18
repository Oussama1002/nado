<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Valeurs de configuration par défaut du marketplace (doc 02 — §6.bis.2 / §6.bis.6).
 *
 * Idempotent : updateOrCreate sur la clé. Ne réécrase PAS une valeur déjà
 * modifiée en admin (seuls label/type/meta sont rafraîchis).
 *
 * Format d'une ligne : [suffixe, type, défaut, label, is_toggle, is_secret]
 * La clé stockée est "<group>.<suffixe>".
 */
class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->definitions() as $group => $rows) {
            $order = 0;
            foreach ($rows as $row) {
                [$suffix, $type, $default, $label] = $row;
                $isToggle    = $row[4] ?? ($type === 'bool');
                $isSecret    = $row[5] ?? false;
                $description = $row[6] ?? null;
                $fullKey     = "$group.$suffix";

                $existing = Setting::where('key', $fullKey)->first();

                Setting::updateOrCreate(
                    ['key' => $fullKey],
                    [
                        'group'         => $group,
                        // ne pas écraser une valeur déjà saisie en admin
                        'value'         => $existing
                            ? $existing->value
                            : Setting::prepareForStorage($type, $default),
                        'type'          => $type,
                        'label'         => $label,
                        'description'   => $description,
                        'is_toggle'     => $isToggle,
                        'is_secret'     => $isSecret,
                        'display_order' => $order++,
                    ]
                );
            }
        }

        Setting::flushCache();
    }

    private function definitions(): array
    {
        return [
            // ───────────────────────── payments ─────────────────────────
            'payments' => [
                ['cmi.enabled', 'bool', true, 'CMI activé'],
                ['cmi.merchant_id', 'string', '', 'CMI — ID marchand', false, true],
                ['cmi.store_key', 'string', '', 'CMI — Clé secrète', false, true],
                ['stripe.enabled', 'bool', false, 'Stripe activé'],
                ['stripe.key', 'string', '', 'Stripe — Clé publique', false, true],
                ['stripe.secret', 'string', '', 'Stripe — Clé secrète', false, true],
                ['cash.enabled', 'bool', true, 'Paiement cash (saisi par admin)'],
                ['bank_transfer.enabled', 'bool', true, 'Virement bancaire autorisé'],
                ['tva_rate', 'percent', 20, 'Taux TVA (%)'],
                ['currency', 'string', 'MAD', 'Devise'],
                ['test_mode', 'bool', true, 'Mode test / sandbox'],
            ],

            // ───────────────────────── tokens ───────────────────────────
            // Monnaie interne : 1 token = 1 MAD. Les COÛTS ci-dessous sont une
            // monnaie d'essai (volontairement < au tarif MAD réel) pour que les
            // 100 tokens offerts laissent tester plusieurs fonctions. Tout est
            // réglable ici sans redéploiement. Coût = 0 → action gratuite.
            'tokens' => [
                ['enabled', 'bool', true, 'Système de tokens activé'],
                ['signup_bonus', 'int', 100, 'Tokens offerts à l\'inscription'],
                ['loyalty_bonus_enabled', 'bool', true, 'Cadeau fidélité quand le solde tombe à 0'],
                ['loyalty_bonus', 'int', 100, 'Tokens offerts (fidélité, une seule fois)'],
                ['cost.estimation', 'int', 20, 'Coût — Estimation / Argus'],
                ['cost.demande', 'int', 10, 'Coût — Déposer une demande'],
                ['cost.annonce_premium', 'int', 50, 'Coût — Annonce premium (à l\'approbation)'],
                ['cost.legalcheck', 'int', 30, 'Coût — Vérification légale (NARSA)'],
                ['cost.boost_badge', 'int', 25, 'Coût — Badge « Vérifié »'],
                ['cost.boost_video', 'int', 50, 'Coût — Mise en avant vidéo'],
                ['cost.boost_highlight', 'int', 50, 'Coût — Mise en avant (highlight)'],
                ['cost.boost_homepage_24h', 'int', 15, 'Coût — Boost homepage 24h'],
                ['cost.boost_homepage_7d', 'int', 60, 'Coût — Boost homepage 7j'],
                ['cost.boost_top_category', 'int', 40, 'Coût — Top catégorie 7j'],
                ['cost.banner', 'int', 300, 'Coût — Bannière (1 mois)'],
                ['cost.lead_buyer', 'int', 60, 'Coût — Lead acheteur'],
                ['cost.lead_finance', 'int', 80, 'Coût — Lead financement'],
                ['cost.lead_reprise', 'int', 50, 'Coût — Lead reprise'],
            ],

            // ───────────────────────── packs ────────────────────────────
            'packs' => [
                ['enabled', 'bool', true, 'Système de packs activé'],
                ['free_enabled', 'bool', true, 'Pack gratuit activé'],
                ['pack1_price', 'decimal', 0, 'Pack 1 — Prix (MAD)'],
                ['pack1_duration', 'int', 7, 'Pack 1 — Durée (jours)'],
                ['pack2_price', 'decimal', 149, 'Pack 2 (Essentiel) — Prix'],
                ['pack2_duration', 'int', 10, 'Pack 2 — Durée (jours)'],
                ['pack3_price', 'decimal', 249, 'Pack 3 (Standard) — Prix'],
                ['pack3_duration', 'int', 20, 'Pack 3 — Durée (jours)'],
                ['pack4_price', 'decimal', 449, 'Pack 4 (Premium) — Prix'],
                ['pack4_duration', 'int', 30, 'Pack 4 — Durée (jours)'],
                ['pack5_price', 'decimal', 799, 'Pack 5 (Vitrine Pro) — Prix'],
                ['pack5_duration', 'int', 60, 'Pack 5 — Durée (jours)'],
                ['promo_active', 'bool', false, 'Promotion active'],
                ['promo_discount_percent', 'percent', 20, 'Remise promo (%)'],
                ['promo_ends_at', 'string', '', 'Fin de la promo (YYYY-MM-DD)', false],
            ],

            // ───────────────────────── pro_plans ────────────────────────
            'pro_plans' => [
                ['enabled', 'bool', true, 'Abonnements Pro activés'],
                ['trial_days_global', 'int', 14, 'Jours d\'essai par défaut'],
                ['auto_renew_default', 'bool', true, 'Renouvellement auto par défaut'],
                ['yearly_discount_months', 'int', 2, 'Mois offerts en facturation annuelle'],
            ],

            // ───────────────────────── boosts ───────────────────────────
            'boosts' => [
                ['enabled', 'bool', true, 'Boosts activés'],
                ['homepage_24h_price', 'decimal', 49, 'Boost homepage 24h'],
                ['homepage_7d_price', 'decimal', 249, 'Boost homepage 7j'],
                ['top_category_price', 'decimal', 149, 'Top catégorie 7j'],
                ['verified_badge_price', 'decimal', 99, 'Badge « Vérifié »'],
                ['video_feature_price', 'decimal', 199, 'Mise en avant vidéo'],
                ['pack_combo_price', 'decimal', 490, 'Pack visibilité (combo)'],
            ],

            // ───────────────────────── auctions ─────────────────────────
            'auctions' => [
                ['enabled', 'bool', true, 'Module enchères activé'],
                ['listing_fee', 'decimal', 99, 'Frais d\'inscription véhicule'],
                ['listing_fee_refundable', 'bool', true, 'Frais remboursés si vente'],
                ['seller_commission_rate', 'percent', 3, 'Commission vendeur (%)'],
                ['buyer_premium_rate', 'percent', 4, 'Prime acheteur (%)'],
                ['reserve_not_met_fee', 'decimal', 50, 'Pénalité réserve non atteinte'],
                ['highlight_price', 'decimal', 199, 'Mise en avant enchère'],
                ['warranty_7d_rate', 'percent', 1, 'Garantie 7 jours (%)'],
                ['min_bid_increment', 'decimal', 500, 'Incrément min. d\'enchère'],
                ['auto_extend_minutes', 'int', 2, 'Prolongation auto (minutes)'],
            ],

            // ──────────── annonces (diffusion multi-canaux) ──────────────
            // Nouvelle annonce approuvée → broadcast WhatsApp (template Meta)
            // vers les numéros Pros + post Facebook Page. Flags OFF par
            // défaut : on les active une fois le template Meta validé.
            'annonces' => [
                ['broadcast_whatsapp_enabled', 'bool', false,
                    'Diffusion WhatsApp vers les Pros à l\'approbation d\'une annonce',
                    true, false,
                    'Nécessite un template Meta approuvé (différent de celui des demandes).'],
                ['whatsapp_template_name', 'string', '',
                    'Nom exact du template Meta approuvé (ex. nouvelle_annonce_pros)',
                    false, false],
                ['whatsapp_template_lang', 'string', 'fr',
                    'Langue du template (code BCP-47)',
                    false, false],
                ['broadcast_facebook_enabled', 'bool', false,
                    'Publication automatique sur la Page Facebook NADO activée',
                    true, false],
                ['facebook_page_id', 'string', '',
                    'ID Page Facebook (vide = fallback sur Demandes > FB Page ID)',
                    false, false],
                ['facebook_page_access_token', 'string', '',
                    'Page Access Token (vide = fallback sur Demandes > FB token)',
                    false, true],
            ],

            // ──────────── demandes (diffusion multi-canaux) ──────────────
            // Nouvelle demande acheteur → broadcast WhatsApp (template Meta)
            // vers les numéros "Pros" + post Facebook Page + message prêt-
            // à-coller pour la chaîne WhatsApp (pas d'API Channels).
            'demandes' => [
                ['broadcast_whatsapp_enabled', 'bool', false,
                    'Diffusion WhatsApp vers les numéros Pros activée',
                    true, false,
                    'Nécessite un template Meta approuvé + une liste de Pros (Admin > Demandes > Pros WhatsApp).'],
                ['whatsapp_template_name', 'string', '',
                    'Nom exact du template Meta approuvé (ex. nouvelle_demande_pros)',
                    false, false],
                ['whatsapp_template_lang', 'string', 'fr',
                    'Langue du template (code BCP-47, ex. fr, ar, en)',
                    false, false],
                ['broadcast_facebook_enabled', 'bool', false,
                    'Publication automatique sur la Page Facebook NADO activée',
                    true, false,
                    'Les Groupes ne sont plus postables via l\'API depuis 2020 : on utilise le message prêt-à-coller.'],
                ['facebook_page_id', 'string', '',
                    'ID numérique de la Page Facebook NADO',
                    false, false],
                ['facebook_page_access_token', 'string', '',
                    'Page Access Token Facebook (long-lived, scope pages_manage_posts)',
                    false, true],
            ],

            // ──────────── community (confiance & contenu) ────────────────
            'community' => [
                ['seller_reviews', 'bool', false, 'Avis vendeurs / notes étoiles'],
                ['reviews_on_cards', 'bool', false, 'Badge note vendeur sur les cartes catalogue'],
                ['listing_qa', 'bool', false, 'Questions / réponses sur les annonces'],
                ['model_guides', 'bool', false, 'Guides modèles (SEO)'],
                ['blog_comments', 'bool', false, 'Commentaires publics sur le blog'],
                ['radio_episodes', 'bool', false, 'Épisodes / podcast Nado Radio'],
            ],

            // ──────────── discovery (expérience acheteur / catalogue) ────
            'discovery' => [
                ['favorites_on_cards', 'bool', false, 'Favoris (cœur) sur les cartes du catalogue'],
                ['compare', 'bool', false, 'Comparateur (barre de comparaison)'],
                ['saved_searches', 'bool', false, 'Recherches sauvegardées + alertes'],
                ['price_alerts', 'bool', false, 'Alertes baisse de prix (favoris)'],
                ['monthly_filter', 'bool', false, 'Filtre « mensualité max » + mensualité sur cartes'],
                ['smart_search', 'bool', false, 'Recherche marque/modèle tolérante (alias FR/AR/EN + ID)'],
                ['saved_search_max_matches', 'int', 12, 'Nb max de véhicules par email de recherche'],
            ],

            // ──────────── enchere (enchère compétitive live) ─────────────
            'enchere' => [
                ['live_bidding', 'bool', false, 'Enchère compétitive live activée (master on/off)'],
                ['default_min_increment', 'decimal', 1000, 'Incrément min. par défaut (MAD)'],
                ['antisnipe_seconds', 'int', 120, 'Fenêtre anti-sniping (secondes)'],
                ['max_extensions', 'int', 10, 'Nombre max. de prolongations anti-snipe'],
                ['outbid_email', 'bool', true, 'Email « vous avez été surenchéri »'],
                ['poll_seconds', 'int', 4, 'Fréquence de rafraîchissement live (secondes)'],
                ['deposit_threshold', 'decimal', 0, 'Seuil exigeant une caution (0 = désactivé)'],
            ],

            // ───────────────────────── finance ──────────────────────────
            'finance' => [
                ['enabled', 'bool', true, 'Module financement activé'],
                ['frais_dossier', 'decimal', 2000, 'Frais de dossier (MAD)'],
                ['assurance_annuelle', 'decimal', 235, 'Assurance annuelle (MAD)'],
                ['taux_defaut', 'percent', 13, 'Taux d\'intérêt par défaut (%)'],
                ['rapport_solvabilite_enabled', 'bool', true, 'Rapport solvabilité activé'],
                ['rapport_solvabilite_price', 'decimal', 149, 'Rapport solvabilité express'],
                ['min_amount', 'decimal', 20000, 'Montant minimum (MAD)'],
                ['max_amount', 'decimal', 800000, 'Montant maximum (MAD)'],
                ['max_duree_mois', 'int', 84, 'Durée maximum (mois)'],
            ],

            // ───────────────────────── leads ────────────────────────────
            'leads' => [
                ['enabled', 'bool', false, 'Marketplace de leads activé'],
                ['buyer_price', 'decimal', 200, 'Lead acheteur (MAD)'],
                ['finance_price', 'decimal', 300, 'Lead financement (MAD)'],
                ['reprise_price', 'decimal', 150, 'Lead reprise (MAD)'],
                ['insurance_price', 'decimal', 100, 'Lead assurance (MAD)'],
                ['wallet_min_topup', 'decimal', 500, 'Recharge wallet minimum'],
                ['wallet_bonus_1000', 'percent', 5, 'Bonus wallet dès 1000 MAD (%)'],
            ],

            // ───────────────────────── ads ──────────────────────────────
            'ads' => [
                ['banners.enabled', 'bool', true, 'Bannières activées'],
                ['banners.left_1w', 'decimal', 490, 'Bannière gauche — 1 sem.'],
                ['banners.left_1m', 'decimal', 1490, 'Bannière gauche — 1 mois'],
                ['banners.right_1m', 'decimal', 1490, 'Bannière droite — 1 mois'],
                ['banners.center_1m', 'decimal', 2990, 'Bannière centre — 1 mois'],
                ['banners.homepage_card_1m', 'decimal', 1190, 'Carte homepage — 1 mois'],
                ['banners.full_package_1m', 'decimal', 4990, 'Package complet — 1 mois'],
                ['videos.enabled', 'bool', true, 'Vidéos pub activées'],
                ['videos.slot_7d', 'decimal', 390, 'Slot vidéo 7j'],
                ['videos.slot_30d', 'decimal', 1290, 'Slot vidéo 30j'],
                ['videos.production_price', 'decimal', 990, 'Production vidéo'],
                ['stories.enabled', 'bool', true, 'Stories activées'],
                ['stories.single_24h', 'decimal', 99, '1 story 24h'],
                ['stories.pack_5', 'decimal', 390, '5 stories / semaine'],
                ['stories.pack_20', 'decimal', 1290, '20 stories / mois'],
                ['social.enabled', 'bool', true, 'Social posts activés'],
                ['social.single_post', 'decimal', 149, 'Post simple'],
                ['social.reel', 'decimal', 290, 'Reel / vidéo'],
                ['social.pack_10', 'decimal', 1190, 'Pack 10 / mois'],
                ['articles.enabled', 'bool', true, 'Articles sponsorisés activés'],
                ['articles.sponsored_price', 'decimal', 490, 'Article sponsorisé'],
                ['articles.sponsored_with_social', 'decimal', 790, 'Article + partage social'],
                ['push.enabled', 'bool', true, 'Push sponsorisé activé'],
                ['push.price', 'decimal', 290, 'Push notification ciblée'],
                ['email.enabled', 'bool', true, 'Email sponsorisé activé'],
                ['email.price', 'decimal', 490, 'Email newsletter sponsor'],
            ],

            // ───────────────────────── estimation ───────────────────────
            'estimation' => [
                ['free_enabled', 'bool', true, 'Estimation gratuite activée'],
                ['pdf_report_enabled', 'bool', true, 'Rapport PDF activé'],
                ['pdf_report_price', 'decimal', 99, 'Rapport PDF signé'],
                ['inspection_enabled', 'bool', true, 'Inspection physique activée'],
                ['inspection_price', 'decimal', 390, 'Rapport + inspection'],
                ['expert_pack_enabled', 'bool', true, 'Pack reprise expert activé'],
                ['expert_pack_price', 'decimal', 690, 'Pack reprise expert'],
            ],

            // ───────────────────────── partners ─────────────────────────
            'partners' => [
                ['insurance.enabled', 'bool', false, 'Assurance activée'],
                ['insurance.commission_rate', 'percent', 12, 'Assurance — commission (%)'],
                ['warranty.enabled', 'bool', false, 'Garantie étendue activée'],
                ['warranty.commission_rate', 'percent', 15, 'Garantie — commission (%)'],
                ['transport.enabled', 'bool', false, 'Transport activé'],
                ['transport.commission_rate', 'percent', 20, 'Transport — commission (%)'],
                ['ct.enabled', 'bool', false, 'Contrôle technique activé'],
                ['ct.commission_rate', 'percent', 25, 'CT — commission (%)'],
                ['immat.enabled', 'bool', false, 'Immatriculation activée'],
                ['immat.commission_rate', 'percent', 30, 'Immat — commission (%)'],
            ],

            // ───────────────────────── radio ────────────────────────────
            'radio' => [
                ['enabled', 'bool', false, 'Nado Radio activé (master on/off)'],
                ['mini_player', 'bool', false, 'Mini-player flottant site-wide'],
                ['title', 'string', 'Nado Radio', 'Titre affiché sur la page', false],
                ['tagline', 'string', 'La bande-son de NADO', 'Sous-titre affiché sur la page', false],
            ],

            // ───────────────────────── ai (carte grise) ─────────────────
            'ai' => [
                ['cartegrise_enabled', 'bool', false, 'Pré-remplissage carte grise (master on/off)'],
                ['tesseract_path', 'string', 'tesseract', 'Chemin du binaire Tesseract', false],
                ['ocr_lang', 'string', 'fra+eng', 'Langues OCR Tesseract', false],
                ['max_upload_mb', 'int', 8, 'Taille max par image (Mo)'],
                ['rate_limit_per_hour', 'int', 10, 'Limite d\'extractions / client / heure'],
                ['min_confidence', 'percent', 50, 'Confiance minimale pour pré-remplir (%)'],
                ['retain_image', 'bool', false, 'Conserver l\'image après extraction (sinon purge)'],
            ],

            // ──────────────────── popups (promo services) ──────────────
            // Bannière "Expert NADO" : gérée depuis /admin/publications
            // (placement = front-expert-banner), pas via les settings.
            'popups' => [
                ['demandes_noresult', 'bool', false, 'Popup "Publier une demande" sur /achat + accueil (30 s, 7 j cooldown)'],
                ['autoenchere_promo', 'bool', false, 'Popup "Découvrir Auto-Enchère B2B" (slide-in site-wide, sauf pros déjà approuvés)'],
            ],

            // ──────────────────── legalcheck (opposition NARSA) ─────────
            'legalcheck' => [
                ['enabled', 'bool', false, 'Vérification situation légale (NARSA) activée'],
                ['require_admin_review', 'bool', true, 'Badge public seulement après validation admin'],
            ],

            // ──────────────────── whatsapp (OTP d'inscription) ──────────
            // Vides en seed : les credentials réels sont saisis en admin.
            // Provider : "meta" (WhatsApp Business Cloud API officielle).
            'whatsapp' => [
                ['enabled', 'bool', true,
                    'Envoi OTP WhatsApp activé',
                    true, false,
                    'Kill-switch : désactive tous les envois WhatsApp sans toucher au code.'],

                ['provider', 'string', 'meta',
                    'Fournisseur',
                    false, false,
                    'Toujours « meta » — API WhatsApp Business Cloud officielle de Meta.'],

                ['meta_phone_number_id', 'string', '',
                    'Meta — Phone Number ID',
                    false, true,
                    'developers.facebook.com → votre App → WhatsApp → API Setup → section « Send and receive messages » : copiez le « Phone number ID » (un long nombre, PAS le numéro visible +212…).'],

                ['meta_waba_id', 'string', '',
                    'Meta — WhatsApp Business Account ID (WABA)',
                    false, true,
                    'developers.facebook.com → votre App → WhatsApp → API Setup : copiez le « WhatsApp Business Account ID » (différent du Phone Number ID). Nécessaire pour gérer les modèles de messages depuis l\'admin.'],

                ['meta_access_token', 'string', '',
                    'Meta — Access Token (permanent)',
                    false, true,
                    'business.facebook.com → Paramètres → Utilisateurs → Utilisateurs système → ajouter → « Generate New Token » → choisir l\'App + permissions whatsapp_business_messaging et whatsapp_business_management. Jeton permanent, pas le token de test 24h.'],

                ['meta_template_name', 'string', 'otp_verification',
                    'Meta — Nom du template OTP',
                    false, false,
                    'business.facebook.com → WhatsApp Manager → Message Templates : copiez EXACTEMENT le nom de votre template approuvé (catégorie « Authentication », avec une variable {{1}} qui reçoit le code).'],

                ['meta_template_lang', 'string', 'fr',
                    'Meta — Langue du template',
                    false, false,
                    'Code langue du template approuvé (ex. fr, ar, en_US). Doit correspondre à la langue choisie lors de la création du template dans WhatsApp Manager.'],

                ['webhook_verify_token', 'string', '',
                    'Webhook — Verify Token',
                    false, true,
                    'Chaîne que VOUS choisissez (ex. nado_wa_2026). À saisir à l\'identique côté Meta : developers.facebook.com → votre App → WhatsApp → Configuration → Webhook → « Verify token ». URL du callback : https://autoenchere.ma/whatsapp/webhook'],

                ['webhook_app_secret', 'string', '',
                    'Webhook — App Secret',
                    false, true,
                    'developers.facebook.com → votre App → Paramètres → De base → « App secret » (cliquer « Afficher »). Sert à valider la signature X-Hub-Signature-256 de chaque webhook entrant.'],

                ['template_pv_name', 'string', '',
                    'Meta — Nom du template « PV de réception »',
                    false, false,
                    'Nom EXACT du template WhatsApp (catégorie UTILITY) utilisé par le bouton « Envoyer par WhatsApp » sur chaque PV de la fiche véhicule. Doit accepter 3 variables : {{1}} = véhicule, {{2}} = date du PV, {{3}} = résumé (OK / N anomalies). Laisser vide tant que le template n\'est pas APPROVED côté Meta.'],

                ['template_pv_lang', 'string', 'fr',
                    'Meta — Langue du template PV',
                    false, false,
                    'Code langue du template « PV de réception » (fr ou ar).'],
            ],

            // ───────────────────────── global ───────────────────────────
            'global' => [
                ['marketplace_enabled', 'bool', true, 'Marketplace ouvert'],
                ['maintenance_mode', 'bool', false, 'Mode maintenance'],
                ['registration_enabled', 'bool', true, 'Inscriptions ouvertes'],
                ['auctions_module', 'bool', true, 'Module enchères'],
                ['finance_module', 'bool', true, 'Module financement'],
                ['ads_module', 'bool', true, 'Module publicité'],
                ['leads_module', 'bool', false, 'Module leads B2B'],
            ],
            // ───────────────────────── argus (public pricing) ─────────────────
            'argus' => [
                ['enabled', 'bool', false, 'Argus Nado activé (kill-switch public)'],
                ['min_listings_to_publish', 'int', 10, 'Nombre min. d\'annonces pour publier une page modèle'],
                ['cache_ttl_minutes', 'int', 60, 'TTL du cache chaud (minutes)'],
                ['show_pro_insights', 'bool', true, 'Afficher l\'encart Pro sur la page modèle'],
                ['snapshot_top_n', 'int', 200, 'Nombre de modèles rafraîchis la nuit'],
                ['price_band_pct', 'int', 8, 'Bande ± % autour de la médiane pour la jauge "bonne affaire"'],
            ],
        ];
    }
}
