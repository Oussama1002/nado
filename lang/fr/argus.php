<?php

return [
    'nav' => [
        'label' => 'Prix',
    ],

    // Crumb word reused on brand/model/estimation pages.
    'crumb' => [
        'argus' => 'Argus',
    ],

    // ─── Hub (/argus) ────────────────────────────────────────────────────
    'hub' => [
        'seo' => [
            'title'       => "Prix voitures d'occasion au Maroc — Argus Nado",
            'description' => "Combien vaut une voiture d'occasion au Maroc ? Prix médians, tendances et comparables basés sur les annonces NADO actives.",
        ],
        'hero' => [
            'eyebrow'  => 'Argus Nado',
            'title'    => "Combien vaut une voiture d'occasion au Maroc ?",
            'subtitle' => "Prix médians, tendances et comparables basés sur des milliers d'annonces NADO actives. Choisissez le modèle qui vous intéresse.",
        ],
        'tile' => [
            'listings' => ':count annonces actives',
        ],
        'empty' => [
            'title' => 'Pas encore de données',
            'body'  => "Revenez quand quelques annonces auront été publiées.",
        ],
    ],

    // ─── Brand page (/argus/{brand}) ─────────────────────────────────────
    'brand' => [
        'seo' => [
            'title'       => "Prix :brand d'occasion au Maroc — Argus Nado",
            'description' => "Prix des différents modèles :brand d'occasion au Maroc — médianes, nombre d'annonces et kilométrages, basés sur les annonces NADO actives.",
        ],
        'hero' => [
            'title'    => 'Prix :brand au Maroc',
            'subtitle' => 'Médianes par modèle, calculées sur les annonces NADO actives.',
        ],
        'tile' => [
            'listings'  => ':count annonces',
            'km_median' => ':km km médian',
        ],
        'empty' => [
            'title' => 'Pas encore assez de données',
            'body'  => 'Aucun modèle :brand ne dépasse le seuil de publication pour le moment.',
        ],
    ],

    // ─── Model page (/argus/{brand}/{model}) — the money page ────────────
    'model' => [
        'seo' => [
            'title'          => "Prix :brand :model d'occasion au Maroc — Argus Nado",
            'description'    => "Prix médian d'une :brand :model d'occasion au Maroc — :price, fourchette et comparables basés sur les annonces NADO actives.",
            'price_pending'  => 'données en cours de constitution',
            'og_title'       => "Prix :brand :model d'occasion au Maroc — Argus Nado",
            'og_description' => 'Médiane, fourchette et comparables basés sur les annonces NADO actives.',
        ],
        'thin' => [
            'prefix' => 'Données insuffisantes.',
            'body'   => 'Moins de :min annonces actives pour ce modèle — les chiffres ci-dessous sont indicatifs.',
        ],
        'confidence_label' => 'Confiance',
        'hero' => [
            'title'     => 'Prix :brand :model au Maroc',
            'subtitle'  => 'Médianes calculées sur les annonces NADO actives.',
            'range'     => 'Fourchette : :min – :max MAD',
            'no_median' => '— pas de médiane disponible',
            'count'     => ':count annonces · médiane km :km',
            'km_none'   => '—',
        ],
        'table' => [
            'title'    => 'Prix par année',
            'year'     => 'Année',
            'listings' => 'Annonces',
            'median'   => 'Médiane',
            'range'    => 'Fourchette',
            'km'       => 'Km médian',
        ],
        'listings_title' => 'Annonces actives',
    ],

    // ─── Compare page (/argus/comparer) ──────────────────────────────────
    'compare' => [
        'seo'         => "Comparer les prix — Argus Nado",
        'description' => "Comparez deux modèles côte à côte : prix médian, nombre d'annonces et kilométrage médian.",
        'title'       => 'Comparez deux modèles',
        'subtitle'    => "Sélectionnez deux modèles pour comparer prix médian, nombre d'annonces et kilométrage médian.",
        'pick_a'      => 'Premier modèle',
        'pick_b'      => 'Second modèle',
        'placeholder' => '— choisir un modèle —',
        'empty'       => 'Aucune sélection',
        'apply'       => 'Comparer',
        'stat_median' => 'Prix médian',
        'stat_count'  => 'Annonces',
        'stat_km'     => 'Km médian',
        'view_page'   => 'Voir la page du modèle →',
        'cheaper'     => ':name est en médiane plus abordable de :diff MAD (:pct%).',
    ],

    // ─── Estimation wizard (/argus/estimation) ───────────────────────────
    'estimation' => [
        'seo_title' => 'Estimation gratuite voiture occasion — Argus Nado',
        'crumb'     => 'Estimation',
        'head' => [
            'title'    => 'Estimation gratuite de votre voiture',
            'subtitle' => '3 étapes, 2 minutes, résultat détaillé.',
        ],
        'steps' => [
            's1' => '1 · Véhicule',
            's2' => '2 · Caractéristiques',
            's3' => '3 · État & options',
        ],
        'step1' => [
            'title'        => 'Votre véhicule',
            'brand'        => 'Marque *',
            'model'        => 'Modèle *',
            'first_reg'    => '1ʳᵉ mise en circulation *',
            'km'           => 'Kilométrage *',
            'select_ph'    => '— Sélectionner —',
            'model_locked' => "— Choisissez d'abord une marque —",
            'next'         => 'Suivant →',
        ],
        'step2' => [
            'title'       => 'Caractéristiques',
            'fuel'        => 'Carburant *',
            'owners'      => 'Propriétaires',
            'maintenance' => 'Entretien *',
            'accident'    => 'Accident *',
            'city'        => 'Ville',
            'city_opt'    => '(facultatif)',
            'back'        => '← Retour',
            'next'        => 'Suivant →',
        ],
        'step3' => [
            'title'    => 'État & options',
            'mech'     => 'État mécanique *',
            'body'     => 'Carrosserie *',
            'interior' => 'Intérieur *',
            'options'  => 'Options présentes',
            'back'     => '← Retour',
            'submit'   => "Calculer l'estimation",
        ],
        'result' => [
            'label'       => 'Prix estimé',
            'band'        => 'Fourchette : :min – :max MAD',
            'meta'        => 'Confiance :level · :count annonces comparables',
            'final_price' => 'Prix final',
        ],
        'cta' => [
            'publish' => '🚗 Publier cette annonce maintenant',
            'reprise' => '💰 Recevoir une offre instantanée',
        ],
        'js' => [
            'loading'      => '— Chargement… —',
            'cant_load'    => '— Impossible de charger les modèles —',
            'select_ph'    => '— Sélectionner —',
            'model_locked' => "— Choisissez d'abord une marque —",
            'error_prefix' => 'Erreur',
        ],
    ],

    // ─── Legacy keys used elsewhere ──────────────────────────────────────
    'hero' => [
        'eyebrow'  => 'Argus Nado',
        'title'    => "Combien vaut une voiture d'occasion au Maroc ?",
        'subtitle' => "Prix médians, tendances et comparables basés sur des milliers d'annonces NADO actives.",
    ],
    'table' => [
        'year'     => 'Année',
        'median'   => 'Prix médian',
        'listings' => 'Annonces',
        'km'       => 'Km médian',
        'p25'      => '25e percentile',
        'p75'      => '75e percentile',
    ],
    'cta' => [
        'publish_now' => 'Publier cette annonce maintenant',
        'offer_now'   => 'Recevoir une offre instantanée',
        'compare'     => 'Comparer deux modèles',
        'estimate'    => 'Estimer ma voiture',
    ],
    'thin' => [
        'banner' => "Données insuffisantes pour ce modèle — revenez bientôt.",
    ],
    'seo' => [
        'model_title' => "Prix d'une :brand :model d'occasion au Maroc — :median MAD médian | Nado Argus",
    ],
];
