@extends('layouts.app')

@section('title', __('argus.estimation.seo_title'))

@section('content')
@php
    use App\Services\Valuation\VehicleValuationService as V;
@endphp
<style>
    .arg-wrap { max-width:900px; margin:40px auto 60px; padding:0 20px; font-family:'Inter',sans-serif; color:#0f172a; box-sizing:border-box; }
    .arg-wrap * { box-sizing:border-box; }
    .arg-crumb { font-size:12px; color:#64748b; margin-bottom:12px; }
    .arg-crumb a { color:#1459DD; text-decoration:none; }
    .arg-head { text-align:center; margin-bottom:28px; }
    .arg-head h1 { font-size:28px; font-weight:900; margin:0 0 6px; letter-spacing:-0.02em; }
    .arg-head p  { color:#64748b; font-size:14px; margin:0; }

    .arg-steps { display:flex; justify-content:center; gap:10px; margin-bottom:22px; }
    .arg-step-pill { font-size:11px; font-weight:800; padding:6px 12px; border-radius:999px; background:#f1f5f9; color:#64748b; text-transform:uppercase; letter-spacing:.06em; }
    .arg-step-pill.is-active { background:#1459DD; color:#fff; }
    .arg-step-pill.is-done   { background:#dbeafe; color:#1459DD; }

    .arg-card { background:#fff; border:1px solid #e2e8f0; border-radius:16px; padding:24px; }
    .arg-card h2 { font-size:17px; font-weight:800; margin:0 0 16px; letter-spacing:-0.01em; }

    .arg-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
    .arg-field label { display:block; font-size:11px; font-weight:800; color:#475569; text-transform:uppercase; letter-spacing:.05em; margin-bottom:4px; }
    .arg-field select, .arg-field input { width:100%; padding:10px 12px; border:1px solid #e2e8f0; border-radius:10px; font-size:14px; font-family:inherit; outline:none; background:#fff; }
    .arg-field select:focus, .arg-field input:focus { border-color:#1459DD; box-shadow:0 0 0 3px rgba(20,89,221,.1); }
    .arg-field--full { grid-column:1/-1; }

    .arg-checks { display:grid; grid-template-columns:repeat(auto-fill,minmax(180px,1fr)); gap:8px; }
    .arg-check { display:flex; align-items:center; gap:8px; padding:8px 12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; font-size:13px; cursor:pointer; }
    .arg-check input { accent-color:#1459DD; }
    .arg-check:has(input:checked) { background:#dbeafe; border-color:#1459DD; color:#1459DD; font-weight:700; }

    .arg-actions { display:flex; justify-content:space-between; gap:10px; margin-top:20px; }
    .arg-btn { padding:11px 20px; border-radius:10px; font-weight:800; font-size:14px; font-family:inherit; border:0; cursor:pointer; }
    .arg-btn-primary { background:#1459DD; color:#fff; }
    .arg-btn-primary:hover { background:#0f47b2; }
    .arg-btn-primary:disabled { opacity:.6; cursor:wait; }
    .arg-btn-ghost { background:#f1f5f9; color:#0f172a; }

    .arg-result { padding:22px; background:linear-gradient(135deg,#0f172a 0%,#1459DD 100%); color:#fff; border-radius:16px; margin-top:22px; display:none; }
    .arg-result.is-visible { display:block; }
    .arg-result-median { font-size:40px; font-weight:900; letter-spacing:-0.02em; margin:0; font-variant-numeric:tabular-nums; }
    .arg-result-band { font-size:14px; color:rgba(255,255,255,.80); margin-top:6px; font-variant-numeric:tabular-nums; }
    .arg-result-meta { font-size:12px; color:rgba(255,255,255,.65); margin-top:4px; }
    .arg-result-ctas { display:flex; gap:10px; flex-wrap:wrap; margin-top:16px; }
    .arg-cta-publish { background:#FDD817; color:#0f172a; padding:12px 18px; border-radius:10px; font-weight:800; text-decoration:none; }
    .arg-cta-publish:hover { color:#0f172a; text-decoration:none; }
    .arg-cta-reprise { background:rgba(255,255,255,.1); color:#fff; padding:12px 18px; border-radius:10px; font-weight:700; text-decoration:none; border:1px solid rgba(255,255,255,.2); }
    .arg-cta-reprise:hover { background:rgba(255,255,255,.18); color:#fff; text-decoration:none; }

    .arg-waterfall { margin-top:18px; background:rgba(255,255,255,.08); border-radius:10px; padding:14px; font-size:12px; }
    .arg-waterfall-row { display:flex; justify-content:space-between; padding:4px 0; border-bottom:1px solid rgba(255,255,255,.1); }
    .arg-waterfall-row:last-child { border-bottom:0; font-weight:800; padding-top:8px; }
    .arg-waterfall-row .num { font-variant-numeric:tabular-nums; }

    .arg-error { margin-top:14px; padding:10px 12px; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:10px; font-size:13px; }

    @media (max-width: 640px) {
        .arg-wrap { margin:20px auto 32px; padding:0 14px; }
        .arg-head h1 { font-size:22px; }
        .arg-card { padding:18px; }
        .arg-grid-2 { grid-template-columns:1fr; }
        .arg-actions { flex-direction:column; }
        .arg-btn { width:100%; }
        .arg-result-median { font-size:30px; }
    }
</style>

<div class="arg-wrap">
    <div class="arg-crumb">
        <a href="{{ route('argus.index') }}">{{ __('argus.crumb.argus') }}</a> · {{ __('argus.estimation.crumb') }}
    </div>

    <div class="arg-head">
        <h1>{{ __('argus.estimation.head.title') }}</h1>
        <p>{{ __('argus.estimation.head.subtitle') }}</p>
    </div>

    <div class="arg-steps">
        <span class="arg-step-pill is-active" data-pill="1">{{ __('argus.estimation.steps.s1') }}</span>
        <span class="arg-step-pill" data-pill="2">{{ __('argus.estimation.steps.s2') }}</span>
        <span class="arg-step-pill" data-pill="3">{!! __('argus.estimation.steps.s3') !!}</span>
    </div>

    {{-- Array built first: a multi-line json directive with nested calls breaks the Blade compiler (500). --}}
    @php
        $argI18n = [
            'loading'      => __('argus.estimation.js.loading'),
            'cant_load'    => __('argus.estimation.js.cant_load'),
            'select_ph'    => __('argus.estimation.js.select_ph'),
            'model_locked' => __('argus.estimation.js.model_locked'),
            'error_prefix' => __('argus.estimation.js.error_prefix'),
            'band'         => __('argus.estimation.result.band', ['min' => '__MIN__', 'max' => '__MAX__']),
            'meta'         => __('argus.estimation.result.meta',  ['level' => '__LEVEL__', 'count' => '__COUNT__']),
            'final_price'  => __('argus.estimation.result.final_price'),
        ];
    @endphp
    <script id="argI18n" type="application/json">@json($argI18n)</script>
    <form id="argForm" class="arg-card" data-endpoint="{{ route('argus.estimation.compute') }}">
        @csrf

        {{-- ─── Step 1 ────────────────────────────────────────────── --}}
        <div class="arg-pane" data-step="1">
            <h2>{{ __('argus.estimation.step1.title') }}</h2>
            <div class="arg-grid-2">
                <div class="arg-field">
                    <label for="brand_id">{{ __('argus.estimation.step1.brand') }}</label>
                    <select name="brand_id" id="brand_id" required>
                        <option value="">{{ __('argus.estimation.step1.select_ph') }}</option>
                        @foreach($brands as $b)
                            <option value="{{ $b->id }}" data-name="{{ $b->name }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="arg-field">
                    <label for="model_id">{{ __('argus.estimation.step1.model') }}</label>
                    <select name="model_id" id="model_id" required disabled>
                        <option value="">{{ __('argus.estimation.step1.model_locked') }}</option>
                    </select>
                </div>
                <div class="arg-field">
                    <label for="first_registration">{{ __('argus.estimation.step1.first_reg') }}</label>
                    <input type="date" name="first_registration" id="first_registration"
                           min="1990-01-01" max="{{ date('Y-m-d') }}" required>
                </div>
                <div class="arg-field">
                    <label for="km">{{ __('argus.estimation.step1.km') }}</label>
                    <input type="number" name="km" id="km" min="0" max="1500000" step="100" required placeholder="80000">
                </div>
            </div>
            <div class="arg-actions">
                <span></span>
                <button type="button" class="arg-btn arg-btn-primary" data-next="2">{{ __('argus.estimation.step1.next') }}</button>
            </div>
        </div>

        {{-- ─── Step 2 ────────────────────────────────────────────── --}}
        <div class="arg-pane" data-step="2" hidden>
            <h2>{{ __('argus.estimation.step2.title') }}</h2>
            <div class="arg-grid-2">
                <div class="arg-field">
                    <label for="fuel">{{ __('argus.estimation.step2.fuel') }}</label>
                    <select name="fuel" id="fuel" required>
                        @foreach(V::FUELS as $k => $label)
                            <option value="{{ $k }}" @selected($k === 'essence')>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="arg-field">
                    <label for="owners">{{ __('argus.estimation.step2.owners') }}</label>
                    <select name="owners" id="owners">
                        @foreach(V::OWNERS as $k => $label)
                            <option value="{{ $k }}" @selected($k === '1')>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="arg-field">
                    <label for="maintenance">{{ __('argus.estimation.step2.maintenance') }}</label>
                    <select name="maintenance" id="maintenance" required>
                        @foreach(V::MAINTENANCE as $k => $label)
                            <option value="{{ $k }}" @selected($k === 'inconnu')>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="arg-field">
                    <label for="accident">{{ __('argus.estimation.step2.accident') }}</label>
                    <select name="accident" id="accident" required>
                        @foreach(V::ACCIDENTS as $k => $label)
                            <option value="{{ $k }}" @selected($k === 'aucun')>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="arg-field arg-field--full">
                    <label for="city">{{ __('argus.estimation.step2.city') }} <span style="color:#94a3b8; font-weight:600;">{{ __('argus.estimation.step2.city_opt') }}</span></label>
                    <input type="text" name="city" id="city" maxlength="80" placeholder="Casablanca">
                </div>
            </div>
            <div class="arg-actions">
                <button type="button" class="arg-btn arg-btn-ghost" data-prev="1">{{ __('argus.estimation.step2.back') }}</button>
                <button type="button" class="arg-btn arg-btn-primary" data-next="3">{{ __('argus.estimation.step2.next') }}</button>
            </div>
        </div>

        {{-- ─── Step 3 ────────────────────────────────────────────── --}}
        <div class="arg-pane" data-step="3" hidden>
            <h2>{{ __('argus.estimation.step3.title') }}</h2>
            <div class="arg-grid-2">
                <div class="arg-field">
                    <label for="condition_mechanical">{{ __('argus.estimation.step3.mech') }}</label>
                    <select name="condition_mechanical" id="condition_mechanical" required>
                        @foreach(V::CONDITIONS as $k => $label)
                            <option value="{{ $k }}" @selected($k === 'bon')>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="arg-field">
                    <label for="condition_body">{{ __('argus.estimation.step3.body') }}</label>
                    <select name="condition_body" id="condition_body" required>
                        @foreach(V::CONDITIONS as $k => $label)
                            <option value="{{ $k }}" @selected($k === 'bon')>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="arg-field arg-field--full">
                    <label for="condition_interior">{{ __('argus.estimation.step3.interior') }}</label>
                    <select name="condition_interior" id="condition_interior" required>
                        @foreach(V::CONDITIONS as $k => $label)
                            <option value="{{ $k }}" @selected($k === 'bon')>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div style="margin-top:14px;">
                <label style="display:block; font-size:11px; font-weight:800; color:#475569; text-transform:uppercase; letter-spacing:.05em; margin-bottom:8px;">{{ __('argus.estimation.step3.options') }}</label>
                <div class="arg-checks">
                    @foreach(V::OPTIONS as $k => $label)
                        <label class="arg-check">
                            <input type="checkbox" name="options[]" value="{{ $k }}">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="arg-actions">
                <button type="button" class="arg-btn arg-btn-ghost" data-prev="2">{{ __('argus.estimation.step3.back') }}</button>
                <button type="submit" class="arg-btn arg-btn-primary">{{ __('argus.estimation.step3.submit') }}</button>
            </div>
        </div>

        <div id="argErr" class="arg-error" hidden></div>
    </form>

    <div id="argResult" class="arg-result" aria-live="polite">
        <div style="font-size:11px; font-weight:800; letter-spacing:.14em; text-transform:uppercase; color:rgba(255,255,255,.7); margin-bottom:6px;">
            {{ __('argus.estimation.result.label') }} <span id="argResTitle">—</span>
        </div>
        <div class="arg-result-median"><span id="argResMedian">—</span> <span style="font-size:16px; font-weight:700;">MAD</span></div>
        <div class="arg-result-band" id="argResBand">—</div>
        <div class="arg-result-meta" id="argResMeta">—</div>

        <div class="arg-waterfall" id="argResWaterfall"></div>

        <div class="arg-result-ctas">
            <a id="argResPublish" class="arg-cta-publish" href="#">
                {{ __('argus.estimation.cta.publish') }}
            </a>
            <a class="arg-cta-reprise" href="{{ url('/reprise') }}">
                {{ __('argus.estimation.cta.reprise') }}
            </a>
        </div>
    </div>
</div>

<script>
(function () {
    var form     = document.getElementById('argForm');
    var endpoint = form.dataset.endpoint;
    var i18n     = {};
    try { i18n = JSON.parse(document.getElementById('argI18n').textContent || '{}'); } catch (_) {}
    var panes    = form.querySelectorAll('[data-step]');
    var pills    = document.querySelectorAll('.arg-step-pill');
    var errBox   = document.getElementById('argErr');

    // Pre-select brand/model if ?brand=&model= are in the URL
    var qp = new URLSearchParams(location.search);
    var brandSel = document.getElementById('brand_id');
    var modelSel = document.getElementById('model_id');

    function go(step) {
        step = parseInt(step, 10);
        panes.forEach(function (p) { p.hidden = (parseInt(p.dataset.step, 10) !== step); });
        pills.forEach(function (pill) {
            var n = parseInt(pill.dataset.pill, 10);
            pill.classList.toggle('is-active', n === step);
            pill.classList.toggle('is-done',   n <  step);
        });
        document.getElementById('argErr').hidden = true;
    }
    form.addEventListener('click', function (e) {
        var t = e.target.closest('[data-next],[data-prev]');
        if (!t) return;
        // light required-field check on the current pane before advancing
        if (t.dataset.next) {
            var current = t.closest('.arg-pane');
            var invalid = Array.from(current.querySelectorAll('[required]')).find(function (el) { return !el.value; });
            if (invalid) { invalid.focus(); invalid.reportValidity?.(); return; }
        }
        go(t.dataset.next || t.dataset.prev);
    });

    // Load models when the brand changes.
    function optHtml(text) { return '<option value="">' + text + '</option>'; }
    async function loadModels(brandId, preselectSlug) {
        modelSel.innerHTML = optHtml(i18n.loading || '—');
        modelSel.disabled = true;
        if (!brandId) {
            modelSel.innerHTML = optHtml(i18n.model_locked || '—');
            return;
        }
        try {
            var res = await fetch('{{ route('get.models') }}?brand_id=' + brandId, {
                headers: { 'Accept': 'application/json' }
            });
            var list = await res.json();
            modelSel.innerHTML = optHtml(i18n.select_ph || '—');
            list.forEach(function (m) {
                var opt = document.createElement('option');
                opt.value = m.id;
                opt.dataset.name = m.name;
                opt.textContent = m.name;
                modelSel.appendChild(opt);
            });
            modelSel.disabled = false;
            if (preselectSlug) {
                var match = Array.from(modelSel.options).find(function (o) {
                    return o.dataset.name && slugify(o.dataset.name) === preselectSlug;
                });
                if (match) modelSel.value = match.value;
            }
        } catch (_) {
            modelSel.innerHTML = optHtml(i18n.cant_load || '—');
        }
    }
    function slugify(s) {
        return String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
    }
    brandSel.addEventListener('change', function () { loadModels(brandSel.value); });

    // Deep-link: ?brand=dacia&model=logan
    if (qp.get('brand')) {
        var brandSlug = qp.get('brand');
        var modelSlug = qp.get('model');
        var match = Array.from(brandSel.options).find(function (o) {
            return o.dataset.name && slugify(o.dataset.name) === brandSlug;
        });
        if (match) {
            brandSel.value = match.value;
            loadModels(match.value, modelSlug);
        }
    }
    if (qp.get('km'))   document.getElementById('km').value = qp.get('km');
    if (qp.get('year')) {
        document.getElementById('first_registration').value = qp.get('year') + '-06-15';
    }

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        errBox.hidden = true;

        var data = new FormData(form);
        try {
            var res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content
                                     || form.querySelector('input[name="_token"]').value,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: data
            });
            if (!res.ok) {
                var err = {};
                try { err = await res.json(); } catch (_) {}
                throw new Error(err.message || ((i18n.error_prefix || 'Error') + ' ' + res.status));
            }
            var payload = await res.json();
            render(payload);
        } catch (err) {
            errBox.textContent = err.message || String(err);
            errBox.hidden = false;
        }
    });

    function fmt(n) { return Number(n || 0).toLocaleString('fr-FR'); }

    function render(payload) {
        document.getElementById('argResTitle').textContent  = (payload.brand + ' ' + payload.model);
        document.getElementById('argResMedian').textContent = fmt(payload.valuation.final_value);
        var r = payload.valuation.range || {};
        document.getElementById('argResBand').textContent =
            (i18n.band || ':min – :max MAD').replace('__MIN__', fmt(r.min)).replace('__MAX__', fmt(r.max));
        var c = payload.valuation.confidence || {};
        document.getElementById('argResMeta').textContent =
            (i18n.meta || ':level · :count').replace('__LEVEL__', c.level || '?').replace('__COUNT__', c.comparables || 0);

        // Waterfall of steps
        var wf = document.getElementById('argResWaterfall');
        wf.innerHTML = '';
        (payload.valuation.steps || []).forEach(function (s) {
            var row = document.createElement('div');
            row.className = 'arg-waterfall-row';
            row.innerHTML = '<span>' + (s.label || s.key) + '</span>'
                          + '<span class="num">' + (s.amount >= 0 ? '+' : '') + fmt(Math.round(s.amount)) + '</span>';
            wf.appendChild(row);
        });
        var total = document.createElement('div');
        total.className = 'arg-waterfall-row';
        total.innerHTML = '<span>' + (i18n.final_price || 'Total') + '</span><span class="num">' + fmt(payload.valuation.final_value) + ' MAD</span>';
        wf.appendChild(total);

        document.getElementById('argResPublish').href = payload.vente_url;
        document.getElementById('argResult').classList.add('is-visible');
        document.getElementById('argResult').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
})();
</script>
@endsection
