<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>@yield('pdf-title', 'Document commercial')</title>
    <style>
        @page { size: A4 portrait; margin: 13mm 14mm 27mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #1e293b; background: #fff; font-family: 'DejaVu Sans', sans-serif; font-size: 10.5px; line-height: 1.45; }
        .pdf-document { width: 100%; }
        .pdf-header { display: table; width: 100%; padding: 0 0 12px; margin: 0 0 18px; border-bottom: 3px solid #1a56db; page-break-inside: avoid; }
        .pdf-brand, .pdf-document-meta { display: table-cell; width: 50%; vertical-align: middle; }
        .pdf-brand { padding-right: 12px; }
        .pdf-logo { display: block; width: auto; height: 80px; max-width: 190px; margin-bottom: 5px; }
        .pdf-brand-fallback { margin: 0 0 4px; color: #1a56db; font-size: 18px; font-weight: bold; }
        .pdf-company-name { color: #1a56db; font-size: 13px; font-weight: bold; }
        .pdf-company-sub { margin-top: 2px; color: #64748b; font-size: 9px; }
        .pdf-document-meta { text-align: right; }
        .pdf-document-title { margin: 0 0 5px; color: #0f172a; font-size: 28px; line-height: 1.2; font-weight: bold; }
        .pdf-document-number { color: #1a56db; font-size: 12px; font-weight: bold; word-wrap: break-word; }
        .pdf-document-date, .pdf-document-note { margin-top: 4px; color: #64748b; font-size: 9px; }
        .pdf-status { display: inline-block; margin-top: 5px; padding: 3px 8px; border: 1px solid #dbeafe; border-radius: 10px; color: #1d4ed8; background: #eff6ff; font-size: 8px; font-weight: bold; }
        .pdf-section-title { margin: 0 0 8px; color: #64748b; font-size: 8px; font-weight: bold; letter-spacing: .07em; text-transform: uppercase; }
        .pdf-info-grid { display: table; width: 100%; margin: 0 0 15px; border-spacing: 0; page-break-inside: avoid; }
        .pdf-info-cell { display: table-cell; width: 50%; padding: 10px 12px; border: 1px solid #e2e8f0; vertical-align: top; }
        .pdf-info-cell:first-child { border-right: 0; }
        .pdf-info-cell-full { width: 100%; }
        .pdf-info-label { margin-bottom: 4px; color: #64748b; font-size: 8px; font-weight: bold; letter-spacing: .05em; text-transform: uppercase; }
        .pdf-info-value { color: #0f172a; font-size: 11px; font-weight: bold; word-wrap: break-word; }
        .pdf-info-detail { margin-top: 3px; color: #64748b; font-size: 9px; word-wrap: break-word; }
        .pdf-table { width: 100%; margin: 0 0 14px; border-collapse: collapse; table-layout: fixed; }
        .pdf-table thead { display: table-header-group; }
        .pdf-table tfoot { display: table-row-group; }
        .pdf-table tr { page-break-inside: avoid; }
        .pdf-table th { padding: 7px 7px; border: 1px solid #1a56db; color: #fff; background: #1a56db; font-size: 8px; font-weight: bold; text-align: left; text-transform: uppercase; vertical-align: middle; }
        .pdf-table td { padding: 7px; border-bottom: 1px solid #e2e8f0; font-size: 9px; vertical-align: top; word-wrap: break-word; }
        .pdf-table tbody tr:nth-child(even) td { background: #f8fafc; }
        .pdf-table .pdf-col-number { width: 7%; }
        .pdf-table .pdf-col-description { width: 43%; }
        .pdf-table .pdf-col-quantity { width: 11%; }
        .pdf-table .pdf-col-unit { width: 19%; }
        .pdf-table .pdf-col-total { width: 20%; }
        .pdf-text-right { text-align: right !important; }
        .pdf-text-center { text-align: center !important; }
        .pdf-nowrap { white-space: nowrap; }
        .pdf-muted { color: #64748b; }
        .pdf-money { font-variant-numeric: tabular-nums; }
        .pdf-subtotal-row td { border-top: 1px solid #cbd5e1; font-weight: bold; }
        .pdf-totals-wrap { display: table; width: 100%; margin: 10px 0 0; page-break-inside: avoid; }
        .pdf-totals-note, .pdf-totals-box { display: table-cell; vertical-align: top; }
        .pdf-totals-note { width: 52%; padding-right: 16px; }
        .pdf-totals-box { width: 48%; padding: 8px 11px; border: 1px solid #e2e8f0; background: #f8fafc; }
        .pdf-total-row { display: table; width: 100%; padding: 5px 0; border-bottom: 1px solid #e2e8f0; }
        .pdf-total-label, .pdf-total-value { display: table-cell; vertical-align: top; }
        .pdf-total-label { color: #64748b; font-size: 9px; }
        .pdf-total-value { padding-left: 6px; color: #0f172a; font-size: 9px; font-weight: bold; text-align: right; white-space: nowrap; }
        .pdf-grand-total { display: table; width: 100%; margin-top: 7px; padding: 9px 10px; border-radius: 5px; color: #fff; background: #1a56db; }
        .pdf-grand-total span, .pdf-grand-total strong { display: table-cell; vertical-align: middle; font-weight: bold; }
        .pdf-grand-total strong { padding-left: 5px; font-size: 13px; text-align: right; white-space: nowrap; }
        .pdf-remark { padding: 9px 10px; border: 1px solid #fbbf24; border-radius: 5px; color: #78350f; background: #fffbeb; font-size: 9px; word-wrap: break-word; }
        .pdf-remark-title { margin-bottom: 3px; color: #92400e; font-weight: bold; }
        .pdf-empty { padding: 16px 10px; border: 1px solid #e2e8f0; color: #64748b; background: #f8fafc; text-align: center; font-style: italic; }
        .pdf-stats { display: table; width: 100%; margin: 0 0 14px; border-spacing: 6px 0; table-layout: fixed; page-break-inside: avoid; }
        .pdf-stat { display: table-cell; width: 33.33%; padding: 9px 7px; border: 1px solid #e2e8f0; background: #f8fafc; text-align: center; vertical-align: middle; }
        .pdf-stat-value { color: #1a56db; font-size: 15px; font-weight: bold; }
        .pdf-stat-label { margin-top: 2px; color: #64748b; font-size: 7px; font-weight: bold; letter-spacing: .04em; text-transform: uppercase; }
        .pdf-report-table th, .pdf-report-table td { padding: 5px 4px; font-size: 7.4px; }
        .pdf-report-table .report-products { width: 29%; }
        .pdf-report-table .report-remark { width: 16%; }
        .pdf-product-item { display: block; margin: 0 0 3px; padding: 2px 3px; border: 1px solid #e2e8f0; color: #475569; background: #f8fafc; word-wrap: break-word; }
        .pdf-footer { position: fixed; right: 0; bottom: -20mm; left: 0; height: 17mm; padding-top: 5px; border-top: 1px solid #cbd5e1; color: #64748b; font-size: 7px; line-height: 1.45; text-align: center; }
        .pdf-confidential { margin-bottom: 2px; color: #94a3b8; font-style: italic; }
        .pdf-page-break { page-break-after: always; }
    </style>
    @stack('pdf-styles')
</head>
<body>
<div class="pdf-document">
    <header class="pdf-header">
        <div class="pdf-brand">
            @if(extension_loaded('gd'))
                <img class="pdf-logo" src="{{ public_path('images/Logo.png') }}" alt="Charrak Technology">
            @else
                <div class="pdf-brand-fallback">CHARRAK TECHNOLOGY</div>
            @endif
            <div class="pdf-company-name">Ste. CHARRAK TECHNOLOGY</div>
            <div class="pdf-company-sub">Fès, Maroc · Tél. +212 661-494126</div>
        </div>
        <div class="pdf-document-meta">
            <h1 class="pdf-document-title">@yield('document-title')</h1>
            @yield('document-meta')
        </div>
    </header>

    @yield('pdf-content')

    <footer class="pdf-footer">
        @hasSection('pdf-footer-note')<div class="pdf-confidential">@yield('pdf-footer-note')</div>@endif
        1 RUE 1 HY SIDI HADI ZOUAGHA RCE NOUR MAG 2 30000 SECTEUR 0502 FES · TEL 06 61 49 41 26 · IF 68334179 · ICE 003778507000061 · COMPTE BANCAIRE 011270000023210000549604
    </footer>
</div>
</body>
</html>
