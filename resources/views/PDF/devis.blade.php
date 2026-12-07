@extends('PDF.layout')
@section('pdf-title', 'Devis #'.$devis->id_devis)
@section('document-title', 'DEVIS')
@section('document-meta')
    <div class="pdf-document-number">N° {{ str_pad($devis->id_devis, 6, '0', STR_PAD_LEFT) }}</div>
    <div class="pdf-document-date">Date : {{ $devis->updated_at->format('d/m/Y') }}</div>
@endsection

@section('pdf-content')
<div class="pdf-info-grid">
    <div class="pdf-info-cell">
        <div class="pdf-info-label">Devis à</div>
        <div class="pdf-info-value">{{ $devis->nom_client }}</div>
    </div>
    <div class="pdf-info-cell">
        <div class="pdf-info-label">Objet du devis</div>
        <div class="pdf-info-value">{{ $devis->titre }}</div>
    </div>
</div>

<table class="pdf-table">
    <thead><tr><th class="pdf-col-number">#</th><th class="pdf-col-description">Produit / Service</th><th class="pdf-col-quantity pdf-text-center">Qté</th><th class="pdf-col-unit pdf-text-right">Prix unitaire</th><th class="pdf-col-total pdf-text-right">Total</th></tr></thead>
    <tbody>
        @forelse($devis->details as $index => $detail)
            <tr><td class="pdf-muted">{{ $index + 1 }}</td><td>{{ $detail->nom_produit ?? 'N/A' }}</td><td class="pdf-text-center">{{ $detail->quantite }}</td><td class="pdf-text-right pdf-nowrap pdf-money">{{ number_format($detail->prix_vente, 2) }} MAD</td><td class="pdf-text-right pdf-nowrap pdf-money">{{ number_format($detail->prix_total, 2) }} MAD</td></tr>
        @empty
            <tr><td colspan="5" class="pdf-empty">Aucun produit ou service dans ce devis.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="pdf-totals-wrap">
    <div class="pdf-totals-note"></div>
    <div class="pdf-totals-box">
        <div class="pdf-total-row"><span class="pdf-total-label">Montant HT</span><span class="pdf-total-value">{{ number_format($devis->total_ht, 2) }} MAD</span></div>
        <div class="pdf-total-row"><span class="pdf-total-label">TVA ({{ number_format($devis->tva, 2) }} %)</span><span class="pdf-total-value">{{ number_format($devis->montant_tva, 2) }} MAD</span></div>
        <div class="pdf-grand-total"><span>Total TTC</span><strong>{{ number_format($devis->montant_total, 2) }} MAD</strong></div>
    </div>
</div>
@endsection
