<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ $titreRapport }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1e293b; background: white; }
        .page { padding: 30px 35px; }

        .header {
            display: table; width: 100%;
            border-bottom: 3px solid #1a56db;
            padding-bottom: 20px; margin-bottom: 24px;
        }
        .header-left { display: table-cell; width: 60%; vertical-align: middle; }
        .header-right { display: table-cell; width: 40%; text-align: right; vertical-align: middle; }

        .report-title { font-size: 20px; font-weight: bold; color: #0f172a; }
        .report-sub { font-size: 12px; color: #1a56db; font-weight: bold; margin-top: 4px; }
        .company { font-size: 13px; color: #64748b; }

        /* Stats boxes */
        .stats { display: table; width: 100%; margin-bottom: 24px; border-spacing: 8px; }
        .stat-box {
            display: table-cell; width: 33%;
            background: #f8fafc; border: 1px solid #e2e8f0;
            border-radius: 6px; padding: 12px 14px; text-align: center;
        }
        .stat-value { font-size: 20px; font-weight: bold; color: #1a56db; }
        .stat-label { font-size: 10px; color: #64748b; margin-top: 2px; text-transform: uppercase; letter-spacing: 0.04em; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        thead th {
            background: #1a56db; color: white;
            padding: 9px 10px; text-align: left;
            font-size: 10px; font-weight: bold; text-transform: uppercase;
        }
        tbody td { padding: 9px 10px; border-bottom: 1px solid #f1f5f9; font-size: 11px; }
        tbody tr:nth-child(even) td { background: #f8fafc; }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .money { font-family: monospace; font-weight: bold; }
        .muted { color: #64748b; }

        tfoot td {
            padding: 10px; font-weight: bold;
            border-top: 2px solid #1a56db;
            font-size: 12px;
        }

        .detail-prod { font-size: 10px; color: #64748b; margin-top: 3px; }
        .detail-prod span { margin-right: 8px; }

        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 80px;
            text-align: center;
            font-size: 10px;
            color: #94a3b8;
            border-top: 2px solid #e2e8f0;
            margin-top: 30px; 
            padding-top: 16px;
        }

        .page-break { page-break-after: always; }
    </style>
</head>
<body>
<div class="page">

    <!-- En-tête -->
    <div class="header">
        <div class="header-left">
            <div class="company" style="font-size:16px;font-weight:bold;color:#1a56db;">
                <img src="{{ public_path('images/Logo.png') }}" alt="Logo" style="height: 80px;">
            </div>
            <div class="company">Ste. CHARRAK TECHNOLOGY</div>
            <div class="company" style="margin-top:6px;">Imprimé le {{ now()->format('d/m/Y') }}</div>{{--  à H:i --}}
        </div>
        <div class="header-right">
            <div class="report-title">Rapport des Services</div>
            <div class="report-sub">{{ $titreRapport }}</div>
        </div>
        
    </div>

    <!-- Statistiques -->
    <div class="stats">
        <div class="stat-box">
            <div class="stat-value">{{ $historiques->count() }}</div>
            <div class="stat-label">Services réalisés</div>
        </div>
        <div class="stat-box">
            <div class="stat-value" style="font-size:16px;">{{ number_format($totalVenteMois, 2) }}</div>
            <div class="stat-label">CA TTC (MAD)</div>
            <div style="font-size:9px;color:#64748b;">HT {{ number_format($totalHt, 2) }} · TVA {{ number_format($totalTva, 2) }}</div>
        </div>
        <div class="stat-box">
            <div class="stat-value">{{ $historiques->unique('id_client')->count() }}</div>
            <div class="stat-label">Clients servis</div>
        </div>
    </div>

    <!-- Tableau récapitulatif -->
<table>
    <thead>
        <tr>
            <th>#</th>
            <th>Client</th>
            <th>Date</th>
            <th colspan="2">Produits utilisés</th>
            <th>Remarque</th>
            <th>Frais service</th>
            <th style="text-align:right">Montant</th>
        </tr>
    </thead>

    <tbody>
        @forelse($historiques as $h)
        <tr>
            <td>
                {{ $h->id_historique }}
            </td>
            <td style="font-weight:600;">
                {{ $h->client->nom ?? 'N/A' }}
            </td>

            <td class="muted">
                {{ $h->date_service->format('d/m/Y') }}
            </td>

            <!-- ✅ PRODUITS -->
            <td colspan="2">
                @foreach($h->details as $d)
                    <span style="font-size:10px; background:#f1f5f9; padding:2px 6px; border-radius:3px; margin-right:3px; margin-bottom:2px; display:inline-block;">
                        {{ $d->produit->nom_produit ?? '?' }} ×{{ $d->quantite_utilisee }} ={{ number_format($d->prix_total, 2) }} MAD
                    </span>
                @endforeach
            </td>

            <!-- ✅ REMARQUE -->
            <td class="muted" style="font-size:10px;">
                {{ $h->remarque }}
                {{-- {{ $h->remarque ? \Illuminate\Support\Str::limit($h->remarque, 40) : '—' }} --}}
            </td>

            <!-- ✅ CHARGES -->
            <td class="muted text-right">
                {{ number_format($h->charges, 2) }}
            </td>

            <!-- ✅ MONTANT -->
            <td class="text-right money" style="color:#1a56db;">
                {{ number_format($h->montant_total, 2) }}
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="8" style="text-align:center;padding:20px;color:#64748b;">
                Aucun service pour la période sélectionnée.
            </td>
        </tr>
        @endforelse
    </tbody>

    @if($historiques->count() > 0)
    <tfoot>
        <tr>
            <td colspan="6" class="text-right">
                TOTAL TTC :
            </td>
            <td colspan="2" class="text-center money" style="color:#1a56db;font-size:14px;">
                {{ number_format($totalVenteMois, 2) }} MAD
            </td>
            <td></td>
        </tr>
    </tfoot>
    @endif
</table>

    <!-- Récapitulatif par client -->
    @if($historiques->count() > 0)
    <div style="margin-top: 20px;">
        <div style="font-size: 13px; font-weight: bold; color: #0f172a; margin-bottom: 10px; padding-bottom: 6px; border-bottom: 1px solid #e2e8f0;">
            Récapitulatif par Client
        </div>
        <table>
            <thead>
                <tr>
                    <th>Client</th>
                    <th class="text-center">Nombre de services</th>
                    <th class="text-right">Montant total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($historiques->groupBy('id_client') as $clientId => $services)
                <tr>
                    <td style="font-weight:600;">{{ $services->first()->client->nom ?? 'N/A' }}</td>
                    <td class="text-center">{{ $services->count() }}</td>
                    <td class="text-right money" style="color:#1a56db;">{{ number_format($services->sum('montant_total'), 2) }} MAD</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="footer">
        <div>Ce document est confidentiel — {{ $titreRapport }}</div>
        <div style="margin-top: 4px;">
            1 RUE 1 HY SIDI HADI ZOUAGHA RCE NOUR MAG 2 30000 SECTEUR 0502 FES <br>
                **TEL 06 22 39 00 28***IF68334179***ICE003778507000061 <br>
                        COMPTE BANQUER 011270000023210000549604
        </div>
    </div>

</div>
</body>
</html>
