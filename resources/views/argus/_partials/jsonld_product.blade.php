{{--
    Structured data for the model page: Product with AggregateOffer (MAD),
    Brand and Vehicle (schema.org Car). Not emitted on thin-data pages.
--}}
@if(! ($is_thin_data ?? false) && ($headline['median'] ?? 0) > 0)
    @php
        $low  = (int) round(($headline['p25'] ?? $headline['median']) * 0.95);
        $high = (int) round(($headline['p75'] ?? $headline['median']) * 1.05);
        $priceLabel = number_format($headline['median'], 0, ',', ' ') . ' MAD';
        $jsonld = [
            '@context'    => 'https://schema.org',
            '@type'       => ['Product', 'Car'],
            'name'        => $brand['name'] . ' ' . $model['name'],
            'url'         => url()->current(),
            'description' => __('argus.model.seo.description', [
                'brand' => $brand['name'],
                'model' => $model['name'],
                'price' => $priceLabel,
            ]),
            'brand'       => [
                '@type' => 'Brand',
                'name'  => $brand['name'],
            ],
            'model'       => $model['name'],
            'vehicleModelDate' => (string) date('Y'),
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
