{{--
    Structured data for the model page: Product with AggregateOffer (MAD),
    Brand and Vehicle (schema.org Car). Not emitted on thin-data pages.
--}}
@if(! ($is_thin_data ?? false) && ($headline['median'] ?? 0) > 0)
    @php
        $low  = (int) round(($headline['p25'] ?? $headline['median']) * 0.95);
        $high = (int) round(($headline['p75'] ?? $headline['median']) * 1.05);
        $jsonld = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Product',
            'name'        => $brand['name'] . ' ' . $model['name'] . ' — prix occasion Maroc',
            'description' => 'Prix médian et fourchette d\'une ' . $brand['name'] . ' ' . $model['name']
                             . ' d\'occasion au Maroc, calculés à partir de ' . ($headline['listings_count'] ?? 0)
                             . ' annonces NADO actives.',
            'brand'       => [
                '@type' => 'Brand',
                'name'  => $brand['name'],
            ],
            'offers'      => [
                '@type'         => 'AggregateOffer',
                'priceCurrency' => 'MAD',
                'lowPrice'      => $low,
                'highPrice'     => $high,
                'offerCount'    => (int) ($headline['listings_count'] ?? 0),
            ],
        ];
    @endphp
    <script type="application/ld+json">
        {!! json_encode($jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endif
