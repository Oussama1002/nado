{{--
    OwnerReview surfacing — shown when there are at least 3 approved reviews.
    Pulls live via App\Models\OwnerReview::aggregateFor($modelId).
--}}
@php
    $reviews = [];
    $agg     = ['count' => 0, 'avg' => 0];
    if (class_exists(\App\Models\OwnerReview::class)) {
        $agg     = \App\Models\OwnerReview::aggregateFor($model['id']);
        $reviews = \App\Models\OwnerReview::approved()
            ->where('modele_id', $model['id'])
            ->latest()
            ->limit(6)
            ->get();
    }
@endphp

@if(($agg['count'] ?? 0) >= 3)
<section class="arg-section">
    <h2>{{ __('argus.partials.owner.title') }}</h2>
    <div class="arg-rev-head">
        <div class="arg-rev-avg">{{ number_format($agg['avg'], 1, ',', ' ') }} <span>{{ __('argus.partials.owner.out_of') }}</span></div>
        <div class="arg-rev-count">{{ __('argus.partials.owner.count', ['count' => $agg['count']]) }}</div>
    </div>
    <div class="arg-rev-grid">
        @foreach($reviews as $r)
            <article class="arg-rev-card">
                <div class="arg-rev-stars">
                    @for($i = 1; $i <= 5; $i++)
                        <span class="{{ $i <= ($r->rating ?? 0) ? 'on' : 'off' }}">★</span>
                    @endfor
                </div>
                @if($r->title)
                    <h3 class="arg-rev-title">{{ $r->title }}</h3>
                @endif
                @if($r->body)
                    <p class="arg-rev-body">{{ \Illuminate\Support\Str::limit($r->body, 220) }}</p>
                @endif
                <div class="arg-rev-meta">
                    — {{ $r->reviewer->name ?? __('argus.partials.owner.anonymous') }}
                    @if($r->created_at) · {{ $r->created_at->isoFormat('MMM YY') }} @endif
                </div>
            </article>
        @endforeach
    </div>
</section>

<style>
    .arg-rev-head { display:flex; align-items:baseline; gap:12px; margin-bottom:14px; }
    .arg-rev-avg  { font-size:28px; font-weight:900; color:#1459DD; font-variant-numeric:tabular-nums; }
    .arg-rev-avg span { font-size:14px; color:#64748b; font-weight:700; }
    .arg-rev-count { font-size:13px; color:#64748b; font-weight:700; }
    .arg-rev-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(260px,1fr)); gap:12px; }
    .arg-rev-card { background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:14px; }
    .arg-rev-stars { color:#FDD817; font-size:14px; letter-spacing:1px; margin-bottom:6px; }
    .arg-rev-stars .off { color:#cbd5e1; }
    .arg-rev-title { font-size:14px; font-weight:800; margin:0 0 6px; }
    .arg-rev-body  { font-size:13px; color:#475569; margin:0 0 8px; line-height:1.5; }
    .arg-rev-meta  { font-size:11px; color:#94a3b8; font-weight:700; text-transform:uppercase; letter-spacing:.05em; }
</style>
@endif
