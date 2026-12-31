<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title')</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px 16px; background: #f9f6fe; color: #241642; font: 13px/1.55 ui-sans-serif, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        .sheet { max-width: 760px; margin: 0 auto; background: #fff; border: 1px solid #e5ddf2; border-radius: 14px; padding: 36px 40px; box-shadow: 0 12px 32px rgba(63, 17, 153, .08); }
        .top { display: flex; justify-content: space-between; gap: 24px; border-bottom: 2px solid #7c35e0; padding-bottom: 20px; }
        .brand { font-size: 18px; font-weight: 700; letter-spacing: -.02em; }
        .brand { display: flex; align-items: flex-start; gap: 14px; }
        .brand img { width: 44px; height: 44px; }
        .brand small { display: block; max-width: 320px; margin-top: 4px; font-size: 11.5px; font-weight: 400; letter-spacing: 0; color: #4f426d; white-space: pre-line; }
        .doc { text-align: right; }
        .doc h1 { margin: 0; font-size: 20px; letter-spacing: -.01em; }
        .doc p { margin: 2px 0 0; font-size: 12px; color: #4f426d; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px 28px; margin-top: 24px; }
        .label { font-size: 11px; font-weight: 600; color: #6c608a; }
        .value { margin-top: 2px; font-weight: 600; white-space: pre-line; }
        .value small { display: block; font-weight: 400; color: #4f426d; }
        table { width: 100%; margin-top: 26px; border-collapse: collapse; }
        th { padding: 8px 10px; border-bottom: 1px solid #d3c8e6; font-size: 11px; text-align: left; color: #6c608a; }
        td { padding: 10px; border-bottom: 1px solid #f0eaf9; vertical-align: top; }
        th.num, td.num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        tr { break-inside: avoid; }
        .sums { width: 300px; max-width: 100%; margin: 16px 0 0 auto; }
        .sums div { display: flex; justify-content: space-between; gap: 16px; padding: 5px 10px; font-variant-numeric: tabular-nums; }
        .sums .grand { margin-top: 6px; padding: 12px 14px; border-radius: 10px; background: #3f1199; color: #fff; font-size: 15px; font-weight: 700; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .note { margin-top: 24px; padding-top: 16px; border-top: 1px solid #f0eaf9; font-size: 12px; color: #4f426d; white-space: pre-line; }
        .stamp { display: inline-block; margin-top: 6px; padding: 2px 10px; border: 1.5px solid currentColor; border-radius: 6px; font-size: 11px; font-weight: 700; }
        .stamp.ok { color: #216e4e; } .stamp.warn { color: #7f5f01; } .stamp.bad { color: #ae2e24; }
        .toolbar { max-width: 760px; margin: 0 auto 14px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { border: 1px solid #e5ddf2; background: #fff; color: #241642; border-radius: 8px; padding: 8px 14px; font: inherit; font-size: 12px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn.primary { background: #7c35e0; border-color: #7c35e0; color: #fff; }
        @media (max-width: 560px) {
            .sheet { padding: 24px 18px; }
            .top { flex-direction: column; } .doc { text-align: left; }
            th, td { padding-inline: 4px; }
        }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .sheet { border: 0; box-shadow: none; max-width: none; padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="@yield('back')" class="btn">Kembali</a>
        <button type="button" class="btn primary" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
    <main class="sheet">
        <div class="top">
            <div class="brand">
                <img src="{{ asset('images/brand/logo.svg') }}" alt="">
                <div>{{ $company['company_name'] }}
                <small>{{ collect([$company['company_address'], collect([$company['company_phone'], $company['company_email']])->filter()->implode(' · '), $company['company_tax_id'] ? 'NPWP '.$company['company_tax_id'] : null])->filter()->implode("\n") }}</small></div>
            </div>
            <div class="doc">@yield('doc')</div>
        </div>
        @yield('content')
    </main>
</body>
</html>
