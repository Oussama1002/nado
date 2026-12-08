{{--
    "Autres modèles" tiles — same brand first, then same tier.
    Expects $similar_models = [{brand:[name,slug], model:[name,slug], median, listings_count, …}, …].
--}}
@if(count($similar_models ?? []))
<section class="arg-section">
    <h2>{{ __('argus.partials.similar.title', ['brand' => $brand['name']]) }}</h2>
    <div class="arg-sm-grid">
        @foreach($similar_models as $s)
            <a class="arg-sm-tile"
               href="{{ route('argus.model', ['brand' => $s['brand']['slug'], 'model' => $s['model']['slug']]) }}">
                <div class="arg-sm-name">{{ $s['model']['name'] }}</div>
                @if($s['median'] ?? null)
                    <div class="arg-sm-median">{{ number_format($s['median'], 0, ',', ' ') }} {{ __('argus.partials.quick.currency') }}</div>
                @endif
                <div class="arg-sm-meta">{{ __('argus.partials.similar.listings', ['count' => $s['listings_count']]) }}</div>
            </a>
        @endforeach
    </div>
</section>

<style>
    .arg-sm-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(180px,1fr)); gap:10px; }
    .arg-sm-tile { padding:12px 14px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; text-decoration:none; color:inherit; transition:border-color .15s, transform .15s; }
    .arg-sm-tile:hover { border-color:#1459DD; transform:translateY(-1px); text-decoration:none; color:inherit; }
    .arg-sm-name   { font-size:14px; font-weight:800; }
    .arg-sm-median { font-size:15px; font-weight:900; color:#1459DD; margin-top:4px; font-variant-numeric:tabular-nums; }
    .arg-sm-meta   { font-size:11px; color:#64748b; margin-top:2px; }
</style>
@endif
