@extends('PDF.layout')
@section('pdf-title', $titreRapport)
@section('document-title', 'RAPPORT DES SERVICES')
@section('document-meta')
    <div class="pdf-document-number">{{ $titreRapport }}</div>
    <div class="pdf-document-date">Édité le {{ now()->format('d/m/Y') }}</div>
@endsection
@section('pdf-footer-note', 'Document confidentiel · '.$titreRapport)

@section('pdf-content')
<div class="pdf-stats pdf-stats-4">
    <div class="pdf-stat"><div class="pdf-stat-value">{{ number_format($historiques->count(), 0) }}</div><div class="pdf-stat-label">Services réalisés</div></div>
    <div class="pdf-stat"><div class="pdf-stat-value">{{ number_format($totalVenteMois, 2) }} MAD</div><div class="pdf-stat-label">Chiffre d’affaires TTC</div><div class="pdf-company-sub">HT {{ number_format($totalHt, 2) }} · TVA {{ number_format($totalTva, 2) }}</div></div>
    <div class="pdf-stat"><div class="pdf-stat-value">{{ number_format($historiques->unique('id_client')->count(), 0) }}</div><div class="pdf-stat-label">Clients servis</div></div>
    <div class="pdf-stat"><div class="pdf-stat-value">{{ $totalAchatMois !== null ? number_format($totalAchatMois, 2).' MAD' : '—' }}</div><div class="pdf-stat-label">Coût historique</div></div>
</div>

<table class="pdf-table pdf-report-table">
    <colgroup><col style="width:5%"><col style="width:14%"><col style="width:10%"><col style="width:29%"><col style="width:17%"><col style="width:11%"><col style="width:14%"></colgroup>
    <thead><tr><th>N°</th><th>Client</th><th>Date</th><th>Produits utilisés</th><th>Remarque</th><th class="pdf-text-right">Frais</th><th class="pdf-text-right">Montant TTC</th></tr></thead>
    <tbody>
        @forelse($historiques as $historique)
            <tr>
                <td>{{ $historique->id_historique }}</td>
                <td>{{ $historique->client->nom ?? 'N/A' }}</td>
                <td class="pdf-nowrap">{{ $historique->date_service->format('d/m/Y') }}</td>
                <td class="report-products">
                    @forelse($historique->details as $detail)
                        <span class="pdf-product-item">{{ $detail->nom_produit ?: ($detail->produit?->nom_produit ?? '?') }} × {{ $detail->quantite_utilisee }} · {{ number_format($detail->prix_total, 2) }} MAD</span>
                    @empty
                        <span class="pdf-muted">Aucun produit</span>
                    @endforelse
                </td>
                <td class="report-remark">{{ $historique->remarque ?: '—' }}</td>
                <td class="pdf-text-right pdf-nowrap pdf-money">{{ number_format($historique->charges, 2) }}</td>
                <td class="pdf-text-right pdf-nowrap pdf-money">{{ number_format($historique->montant_total, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="pdf-empty">Aucun service pour la période sélectionnée.</td></tr>
        @endforelse
    </tbody>
    @if($historiques->isNotEmpty())
        <tfoot><tr class="pdf-subtotal-row"><td colspan="5" class="pdf-text-right">TOTAL TTC</td><td colspan="2" class="pdf-text-right pdf-nowrap">{{ number_format($totalVenteMois, 2) }} MAD</td></tr></tfoot>
    @endif
</table>

@if($historiques->isNotEmpty())
    <h2 class="pdf-section-title" style="font-size:10px; margin-top:18px;">Récapitulatif par client</h2>
    <table class="pdf-table">
        <thead><tr><th style="width:48%">Client</th><th style="width:24%" class="pdf-text-center">Nombre de services</th><th style="width:28%" class="pdf-text-right">Montant total TTC</th></tr></thead>
        <tbody>@foreach($historiques->groupBy('id_client') as $services)
            <tr><td>{{ $services->first()->client->nom ?? 'N/A' }}</td><td class="pdf-text-center">{{ $services->count() }}</td><td class="pdf-text-right pdf-nowrap pdf-money">{{ number_format($services->sum('montant_total'), 2) }} MAD</td></tr>
        @endforeach</tbody>
    </table>
@endif
@endsection

@push('pdf-styles')
<style>
    .pdf-stats-4 .pdf-stat { width:25%; padding:8px 5px; }
    .pdf-stats-4 .pdf-stat-value { font-size:12px; }
    .pdf-stats-4 .pdf-company-sub { margin-top:3px; color:#64748b; font-size:7px; }
</style>
@endpush
