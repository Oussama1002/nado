<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>{{ $docTitle }} — {{ $docNumber }} — NADO</title>
    <style>
        :root { --ink:#0f172a; --ink-soft:#334155; --muted:#64748b; --line:#cbd5e1; --accent:#1459DD; }
        * { box-sizing:border-box; }
        body { font-family:-apple-system, 'Segoe UI', Roboto, Arial, sans-serif; color:var(--ink); background:#f3f4f6; margin:0; padding:30px; }
        .page { background:#fff; width:210mm; min-height:297mm; margin:0 auto; padding:24mm; box-shadow:0 0 15px rgba(0,0,0,0.08); position:relative; }
        .doc-head { display:flex; justify-content:space-between; align-items:flex-start; border-bottom:2px solid var(--accent); padding-bottom:16px; margin-bottom:24px; }
        .brand { font-weight:800; font-size:28px; color:var(--accent); letter-spacing:.5px; }
        .brand-sub { color:var(--muted); font-size:12px; margin-top:2px; }
        .doc-title { text-align:right; }
        .doc-title h1 { margin:0; color:var(--ink); font-size:22px; letter-spacing:.5px; }
        .doc-title .ref { color:var(--muted); font-size:12px; margin-top:6px; }
        .doc-title .ref strong { color:var(--ink); }
        .block { margin-bottom:20px; }
        .block-title { font-size:12px; text-transform:uppercase; letter-spacing:.5px; color:var(--accent); font-weight:700; margin-bottom:8px; }
        .parties { display:flex; gap:24px; }
        .party { flex:1; padding:14px; border:1px solid var(--line); border-radius:6px; }
        .party h3 { margin:0 0 6px; font-size:13px; color:var(--muted); text-transform:uppercase; letter-spacing:.3px; }
        .party p { margin:3px 0; font-size:13px; color:var(--ink-soft); }
        .party p strong { color:var(--ink); }
        table.lines { width:100%; border-collapse:collapse; margin-top:10px; }
        table.lines th, table.lines td { padding:10px 12px; text-align:left; border-bottom:1px solid #e5e7eb; font-size:13px; }
        table.lines th { background:#f8fafc; color:var(--muted); text-transform:uppercase; letter-spacing:.3px; font-size:11px; }
        table.lines td.r, table.lines th.r { text-align:right; }
        table.lines tfoot td { font-weight:700; color:var(--ink); border-top:2px solid var(--line); font-size:14px; }
        .totals { margin-top:10px; margin-left:auto; width:300px; font-size:14px; }
        .totals .row { display:flex; justify-content:space-between; padding:6px 0; border-bottom:1px dashed #e5e7eb; }
        .totals .row.total { border:none; border-top:2px solid var(--ink); font-weight:700; font-size:16px; margin-top:6px; padding-top:10px; }
        .legal { color:var(--muted); font-size:11px; margin-top:16px; line-height:1.6; }
        .sig-grid { display:flex; gap:32px; margin-top:40px; }
        .sig-box { flex:1; border-top:1px solid var(--line); padding-top:6px; font-size:12px; color:var(--muted); }
        .sig-box strong { color:var(--ink); display:block; margin-bottom:40px; }
        .footer { position:absolute; bottom:12mm; left:24mm; right:24mm; text-align:center; color:var(--muted); font-size:11px; border-top:1px solid var(--line); padding-top:8px; }
        .print-bar { position:fixed; top:12px; right:12px; background:#1459DD; color:#fff; padding:10px 16px; border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,.2); cursor:pointer; font-weight:600; font-size:13px; z-index:1000; }
        .print-bar:hover { background:#0f3fb3; }
        @media print {
            body { background:#fff; padding:0; }
            .page { box-shadow:none; width:auto; min-height:auto; padding:18mm; }
            .print-bar { display:none; }
        }
    </style>
</head>
<body>
    <button class="print-bar" onclick="window.print()">🖨️ Imprimer / Enregistrer en PDF</button>

    <div class="page">
        <div class="doc-head">
            <div>
                <div class="brand">NADO</div>
                <div class="brand-sub">autoenchere.ma · contact@nado.ma</div>
            </div>
            <div class="doc-title">
                <h1>{{ $docTitle }}</h1>
                <div class="ref">
                    N° <strong>{{ $docNumber }}</strong><br>
                    Date : <strong>{{ $issuedAt->format('d/m/Y') }}</strong>
                </div>
            </div>
        </div>

        @yield('content')

        <div class="footer">
            NADO — autoenchere.ma — Document généré le {{ $issuedAt->format('d/m/Y à H:i') }}
        </div>
    </div>
</body>
</html>
