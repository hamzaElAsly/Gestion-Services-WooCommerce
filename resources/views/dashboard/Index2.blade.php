@extends('layouts.app')
@section('title', 'Tableau de bord V2')
@section('page-title', 'Tableau de bord')

@section('content')
@php
    $topVentes = $topProduits->take(6);
    $ventesTopTotal = (float) $topVentes->sum('chiffre_affaires');
    $nomUtilisateur = auth()->user()->name ?? 'Admin';
@endphp
<main class="dashboard-v2">
    <header class="v2-header">
        <div>
            <p class="v2-eyebrow">Charrak Technology · Vue d’ensemble</p>
            <h1>Bonjour, {{ $nomUtilisateur }}</h1>
            <p class="v2-subtitle">Voici un aperçu de votre activité aujourd'hui.</p>
            <span class="v2-date"><i class="bi bi-calendar3" aria-hidden="true"></i>{{ now()->locale('fr')->isoFormat('dddd D MMMM YYYY') }}</span>
        </div>
        <nav class="v2-actions" aria-label="Actions rapides">
            <a class="v2-button v2-button-light" href="{{ route('historique.create') }}"><i class="bi bi-tools" aria-hidden="true"></i> Nouveau service</a>
            <a class="v2-button v2-button-primary" href="{{ route('vente.create') }}"><i class="bi bi-cart-plus" aria-hidden="true"></i> Nouvelle vente</a>
        </nav>
    </header>

    <section class="v2-kpis" aria-label="Indicateurs clés">
        <article class="v2-kpi accent-blue">
            <div class="v2-kpi-head"><span>Ventes ce mois</span><i class="bi bi-cart3" aria-hidden="true"></i></div>
            <strong>{{ number_format($nbVentesMois, 0, ',', ' ') }}</strong>
            <small>{{ number_format($nbVentesTotal, 0, ',', ' ') }} ventes au total</small>
        </article>
        <article class="v2-kpi accent-violet">
            <div class="v2-kpi-head"><span>Produits</span><i class="bi bi-box-seam" aria-hidden="true"></i></div>
            <strong>{{ number_format($totalProduits, 0, ',', ' ') }}</strong>
            <small>{{ number_format($produitsEnStock, 0, ',', ' ') }} avec stock disponible</small>
        </article>
        <article class="v2-kpi accent-green">
            <div class="v2-kpi-head"><span>Chiffre d’affaires ce mois</span><i class="bi bi-currency-exchange" aria-hidden="true"></i></div>
            <strong>{{ number_format($caMois, 0, ',', ' ') }} <em>MAD</em></strong>
            <small>
                @if($deltaCaMois > 0)<span class="v2-positive"><i class="bi bi-arrow-up-right" aria-hidden="true"></i> +{{ $deltaCaMois }}%</span>
                @elseif($deltaCaMois < 0)<span class="v2-negative"><i class="bi bi-arrow-down-right" aria-hidden="true"></i> {{ $deltaCaMois }}%</span>
                @else<span>Évolution mensuelle</span>@endif
                <span> vs mois précédent</span>
            </small>
        </article>
        <article class="v2-kpi accent-orange">
            <div class="v2-kpi-head"><span>Profit estimé</span><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></div>
            <strong>{{ number_format($profit, 0, ',', ' ') }} <em>MAD</em></strong>
            <small>Calcul global actuel</small>
        </article>
    </section>

    <section class="v2-chart-grid" aria-label="Analyses des ventes">
        <article class="v2-card v2-products-chart">
            <div class="v2-card-heading"><div><h2>Produits les plus vendus</h2><p>Chiffre d’affaires des meilleures références</p></div><span class="v2-heading-icon"><i class="bi bi-bar-chart-line" aria-hidden="true"></i></span></div>
            @if($topVentes->isNotEmpty())
                @php $maxVenteProduit = max((float) $topVentes->max('chiffre_affaires'), 1); @endphp
                <div class="v2-bars" role="list" aria-label="Chiffre d’affaires par produit">
                    @foreach($topVentes as $produit)
                        <div class="v2-bar-row" role="listitem">
                            <div class="v2-bar-label"><span title="{{ $produit->nom_produit }}">{{ $produit->nom_produit }}</span><b>{{ number_format($produit->chiffre_affaires, 0, ',', ' ') }} MAD</b></div>
                            <div class="v2-track"><span style="width:{{ min(100, max(0, ((float)$produit->chiffre_affaires / $maxVenteProduit) * 100)) }}%"></span></div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="v2-empty"><i class="bi bi-bar-chart" aria-hidden="true"></i><strong>Aucune vente enregistrée</strong><span>Les références vendues apparaîtront ici.</span></div>
            @endif
        </article>
        <article class="v2-card v2-donut-card">
            <div class="v2-card-heading"><div><h2>Répartition des meilleures ventes</h2><p>Part du chiffre d’affaires, sur le top produits</p></div><span class="v2-heading-icon violet"><i class="bi bi-pie-chart" aria-hidden="true"></i></span></div>
            @if($ventesTopTotal > 0)
                <div class="v2-donut-layout">
                    <div class="v2-donut" role="img" aria-label="Répartition du chiffre d’affaires parmi les meilleures ventes" style="--donut-total:{{ $ventesTopTotal }}">
                        @foreach($topVentes as $index => $produit)
                            @php $part = ($produit->chiffre_affaires / $ventesTopTotal) * 100; @endphp
                            <i style="--slice:{{ $part }};--slice-color:{{ ['#2563EB','#8B5CF6','#16A34A','#F59E0B','#0284C7','#EC4899'][$index % 6] }}" aria-hidden="true"></i>
                        @endforeach
                        <div class="v2-donut-center"><b>{{ number_format($ventesTopTotal, 0, ',', ' ') }}</b><span>MAD · top produits</span></div>
                    </div>
                    <ul class="v2-legend">
                        @foreach($topVentes as $index => $produit)
                            <li><span class="v2-legend-dot" style="--dot-color:{{ ['#2563EB','#8B5CF6','#16A34A','#F59E0B','#0284C7','#EC4899'][$index % 6] }}"></span><span class="v2-legend-name" title="{{ $produit->nom_produit }}">{{ $produit->nom_produit }}</span><b>{{ number_format($ventesTopTotal > 0 ? ($produit->chiffre_affaires / $ventesTopTotal) * 100 : 0, 1, ',', ' ') }}%</b></li>
                        @endforeach
                    </ul>
                </div>
            @else
                <div class="v2-empty"><i class="bi bi-pie-chart" aria-hidden="true"></i><strong>Répartition indisponible</strong><span>Les données apparaîtront après les premières ventes.</span></div>
            @endif
        </article>
    </section>

    <section class="v2-lists-grid" aria-label="Activité et stock">
        <article class="v2-card v2-services-card">
            <div class="v2-card-heading"><div><h2>Derniers services</h2><p>Prestations récentes enregistrées</p></div><a class="v2-link" href="{{ route('historique.index') }}">Voir toutes <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
            <div class="v2-table-wrap"><table class="v2-table"><thead><tr><th>Client</th><th>Date</th><th>Montant</th><th>Statut</th><th><span class="visually-hidden">Action</span></th></tr></thead><tbody>
                @forelse($derniersServices as $service)
                    <tr><td data-label="Client"><span class="v2-client-avatar">{{ strtoupper(substr($service->client->nom ?? '?', 0, 1)) }}</span><span class="v2-client-name">{{ $service->client->nom ?? 'N/A' }}</span></td><td data-label="Date">{{ optional($service->date_service)->format('d/m/Y') ?? '—' }}</td><td data-label="Montant" class="v2-money">{{ number_format($service->montant_total, 2, ',', ' ') }} MAD</td><td data-label="Statut"><span class="v2-status status-{{ $service->statut_badge }}">{{ $service->statut_label }}</span></td><td class="v2-row-action"><a href="{{ route('historique.show', $service) }}" aria-label="Consulter le service de {{ $service->client->nom ?? 'ce client' }}"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a></td></tr>
                @empty
                    <tr><td colspan="5"><div class="v2-empty compact"><i class="bi bi-inbox" aria-hidden="true"></i><strong>Aucun service récent</strong></div></td></tr>
                @endforelse
            </tbody></table></div>
        </article>
        <article class="v2-card v2-stock-card">
            <div class="v2-card-heading"><div><h2>Stocks critiques</h2><p>Produits sous leur seuil d’alerte</p></div><a class="v2-link" href="{{ route('stock.etat') }}">Voir le stock <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
            <div class="v2-stock-list">
                @forelse($alertesStock as $produit)
                    <div class="v2-stock-item"><span class="v2-stock-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><span class="v2-stock-copy"><b>{{ $produit->nom_produit }}</b><small>{{ $produit->fournisseur->nom_ste ?? 'Fournisseur non renseigné' }}</small></span><span class="v2-stock-qty {{ (int)$produit->quantite_stock === 0 ? 'zero' : '' }}">{{ number_format($produit->quantite_stock) }} <small>u.</small></span></div>
                @empty
                    <div class="v2-empty"><i class="bi bi-check-circle" aria-hidden="true"></i><strong>Aucun stock critique</strong><span>Tous les produits respectent leur seuil d’alerte.</span></div>
                @endforelse
            </div>
        </article>
    </section>

    <section class="v2-more-stats" aria-label="Autres statistiques">
        <article><span><i class="bi bi-calendar-check" aria-hidden="true"></i> Ventes aujourd’hui</span><b>{{ number_format($nbVentesAujourdhui, 0, ',', ' ') }}</b></article>
        <article><span><i class="bi bi-boxes" aria-hidden="true"></i> Références en rupture</span><b>{{ number_format($produitsRupture, 0, ',', ' ') }}</b></article>
        <article><span><i class="bi bi-arrow-down-circle" aria-hidden="true"></i> Unités sorties ce mois</span><b>{{ number_format($unitesSortiesMois, 0, ',', ' ') }}</b></article>
        <article><span><i class="bi bi-arrow-up-circle" aria-hidden="true"></i> Unités entrées ce mois</span><b>{{ number_format($unitesEntreesMois, 0, ',', ' ') }}</b></article>
        <article><span><i class="bi bi-bookmark-check" aria-hidden="true"></i> Références vendues ce mois</span><b>{{ number_format($referencesVenduesMois, 0, ',', ' ') }}</b></article>
        <article><span><i class="bi bi-currency-exchange" aria-hidden="true"></i> Profit total estimé</span><b>{{ number_format($profit, 0, ',', ' ') }} MAD</b></article>
    </section>
