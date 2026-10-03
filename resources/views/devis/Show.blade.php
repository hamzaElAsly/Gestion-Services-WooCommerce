@extends('layouts.app')
@section('title', $devis->nom_client)
@section('page-title', 'Devis #' . $devis->id_devis)

@section('content')
<div class="page-header">
    <div class="container mt-4">

        <!-- HEADER -->
        <div class="page-header d-flex justify-content-between align-items-center mb-3">
            <h1>Devis #{{ $devis->id_devis }}</h1>

            <div>
                <a href="{{ route('devis.print', $devis->id_devis) }}" class="btn btn-danger">
                    <i class="bi bi-printer"></i> PDF
                </a>
                <a href="{{ route('devis.index') }}" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Retour
                </a>
            </div>
        </div>

        <!-- INFO -->
        <div class="card p-3 mb-3">
            <div class="justify-content-between align-items-center">
                <div  class="float-start">
                    <h5>Client</h5>
                    <p><strong>{{ $devis->nom_client }}</strong></p>
                </div>

                <div class="float-end text-end">
                    <h5>Date</h5>
                    <p>{{ $devis->created_at->format('d/m/Y') }}</p>
                </div>
            </div>
        </div>

      <!-- TABLE PRODUITS -->
      <div class="card">
        <div class="table-responsive">
          <table class="table">
            <thead class="table mb-0">
              <tr>
                <th>#</th>
                <th>Produit</th>
                <th>Prix</th>
                <th>Quantité</th>
                <th>Total</th>
              </tr>
            </thead>

            <tbody>
              @foreach($devis->details as $index => $detail)
              <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $detail->nom_produit ?? 'N/A' }}</td>
                <td>{{ number_format($detail->prix_vente, 2) }} MAD</td>
                <td>{{ $detail->quantite }}</td>
                <td><strong>{{ number_format($detail->prix_total, 2) }} MAD</strong></td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <!-- TOTAL -->
        <div class="page-footer d-flex justify-content-between align-items-center">
          <div class="w-50 p-3 float-start">
            <div class="mb-2"><strong>Total HT:</strong> {{ number_format($devis->total_ht, 2) }} MAD</div>
            <div><strong>TVA ({{ number_format($devis->tva, 2) }} %):</strong> {{ number_format($devis->montant_tva, 2) }} MAD</div>
          </div>
          <div class="p-3 float-end text-end">
            <h4>Total TTC : <span class="text-success">{{ number_format($devis->montant_total, 2) }} MAD</span></h4>
          </div>
        </div>
      </div>
    </div>
</div>
@endsection
