{{--
    Model FAQ — rendered on-page AND emitted as FAQPage LD-JSON for SEO.
    Questions are templated from the model/brand/headline data.
--}}
@php
    $median        = $headline['median'] ?? null;
    $listingsCount = $headline['listings_count'] ?? 0;
    $brandName     = $brand['name'];
    $modelName     = $model['name'];

    $replace = ['brand' => $brandName, 'model' => $modelName];

    $faqs = [
        [
            'q' => __('argus.partials.faq.q1', $replace),
            'a' => $median
                ? __('argus.partials.faq.a1_with_data', [
                    'price' => number_format($median, 0, ',', ' '),
                    'count' => $listingsCount,
                ])
                : __('argus.partials.faq.a1_no_data'),
        ],
        ['q' => __('argus.partials.faq.q2', $replace), 'a' => __('argus.partials.faq.a2')],
        ['q' => __('argus.partials.faq.q3', $replace), 'a' => __('argus.partials.faq.a3')],
        ['q' => __('argus.partials.faq.q4', $replace), 'a' => __('argus.partials.faq.a4')],
        ['q' => __('argus.partials.faq.q5', $replace), 'a' => __('argus.partials.faq.a5')],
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
    <h2>{{ __('argus.partials.faq.title') }}</h2>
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
