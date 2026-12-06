<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>Facture {{ $facture->num_facture }}</title>
    <style>
        @page {
            margin: 30px 38px 42px
        }

        * {
            box-sizing: border-box
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            color: #1e293b;
            font-size: 11px;
            margin: 0
        }

        .page {
            width: 100%
        }

        .header {
            display: table;
            width: 100%;
            padding-bottom: 16px;
            margin-bottom: 22px;
            border-bottom: 3px solid #2563eb
        }

        .header-left,
        .header-right {
            display: table-cell;
            vertical-align: middle
        }

        .header-left {
            width: 55%
        }

        .header-right {
            width: 45%;
            text-align: right
        }

        .logo {
            width: 138px;
            height: auto;
            max-height: 66px;
            object-fit: contain
        }

        .company {
            margin-top: 4px;
            color: #64748b;
            font-weight: bold
        }

        .company-meta {
            margin-top: 5px;
            color: #64748b;
            font-size: 9px;
            line-height: 1.55
        }

        .title {
            color: #0f172a;
            font-size: 25px;
            font-weight: bold;
            letter-spacing: .04em
        }

        .number {
            margin-top: 5px;
            color: #2563eb;
            font-size: 14px;
            font-weight: bold;
            overflow-wrap: anywhere
        }

        .date {
            margin-top: 5px;
            color: #64748b
        }

        .client {
            padding: 12px 14px;
            margin-bottom: 20px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background: #f8fafc
        }

        .label {
            margin-bottom: 5px;
            color: #64748b;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: .08em;
            text-transform: uppercase
        }

        .client-name {
            color: #0f172a;
            font-size: 13px;
            font-weight: bold
        }

        .client-ice {
            margin-top: 4px;
            color: #64748b
        }

        .items {
            width: 100%;
            margin-bottom: 20px;
            border-collapse: collapse;
            table-layout: fixed
        }

        .items thead {
            display: table-header-group
        }

        .items th {
            padding: 9px 8px;
            background: #2563eb;
            color: #fff;
            font-size: 9px;
            text-align: left;
            text-transform: uppercase
        }

        .items th:nth-child(1) {
            width: 52%
        }

        .items th:nth-child(2) {
            width: 12%;
            text-align: center
        }

        .items th:nth-child(3) {
            width: 18%;
            text-align: right
        }

        .items th:nth-child(4) {
            width: 18%;
            text-align: right
        }

        .items td {
            padding: 9px 8px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
            overflow-wrap: anywhere
        }

        .items tbody tr:nth-child(even) td {
            background: #f8fafc
        }

        .center {
            text-align: center
        }

        .right {
            text-align: right;
            white-space: nowrap
        }

        .totals-wrap {
            width: 100%;
            display: table
        }

        .totals-spacer,
        .totals {
            display: table-cell;
            vertical-align: top
        }

        .totals-spacer {
            width: 52%
        }

        .totals {
            width: 48%
        }

        .total-row {
            display: table;
            width: 100%;
            padding: 7px 0;
            border-bottom: 1px solid #e2e8f0
        }

        .total-label,
        .total-value {
            display: table-cell
        }

        .total-label {
            color: #64748b
        }

        .total-value {
            text-align: right;
            font-weight: bold;
            white-space: nowrap
        }

        .grand {
            display: table;
            width: 100%;
            padding: 11px 12px;
            margin-top: 8px;
            border-radius: 5px;
            background: #2563eb;
            color: #fff
        }

        .grand span {
            display: table-cell;
            font-size: 12px;
            font-weight: bold
        }

        .grand strong {
            display: table-cell;
            text-align: right;
            font-size: 16px;
            white-space: nowrap
        }

        .footer {
            position: fixed;
            right: 0;
            bottom: -23px;
            left: 0;
            padding-top: 7px;
            border-top: 1px solid #e2e8f0;
            color: #64748b;
            font-size: 8px;
            text-align: center
        }

        .empty {
            text-align: center;
            padding: 18px;
            color: #64748b
        }
    </style>
</head>

<body>
    <div class="page">
        <div class="header">
            <div class="header-left">
                @if (extension_loaded('gd'))
                <img class="logo" src="{{ public_path('images/Logo.png') }}" alt="Charrak Technology">@else<div
                        class="company" style="font-size:18px;color:#2563eb">CHARRAK TECHNOLOGY</div>
                @endif
                <div class="company">
                    Ste. CHARRAK TECHNOLOGY</div>
            </div>
            <div class="header-right">
                <div class="title">FACTURE</div>
                <div class="number">{{ $facture->num_facture }}</div>
                <div class="date">Date : {{ $facture->date_facture->format('d/m/Y') }}</div>
            </div>
        </div>
        @if ($facture->nom_client || $facture->ice)
            <div class="client">
                <div class="label">Facturé à</div>
                @if ($facture->nom_client)
                    <div class="client-name">{{ $facture->nom_client }}</div>
                    @endif @if ($facture->ice)
                        <div class="client-ice">ICE : {{ $facture->ice }}</div>
                    @endif
            </div>
        @endif
        @if ($facture->details->isNotEmpty())
            <table class="items">
                <thead>
                    <tr>
                        <th>Désignation</th>
                        <th>Quantité</th>
                        <th>Prix unitaire HT</th>
                        <th>Total HT</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($facture->details as $detail)
                        <tr>
                            <td>{{ $detail->nom_produit_libre ?: $detail->nom_produit }}</td>
                            <td class="center">{{ number_format($detail->quantite, 0, ',', ' ') }}</td>
                            <td class="right">{{ number_format($detail->prix_vente, 2, ',', ' ') }} MAD</td>
                            <td class="right">{{ number_format($detail->prix_total, 2, ',', ' ') }} MAD</td>
                        </tr>
                    @endforeach
                </tbody>
        </table>@else<div class="empty">Facture sans ligne de produit.</div>
        @endif
        <div class="totals-wrap">
            <div class="totals-spacer"></div>
            <div class="totals">
                <div class="total-row"><span class="total-label">Montant HT</span><span
                        class="total-value">{{ number_format($facture->montant_ht, 2, ',', ' ') }} MAD</span></div>
                <div class="total-row"><span class="total-label">Charges HT</span><span
                        class="total-value">{{ number_format($facture->charges, 2, ',', ' ') }} MAD</span></div>
                <div class="total-row"><span class="total-label">TVA
                        ({{ number_format($facture->taux_tva, 2, ',', ' ') }} %)</span><span
                        class="total-value">{{ number_format($facture->montant_tva, 2, ',', ' ') }} MAD</span></div>
                <div class="grand"><span>Total
                        TTC</span><strong>{{ number_format($facture->montant_ttc, 2, ',', ' ') }} MAD</strong></div>
            </div>
        </div>
        <div class="footer">Ste. CHARRAK TECHNOLOGY</div>
    </div>
</body>

</html>
