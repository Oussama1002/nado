{{--
    Quick estimator tile — reads brand/model from the surrounding model page.
    Calls GET /argus/quick-estimate on submit and renders {low, median, high}
    inline without reloading. Not cached (per spec §16).

    Required vars: $brand (array), $model (array), $headline (array).
--}}
<section class="arg-section arg-qe">
    <h2>{{ __('argus.partials.quick.title') }}</h2>
    <p class="arg-qe-sub">
        {!! __('argus.partials.quick.sub', ['vehicle' => '<strong>'.e($brand['name']).' '.e($model['name']).'</strong>']) !!}
    </p>

    {{-- Array built first: a multi-line json directive with nested calls breaks the Blade compiler. --}}
    @php
        $argQeI18n = [
            'btn'        => __('argus.partials.quick.btn'),
            'btn_wait'   => __('argus.partials.quick.btn_wait'),
            'conf_line'  => __('argus.partials.quick.conf_line', ['level' => '__LEVEL__', 'count' => '__COUNT__']),
            'err_prefix' => __('argus.partials.quick.err_prefix'),
        ];
    @endphp
    <script id="argQeI18n" type="application/json">@json($argQeI18n)</script>

    <form id="argQeForm" class="arg-qe-form" data-endpoint="{{ route('argus.quick') }}"
          data-brand="{{ $brand['slug'] }}" data-model="{{ $model['slug'] }}">
        <div class="arg-qe-row">
            <label>{{ __('argus.partials.quick.year') }}
                <input type="number" name="year" min="1990" max="{{ (int) date('Y') + 1 }}"
                       value="{{ request('year', (int) date('Y') - 5) }}" required>
            </label>
            <label>{{ __('argus.partials.quick.km') }}
                <input type="number" name="km" min="0" max="500000" step="1000"
                       value="{{ request('km', 80000) }}" required>
            </label>
            <button type="submit" class="arg-qe-btn">{{ __('argus.partials.quick.btn') }}</button>
        </div>
    </form>

    <div id="argQeResult" class="arg-qe-result" aria-live="polite" hidden>
        <div class="arg-qe-band">
            <span class="arg-qe-low">—</span>
            <span class="arg-qe-median">—</span>
            <span class="arg-qe-high">—</span>
        </div>
        <div class="arg-qe-meta">
            <span class="arg-qe-confidence"></span>
            <a class="arg-qe-sellcta"
               href="{{ route('argus.estimation') }}?brand={{ $brand['slug'] }}&amp;model={{ $model['slug'] }}">
               {{ __('argus.partials.quick.detailed') }}
            </a>
        </div>
    </div>
    <div id="argQeError" class="arg-qe-error" role="alert" hidden></div>
</section>

<style>
    .arg-qe-sub { margin:-6px 0 14px; color:#64748b; font-size:13px; }
    .arg-qe-form .arg-qe-row { display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end; }
    .arg-qe-form label { display:flex; flex-direction:column; gap:4px; font-size:11px; font-weight:700;
        color:#475569; text-transform:uppercase; letter-spacing:.05em; flex:1; min-width:120px; }
    .arg-qe-form input { padding:9px 11px; border:1px solid #e2e8f0; border-radius:10px; font-size:14px;
        font-family:inherit; outline:none; background:#fff; }
    .arg-qe-form input:focus { border-color:#1459DD; box-shadow:0 0 0 3px rgba(20,89,221,.1); }
    .arg-qe-btn { padding:10px 20px; background:#1459DD; color:#fff; border:0; border-radius:10px;
        font-weight:800; font-size:14px; cursor:pointer; font-family:inherit; }
    .arg-qe-btn:hover { background:#0f47b2; }
    .arg-qe-btn:disabled { opacity:.6; cursor:wait; }

    .arg-qe-result { margin-top:16px; padding:14px 16px; background:#f8fafc; border:1px solid #e2e8f0;
        border-radius:12px; }
    .arg-qe-band { display:grid; grid-template-columns:1fr 1.4fr 1fr; align-items:baseline; gap:8px;
        font-variant-numeric:tabular-nums; }
    .arg-qe-low, .arg-qe-high { font-size:14px; color:#64748b; font-weight:700; }
    .arg-qe-low { text-align:left; }
    .arg-qe-high { text-align:right; }
    .arg-qe-median { font-size:26px; font-weight:900; color:#1459DD; text-align:center; }
    .arg-qe-meta { display:flex; justify-content:space-between; align-items:center; margin-top:10px;
        font-size:12px; }
    .arg-qe-confidence { color:#64748b; }
    .arg-qe-sellcta { color:#1459DD; font-weight:700; text-decoration:none; }
    .arg-qe-sellcta:hover { text-decoration:underline; }

    .arg-qe-error { margin-top:12px; padding:10px 12px; background:#fef2f2; border:1px solid #fecaca;
        color:#991b1b; border-radius:10px; font-size:13px; }

    @media (max-width: 640px) {
        .arg-qe-form .arg-qe-row { flex-direction:column; align-items:stretch; }
        .arg-qe-btn { width:100%; padding:12px; }
        .arg-qe-median { font-size:22px; }
    }
    html[dir="rtl"] .arg-qe-low  { text-align:right; }
    html[dir="rtl"] .arg-qe-high { text-align:left; }
</style>

<script>
(function () {
    var form   = document.getElementById('argQeForm');
    var result = document.getElementById('argQeResult');
    var errBox = document.getElementById('argQeError');
    if (!form) return;
    var endpoint = form.dataset.endpoint;
    var brand    = form.dataset.brand;
    var model    = form.dataset.model;
    var btn      = form.querySelector('.arg-qe-btn');
    var i18n     = {};
    try { i18n = JSON.parse(document.getElementById('argQeI18n').textContent || '{}'); } catch (_) {}

    function fmt(n) {
        if (n == null) return '—';
        return Number(n).toLocaleString('fr-FR') + ' MAD';
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        errBox.hidden = true;
        var data = new FormData(form);
        var qs = new URLSearchParams({
            brand: brand, model: model,
            year:  data.get('year') || '',
            km:    data.get('km')   || '',
        }).toString();

        btn.disabled = true;
        btn.textContent = i18n.btn_wait || '…';

        try {
            var res = await fetch(endpoint + '?' + qs, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) {
                var errJson = {};
                try { errJson = await res.json(); } catch (_) {}
                throw new Error(errJson.error || errJson.message || ((i18n.err_prefix || 'Error') + ' ' + res.status));
            }
            var payload = await res.json();
            result.querySelector('.arg-qe-median').textContent    = fmt(payload.median);
            result.querySelector('.arg-qe-low').textContent       = fmt(payload.low);
            result.querySelector('.arg-qe-high').textContent      = fmt(payload.high);
            result.querySelector('.arg-qe-confidence').textContent =
                (i18n.conf_line || ':level · :count')
                    .replace('__LEVEL__', payload.confidence || '?')
                    .replace('__COUNT__', payload.comparables || 0);
            result.hidden = false;
        } catch (err) {
            errBox.textContent = err.message || String(err);
            errBox.hidden = false;
        } finally {
            btn.disabled = false;
            btn.textContent = i18n.btn || 'Estimer';
        }
    });
})();
</script>
