@extends('PDF.layout')
@section('pdf-title', 'Bon de vente #'.$vente->id_vente)
@section('document-title', 'BON DE VENTE')
@section('document-meta')
    <div class="pdf-document-number">N° {{ str_pad($vente->id_vente, 6, '0', STR_PAD_LEFT) }}</div>
    <div class="pdf-document-date">Date : {{ $vente->updated_at->format('d/m/Y') }}</div>
@endsection

@section('pdf-content')
<div class="pdf-info-grid">
    <div class="pdf-info-cell pdf-info-cell-full">
        <div class="pdf-info-label">Facturé à</div>
        <div class="pdf-info-value">{{ $vente->nom_client ?: 'Client non renseigné' }}</div>
    </div>
</div>

@if($vente->details->isNotEmpty())
    <table class="pdf-table">
        <thead><tr><th class="pdf-col-number">#</th><th class="pdf-col-description">Désignation</th><th class="pdf-col-quantity pdf-text-center">Qté</th><th class="pdf-col-unit pdf-text-right">Prix unitaire HT</th><th class="pdf-col-total pdf-text-right">Total HT</th></tr></thead>
        <tbody>@foreach($vente->details as $index => $detail)
            <tr><td class="pdf-muted">{{ $index + 1 }}</td><td>{{ $detail->nom_produit_libre ?: $detail->nom_produit }}</td><td class="pdf-text-center">{{ $detail->quantite }}</td><td class="pdf-text-right pdf-nowrap pdf-money">{{ number_format($detail->prix_vente, 2) }} MAD</td><td class="pdf-text-right pdf-nowrap pdf-money">{{ number_format($detail->prix_total, 2) }} MAD</td></tr>
        @endforeach</tbody>
    </table>
@else
    <div class="pdf-empty">Vente sans produit — charges uniquement.</div>
@endif

<div class="pdf-totals-wrap">
    <div class="pdf-totals-note"></div>
    <div class="pdf-totals-box">
        <div class="pdf-total-row"><span class="pdf-total-label">Produits HT</span><span class="pdf-total-value">{{ number_format($vente->details->sum('prix_total'), 2) }} MAD</span></div>
        <div class="pdf-total-row"><span class="pdf-total-label">Charges HT</span><span class="pdf-total-value">{{ number_format($vente->charges, 2) }} MAD</span></div>
        <div class="pdf-total-row"><span class="pdf-total-label">Montant HT</span><span class="pdf-total-value">{{ number_format($vente->montant_ht, 2) }} MAD</span></div>
        <div class="pdf-total-row"><span class="pdf-total-label">TVA ({{ number_format($vente->taux_tva, 2) }} %)</span><span class="pdf-total-value">{{ number_format($vente->montant_tva, 2) }} MAD</span></div>
        <div class="pdf-grand-total"><span>Total TTC</span><strong>{{ number_format($vente->montant_ttc, 2) }} MAD</strong></div>
    </div>
</div>
@endsection
