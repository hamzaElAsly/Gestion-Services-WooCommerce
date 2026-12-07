@extends('PDF.layout')
@section('pdf-title', 'Facture de prestation #'.$historique->id_historique)
@section('document-title', 'FACTURE')
@section('document-meta')
    <div class="pdf-document-number">N° {{ str_pad($historique->id_historique, 6, '0', STR_PAD_LEFT) }}</div>
    <div class="pdf-document-date">Date : {{ $historique->date_service->format('d/m/Y') }}</div>
    <span class="pdf-status">{{ $historique->statut_label }}</span>
@endsection

@section('pdf-content')
<div class="pdf-info-grid">
    <div class="pdf-info-cell">
        <div class="pdf-info-label">Facturé à</div>
        <div class="pdf-info-value">{{ $historique->client->nom ?? 'N/A' }}</div>
        @if($historique->client?->ICE)<div class="pdf-info-detail">ICE : {{ $historique->client->ICE }}</div>@endif
    </div>
    <div class="pdf-info-cell">
        <div class="pdf-info-label">Informations de la prestation</div>
        <div class="pdf-info-value">{{ $historique->date_service->locale('fr')->isoFormat('D MMMM YYYY') }}</div>
        <div class="pdf-info-detail">Statut : {{ $historique->statut_label }}</div>
    </div>
</div>

<table class="pdf-table">
    <thead><tr><th class="pdf-col-number">#</th><th class="pdf-col-description">Produit / Service</th><th class="pdf-col-quantity pdf-text-center">Qté</th><th class="pdf-col-unit pdf-text-right">Prix unitaire</th><th class="pdf-col-total pdf-text-right">Total</th></tr></thead>
    <tbody>
        <tr><td colspan="2" class="pdf-muted">Frais de service</td><td colspan="3" class="pdf-text-right pdf-money">{{ number_format($historique->charges, 2) }} MAD</td></tr>
        @forelse($historique->details as $idx => $detail)
            <tr><td class="pdf-muted">{{ $idx + 1 }}</td><td>{{ $detail->nom_produit ?: ($detail->produit?->nom_produit ?? 'N/A') }}</td><td class="pdf-text-center">{{ $detail->quantite_utilisee }}</td><td class="pdf-text-right pdf-nowrap pdf-money">{{ number_format($detail->prix_vente, 2) }} MAD</td><td class="pdf-text-right pdf-nowrap pdf-money">{{ number_format($detail->prix_total, 2) }} MAD</td></tr>
        @empty
            <tr><td colspan="5" class="pdf-empty">Aucun produit utilisé pour cette prestation.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="pdf-totals-wrap">
    <div class="pdf-totals-note">
        @if($historique->remarque)<div class="pdf-remark"><div class="pdf-remark-title">Remarque</div>{{ $historique->remarque }}</div>@endif
    </div>
    <div class="pdf-totals-box">
        <div class="pdf-total-row"><span class="pdf-total-label">Montant HT</span><span class="pdf-total-value">{{ number_format($historique->total_ht, 2) }} MAD</span></div>
        <div class="pdf-total-row"><span class="pdf-total-label">TVA ({{ number_format($historique->tva, 2) }} %)</span><span class="pdf-total-value">{{ number_format($historique->montant_tva, 2) }} MAD</span></div>
        <div class="pdf-grand-total"><span>Total TTC</span><strong>{{ number_format($historique->montant_total, 2) }} MAD</strong></div>
    </div>
</div>
@endsection
