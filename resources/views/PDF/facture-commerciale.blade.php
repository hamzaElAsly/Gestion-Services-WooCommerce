@extends('PDF.layout')
@section('pdf-title', 'Facture '.$facture->num_facture)
@section('document-title', 'FACTURE')
@section('document-meta')
    <div class="pdf-document-number">{{ $facture->num_facture }}</div>
    <div class="pdf-document-date">Date : {{ $facture->date_facture->format('d/m/Y') }}</div>
@endsection

@section('pdf-content')
@if($facture->nom_client || $facture->ice)
    <div class="pdf-info-grid"><div class="pdf-info-cell pdf-info-cell-full">
        <div class="pdf-info-label">Facturé à</div>
        @if($facture->nom_client)<div class="pdf-info-value">{{ $facture->nom_client }}</div>@endif
        @if($facture->ice)<div class="pdf-info-detail">ICE : {{ $facture->ice }}</div>@endif
    </div></div>
@endif

@if($facture->details->isNotEmpty())
    <table class="pdf-table">
        <thead><tr><th class="pdf-col-description">Désignation</th><th class="pdf-col-quantity pdf-text-center">Quantité</th><th class="pdf-col-unit pdf-text-right">Prix unitaire HT</th><th class="pdf-col-total pdf-text-right">Total HT</th></tr></thead>
        <tbody>@foreach($facture->details as $detail)
            <tr><td>{{ $detail->nom_produit_libre ?: $detail->nom_produit }}</td><td class="pdf-text-center">{{ number_format($detail->quantite, 0) }}</td><td class="pdf-text-right pdf-nowrap pdf-money">{{ number_format($detail->prix_vente, 2) }} MAD</td><td class="pdf-text-right pdf-nowrap pdf-money">{{ number_format($detail->prix_total, 2) }} MAD</td></tr>
        @endforeach</tbody>
    </table>
@else
    <div class="pdf-empty">Facture sans ligne de produit.</div>
@endif

<div class="pdf-totals-wrap">
    <div class="pdf-totals-note"></div>
    <div class="pdf-totals-box">
        <div class="pdf-total-row"><span class="pdf-total-label">Montant HT</span><span class="pdf-total-value">{{ number_format($facture->montant_ht, 2) }} MAD</span></div>
        <div class="pdf-total-row"><span class="pdf-total-label">Charges HT</span><span class="pdf-total-value">{{ number_format($facture->charges, 2) }} MAD</span></div>
        <div class="pdf-total-row"><span class="pdf-total-label">TVA ({{ number_format($facture->taux_tva, 2) }} %)</span><span class="pdf-total-value">{{ number_format($facture->montant_tva, 2) }} MAD</span></div>
        <div class="pdf-grand-total"><span>Total TTC</span><strong>{{ number_format($facture->montant_ttc, 2) }} MAD</strong></div>
    </div>
</div>
@endsection
