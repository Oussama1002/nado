{{--
    Model FAQ — rendered on-page AND emitted as FAQPage LD-JSON for SEO.
    Questions are templated from the model/brand/headline data.
--}}
@php
    $median        = $headline['median'] ?? null;
    $listingsCount = $headline['listings_count'] ?? 0;
    $brandName     = $brand['name'];
    $modelName     = $model['name'];

    $faqs = [
        [
            'q' => "Quel est le prix médian d'une {$brandName} {$modelName} au Maroc ?",
            'a' => $median
                ? "La médiane des annonces NADO actives est d'environ "
                  . number_format($median, 0, ',', ' ') . " MAD, calculée sur {$listingsCount} annonces."
                : "Pas encore assez d'annonces actives pour établir un prix médian fiable sur ce modèle.",
        ],
        [
            'q' => "Comment est calculé le prix d'une {$brandName} {$modelName} sur Argus Nado ?",
            'a' => "On agrège toutes les annonces NADO actives du modèle, on en extrait la médiane "
                   . "nationale et par année, puis on applique le barème interne (âge, kilométrage, état, options) "
                   . "pour la version personnalisée via l'outil « Estimation gratuite ».",
        ],
        [
            'q' => "Est-ce qu'une {$brandName} {$modelName} se vend plus cher dans certaines villes ?",
            'a' => "Oui. L'onglet « Prix par ville » plus haut montre l'écart par rapport à la médiane nationale. "
                   . "En général, Casablanca et Rabat tirent le marché vers le haut tandis que les villes de l'intérieur "
                   . "pratiquent des prix plus bas.",
        ],
        [
            'q' => "Comment vendre ma {$brandName} {$modelName} rapidement ?",
            'a' => "Deux options : publier l'annonce sur NADO au prix médian pour toucher le marché libre, "
                   . "ou utiliser « Reprise » pour recevoir une offre instantanée de notre équipe.",
        ],
        [
            'q' => "Puis-je estimer le prix de ma {$brandName} {$modelName} selon son kilométrage et son état ?",
            'a' => "Oui — l'outil « Estimation rapide » sur cette page prend année et kilométrage, et l'assistant "
                   . "« Estimation détaillée » prend en plus l'état, l'entretien et les options.",
        ],
    ];

    $faqJsonLd = [
        '@context' => 'https://schema.org',
        '@type'    => 'FAQPage',
        'mainEntity' => array_map(fn ($f) => [
            '@type'          => 'Question',
            'name'           => $f['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
        ], $faqs),
    ];
@endphp

<section class="arg-section arg-faq">
    <h2>Questions fréquentes</h2>
    <div class="arg-faq-list">
        @foreach($faqs as $f)
            <details class="arg-faq-item">
                <summary>{{ $f['q'] }}</summary>
                <p>{{ $f['a'] }}</p>
            </details>
        @endforeach
    </div>
</section>

@if(! ($is_thin_data ?? false))
<script type="application/ld+json">
    {!! json_encode($faqJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endif

<style>
    .arg-faq-list { display:flex; flex-direction:column; gap:8px; }
    .arg-faq-item { background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:12px 16px; }
    .arg-faq-item summary { font-size:14px; font-weight:800; cursor:pointer; list-style:none; outline:none; }
    .arg-faq-item summary::-webkit-details-marker { display:none; }
    .arg-faq-item summary::before { content:'+'; display:inline-block; width:18px; color:#1459DD; font-weight:900; }
    .arg-faq-item[open] summary::before { content:'−'; }
    .arg-faq-item p { margin:8px 0 0 18px; font-size:13px; color:#475569; line-height:1.5; }
</style>