</main>
@endsection

@push('styles')
<style>
    .dashboard-v2{--v2-primary:#2563EB;--v2-bg:#F4F6FA;--v2-card:#fff;--v2-ink:#0F172A;--v2-muted:#64748B;--v2-line:#E2E8F0;--v2-green:#16A34A;--v2-amber:#F59E0B;--v2-red:#DC2626;--v2-violet:#8B5CF6;min-width:0;color:var(--v2-ink);font-family:'Plus Jakarta Sans',sans-serif}
    .dashboard-v2 *{box-sizing:border-box}.v2-header{display:flex;justify-content:space-between;align-items:center;gap:20px;margin:0 0 20px;padding:20px 22px;border:1px solid var(--v2-line);border-radius:14px;background:var(--v2-card)}
    .v2-eyebrow{margin:0 0 5px;color:var(--v2-primary);font-size:10px;font-weight:700;letter-spacing:.1em;text-transform:uppercase}.v2-header h1{margin:0;color:var(--v2-ink);font-size:24px;font-weight:750;letter-spacing:-.03em}.v2-subtitle{margin:5px 0 7px;color:var(--v2-muted);font-size:13px}.v2-date{display:inline-flex;align-items:center;gap:6px;color:var(--v2-muted);font-size:11px;text-transform:capitalize}
    .v2-actions{display:flex;flex-wrap:wrap;gap:8px}.v2-button{min-height:40px;display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:9px 13px;border:1px solid var(--v2-line);border-radius:8px;color:var(--v2-ink);background:#fff;font-size:12px;font-weight:650;text-decoration:none;transition:background .18s,border-color .18s,color .18s,transform .18s}.v2-button:hover{transform:translateY(-1px)}.v2-button-primary{border-color:var(--v2-primary);color:#fff;background:var(--v2-primary)}.v2-button-primary:hover{border-color:#1D4ED8;color:#fff;background:#1D4ED8}.v2-button-light:hover{border-color:#BFDBFE;color:var(--v2-primary);background:#EFF6FF}
    .v2-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:16px}.v2-kpi{min-width:0;padding:16px;border:1px solid var(--v2-line);border-radius:13px;background:#fff;box-shadow:0 2px 8px rgba(15,23,42,.035);transition:transform .18s,box-shadow .18s}.v2-kpi:hover,.v2-card:hover{box-shadow:0 8px 22px rgba(15,23,42,.065)}.v2-kpi:hover{transform:translateY(-2px)}.v2-kpi-head{display:flex;align-items:center;justify-content:space-between;gap:8px;color:var(--v2-muted);font-size:11px;font-weight:650}.v2-kpi-head i{width:34px;height:34px;display:grid;place-items:center;border-radius:9px;font-size:17px}.accent-blue .v2-kpi-head i{color:var(--v2-primary);background:#EFF6FF}.accent-violet .v2-kpi-head i{color:var(--v2-violet);background:#F5F3FF}.accent-green .v2-kpi-head i{color:var(--v2-green);background:#F0FDF4}.accent-orange .v2-kpi-head i{color:#D97706;background:#FFFBEB}.v2-kpi>strong{display:block;margin-top:11px;overflow:hidden;color:var(--v2-ink);font-size:23px;line-height:1.2;text-overflow:ellipsis;white-space:nowrap;font-variant-numeric:tabular-nums}.v2-kpi>strong em{font-size:12px;font-style:normal;font-weight:650}.v2-kpi>small{display:block;margin-top:6px;color:var(--v2-muted);font-size:10px}.v2-positive{color:var(--v2-green);font-weight:700}.v2-negative{color:var(--v2-red);font-weight:700}
    .v2-chart-grid{display:grid;grid-template-columns:minmax(0,1.3fr) minmax(320px,.7fr);gap:14px;margin-bottom:14px}.v2-lists-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(300px,.75fr);gap:14px;margin-bottom:14px}.v2-card{min-width:0;overflow:hidden;border:1px solid var(--v2-line);border-radius:14px;background:var(--v2-card);box-shadow:0 2px 8px rgba(15,23,42,.035);transition:box-shadow .18s}.v2-card-heading{min-width:0;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px 12px}.v2-card-heading h2{margin:0;color:var(--v2-ink);font-size:14px;font-weight:700}.v2-card-heading p{margin:4px 0 0;color:var(--v2-muted);font-size:10px}.v2-heading-icon{width:34px;height:34px;flex:0 0 34px;display:grid;place-items:center;border-radius:9px;color:var(--v2-primary);background:#EFF6FF;font-size:16px}.v2-heading-icon.violet{color:var(--v2-violet);background:#F5F3FF}
    .v2-bars{display:grid;gap:13px;padding:5px 18px 18px}.v2-bar-label{display:flex;justify-content:space-between;gap:12px;margin-bottom:6px;color:var(--v2-ink);font-size:10px}.v2-bar-label span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.v2-bar-label b{flex:0 0 auto;color:var(--v2-muted);font-size:9px;font-weight:650}.v2-track{height:8px;overflow:hidden;border-radius:99px;background:#EFF3F8}.v2-track span{height:100%;display:block;border-radius:inherit;background:var(--v2-primary)}.v2-bar-row:nth-child(3n+2) .v2-track span{background:#4F46E5}.v2-bar-row:nth-child(3n) .v2-track span{background:#8B5CF6}
    .v2-donut-layout{display:flex;align-items:center;justify-content:center;gap:20px;padding:4px 16px 18px}.v2-donut{position:relative;width:164px;height:164px;flex:0 0 164px;border-radius:50%;background:conic-gradient(#E2E8F0 0deg 360deg)}.v2-donut i{position:absolute;inset:0;border-radius:50%;background:conic-gradient(var(--slice-color) calc(var(--slice)*1%),transparent 0);transform:rotate(var(--donut-rotate,0deg));mask:radial-gradient(farthest-side,transparent calc(100% - 18px),#000 calc(100% - 17px));-webkit-mask:radial-gradient(farthest-side,transparent calc(100% - 18px),#000 calc(100% - 17px))}.v2-donut-center{position:absolute;inset:35px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}.v2-donut-center b{max-width:100%;overflow:hidden;font-size:17px;text-overflow:ellipsis}.v2-donut-center span{color:var(--v2-muted);font-size:8px}.v2-legend{min-width:0;display:grid;gap:9px;margin:0;padding:0;list-style:none}.v2-legend li{min-width:0;display:grid;grid-template-columns:8px minmax(0,1fr) auto;align-items:center;gap:7px;color:var(--v2-muted);font-size:9px}.v2-legend-dot{width:8px;height:8px;border-radius:50%;background:var(--dot-color)}.v2-legend-name{overflow:hidden;color:var(--v2-ink);text-overflow:ellipsis;white-space:nowrap}.v2-legend b{color:var(--v2-ink);font-size:9px}
    .v2-link{display:inline-flex;align-items:center;gap:6px;color:var(--v2-primary);font-size:10px;font-weight:700;text-decoration:none;white-space:nowrap}.v2-link:hover{text-decoration:underline}.v2-table-wrap{width:100%;overflow-x:auto}.v2-table{width:100%;border-collapse:collapse;color:var(--v2-ink);font-size:10px}.v2-table th{padding:9px 12px;border-bottom:1px solid var(--v2-line);color:var(--v2-muted);font-size:9px;font-weight:700;text-align:left;text-transform:uppercase;white-space:nowrap}.v2-table td{padding:10px 12px;border-bottom:1px solid #F1F5F9;vertical-align:middle}.v2-table tbody tr:last-child td{border-bottom:0}.v2-table tbody tr:hover{background:#FAFBFE}.v2-table td:first-child{min-width:130px;display:flex;align-items:center;gap:8px}.v2-client-avatar{width:27px;height:27px;flex:0 0 27px;display:grid;place-items:center;border-radius:50%;color:var(--v2-primary);background:#EFF6FF;font-size:10px;font-weight:700}.v2-client-name{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.v2-money{font-weight:700;white-space:nowrap}.v2-status{display:inline-flex;padding:4px 7px;border-radius:99px;color:#475569;background:#F1F5F9;font-size:9px;white-space:nowrap}.v2-status.status-success{color:#15803D;background:#DCFCE7}.v2-status.status-warning{color:#92400E;background:#FEF3C7}.v2-status.status-danger{color:#B91C1C;background:#FEE2E2}.v2-row-action a{width:28px;height:28px;display:grid;place-items:center;border:1px solid var(--v2-line);border-radius:7px;color:var(--v2-muted);text-decoration:none}.v2-row-action a:hover{color:var(--v2-primary);background:#EFF6FF}
    .v2-stock-list{padding:0 16px 10px}.v2-stock-item{min-width:0;display:flex;align-items:center;gap:10px;padding:11px 2px;border-top:1px solid #F1F5F9}.v2-stock-icon{width:32px;height:32px;flex:0 0 32px;display:grid;place-items:center;border-radius:9px;color:var(--v2-primary);background:#EFF6FF}.v2-stock-copy{min-width:0;display:flex;flex:1;flex-direction:column;gap:3px}.v2-stock-copy b{overflow:hidden;color:var(--v2-ink);font-size:10px;text-overflow:ellipsis;white-space:nowrap}.v2-stock-copy small{overflow:hidden;color:var(--v2-muted);font-size:9px;text-overflow:ellipsis;white-space:nowrap}.v2-stock-qty{flex:0 0 auto;padding:5px 8px;border-radius:7px;color:#B45309;background:#FEF3C7;font-size:10px;font-weight:750}.v2-stock-qty.zero{color:#B91C1C;background:#FEE2E2}.v2-stock-qty small{font-size:8px;font-weight:600}
    .v2-empty{min-height:145px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:7px;padding:18px;color:var(--v2-muted);text-align:center}.v2-empty>i{color:#94A3B8;font-size:21px}.v2-empty strong{color:var(--v2-ink);font-size:11px}.v2-empty span{font-size:10px}.v2-empty.compact{min-height:90px}.v2-more-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}.v2-more-stats article{min-width:0;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 14px;border:1px solid var(--v2-line);border-radius:11px;background:#fff}.v2-more-stats article span{min-width:0;display:flex;align-items:center;gap:7px;color:var(--v2-muted);font-size:10px}.v2-more-stats article span i{color:var(--v2-primary);font-size:14px}.v2-more-stats article b{color:var(--v2-ink);font-size:11px;white-space:nowrap;font-variant-numeric:tabular-nums}
    .dashboard-v2 :where(a,button):focus-visible{outline:3px solid rgba(37,99,235,.35);outline-offset:2px}
    @media(max-width:1199.98px){.v2-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.v2-chart-grid,.v2-lists-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.v2-donut-layout{flex-wrap:wrap}.v2-more-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:767.98px){.v2-header{align-items:flex-start;flex-direction:column}.v2-actions{width:100%}.v2-actions .v2-button{flex:1}.v2-chart-grid,.v2-lists-grid{grid-template-columns:minmax(0,1fr)}.v2-donut-layout{flex-wrap:nowrap;justify-content:flex-start}.v2-more-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:575.98px){.v2-header{padding:16px}.v2-header h1{font-size:21px}.v2-actions{display:grid;grid-template-columns:1fr}.v2-kpis{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}.v2-kpi{padding:12px}.v2-kpi-head{font-size:10px}.v2-kpi-head i{width:30px;height:30px;font-size:15px}.v2-kpi>strong{font-size:18px}.v2-chart-grid,.v2-lists-grid{gap:11px}.v2-card-heading{padding:14px 14px 11px}.v2-donut-layout{gap:12px;padding-inline:12px}.v2-donut{width:136px;height:136px;flex-basis:136px}.v2-donut-center{inset:29px}.v2-donut-center b{font-size:14px}.v2-legend{gap:7px}.v2-more-stats{grid-template-columns:minmax(0,1fr)}.v2-more-stats article{padding:11px 12px}}
    @media(max-width:359.98px){.v2-kpis{grid-template-columns:minmax(0,1fr)}.v2-donut-layout{flex-direction:column}.v2-legend{width:100%;grid-template-columns:1fr 1fr}.v2-table td{padding:8px 7px;font-size:9px}}
    @media(prefers-reduced-motion:reduce){.dashboard-v2 *{scroll-behavior:auto!important;transition:none!important}}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded',function(){
    document.querySelectorAll('.dashboard-v2 .v2-donut').forEach(function(donut){
        let rotation=0;
        donut.querySelectorAll('i').forEach(function(slice){slice.style.setProperty('--donut-rotate',rotation+'deg');rotation+=Number.parseFloat(slice.style.getPropertyValue('--slice'))*3.6;});
    });
});
</script>
@endpush
