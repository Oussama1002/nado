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

    // ─── Partials (included inside the model page) ───────────────────────
    'partials' => [
        'faq' => [
            'title'        => 'Questions fréquentes',
            'q1'           => "Quel est le prix médian d'une :brand :model au Maroc ?",
            'a1_with_data' => "La médiane des annonces NADO actives est d'environ :price MAD, calculée sur :count annonces.",
            'a1_no_data'   => "Pas encore assez d'annonces actives pour établir un prix médian fiable sur ce modèle.",
            'q2'           => "Comment est calculé le prix d'une :brand :model sur Argus Nado ?",
            'a2'           => "On agrège toutes les annonces NADO actives du modèle, on en extrait la médiane nationale et par année, puis on applique le barème interne (âge, kilométrage, état, options) pour la version personnalisée via l'outil « Estimation gratuite ».",
            'q3'           => "Est-ce qu'une :brand :model se vend plus cher dans certaines villes ?",
            'a3'           => "Oui. L'onglet « Prix par ville » plus haut montre l'écart par rapport à la médiane nationale. En général, Casablanca et Rabat tirent le marché vers le haut tandis que les villes de l'intérieur pratiquent des prix plus bas.",
            'q4'           => "Comment vendre ma :brand :model rapidement ?",
            'a4'           => "Deux options : publier l'annonce sur NADO au prix médian pour toucher le marché libre, ou utiliser « Reprise » pour recevoir une offre instantanée de notre équipe.",
            'q5'           => "Puis-je estimer le prix de ma :brand :model selon son kilométrage et son état ?",
            'a5'           => "Oui — l'outil « Estimation rapide » sur cette page prend année et kilométrage, et l'assistant « Estimation détaillée » prend en plus l'état, l'entretien et les options.",
        ],
        'jsonld' => [
            'name_suffix' => ':brand :model — prix occasion Maroc',
            'description' => "Prix médian et fourchette d'une :brand :model d'occasion au Maroc, calculés à partir de :count annonces NADO actives.",
        ],
        'options_impact' => [
            'title'    => 'Impact des options sur le prix',
            'subtitle' => "Médiane des annonces avec l'option comparée à celles sans, sur ce modèle.",
            'counts'   => '· :with avec / :without sans',
        ],
        'reviews' => [
            'title'     => "Ce qu'en disent les propriétaires",
            'count'     => ':count avis approuvés',
            'anonymous' => 'Anonyme',
        ],
        'similar' => [
            'title'    => 'Autres :brand',
            'listings' => ':count annonces',
        ],
        'trend' => [
            'title'      => 'Tendance des prix (12 mois)',
            'aria_label' => 'Médiane mensuelle des prix sur 12 mois',
            'tooltip'    => ':label · :median MAD (:count ann.)',
        ],
        'ville' => [
            'title'    => 'Prix par ville',
            'subtitle' => 'Écart par rapport à la médiane nationale du modèle, à partir de 3 annonces minimum par ville.',
            'count'    => '· :count ann.',
        ],
        'pro' => [
            'badge'            => 'Pro',
            'title'            => 'Insights Pro',
            'subtitle'         => 'Visible pour les comptes professionnels (flotte&enchère) et les administrateurs.',
            'sellers_label'    => 'Vendeurs actifs',
            'sellers_hint'     => 'Numéros distincts annonçant ce modèle actuellement.',
            'suggested_label'  => "Prix d'achat suggéré",
            'suggested_hint'   => 'Médiane − :pct% (base de négociation marge revente).',
            'confidence_label' => 'Fiabilité',
            'confidence_hint'  => 'Basée sur :count comparables.',
        ],
        'quick' => [
            'title'        => 'Estimation rapide',
            'subtitle'     => "Changez l'année et le kilométrage pour voir comment le prix bouge pour une :brand :model.",
            'year'         => 'Année',
            'km'           => 'Kilométrage',
            'submit'       => 'Estimer',
            'details_cta'  => 'Estimation détaillée →',
            'currency'     => 'MAD',
            'locale'       => 'fr-FR',
            'btn_loading'  => '…',
            'generic_error' => 'Erreur :code',
            'confidence'   => 'Confiance :level · :count annonces comparables',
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
