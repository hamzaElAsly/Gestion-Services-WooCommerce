@extends('layouts.app')
@section('title', 'Modifier Produit')
@section('page-title', 'Produits')

@php
    $nomProduitPlaceholder = 'Nom produit';
@endphp

@section('content')
<div class="page-header">
    <div>
        <h1>Modifier le Devis</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('devis.index') }}" class="text-muted">Devis</a></li>
                <li class="breadcrumb-item active text-muted">{{ $devis->id_devis }}</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row m-auto ">
    <div class="w-100 m-auto p-0">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-pencil-square me-2 text-primary"></i> Modifier : {{ $devis->titre }}
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('devis.update', $devis->id_devis) }}">
                    @csrf
                    @method('PUT')
                    <!-- Titre Devis -->
                    <div class="row d-flex justify-content-between">
                      <div class="w-50 mb-3 float-start">
                          <label>Titre Devis</label>
                          <input type="text" name="titre" class="form-control" value="{{ $devis->titre }}" required>
                      </div>
                      <!-- Nom client -->
                      <div class="w-50 mb-3 float-end">
                          <label>Nom Client</label>
                          <input type="text" name="nom_client" class="form-control" value="{{ $devis->nom_client }}" required>
                      </div>
                    </div>
                    <div class="table-responsive">
                    <!-- Table -->
                    <table class="table devis-table" id="produits-table">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Prix</th>
                                <th>Quantité</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($devis->details as $i => $detail)
                            <tr>
                                <td style="width:50%;">
                                    <input type="text" value="{{ $detail->nom_produit }}" name="produits[{{ $i }}][nom_produit]" class="form-control" placeholder="{{ $nomProduitPlaceholder }}" required>
                                </td>

                                <td width="15%">
                                    <input type="text" class="form-control prix" value="{{ $detail->prix_vente }}" 
                                    step="0.01" name="produits[{{ $i }}][prix]" placeholder="Prix" min="0" 
                                    oninput="calculateRow(this)" required>
                                </td>

                                <td width="10%">
                                    <input type="number" name="produits[{{ $i }}][quantite]"
                                        class="form-control quantite"
                                        value="{{ $detail->quantite }}"
                                        min="1" step="1" oninput="calculateRow(this)">
                                </td>

                                <td width="15%">
                                    <input type="number" step="0.01" class="form-control total"
                                        value="{{ $detail->prix_total }}" readonly>
                                </td>

                                <td width="10%">
                                    <button type="button" class="btn btn-danger" onclick="removeRow(this)">X</button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                    <div class="row align-items-center mb-3 g-3">
                      <div class="col-6 col-md-auto">
                        <button type="button" class="btn btn-primary w-100" onclick="addRow()">
                          <i class="bi bi-plus"></i> Ajouter
                        </button>
                      </div>
                      <div class="col-6 col-md">
                        <div class="row align-items-center justify-content-md-end">
                          <label for="tva" class="col-6 col-md-auto col-form-label text-md-end"> TVA (%) </label>
                          <div class="col-6 col-md-2">
                            <input type="number" id="tva" name="tva" value="{{ old('tva', $devis->tva ?? 0) }}"
                              class="form-control @error('tva') is-invalid @enderror" placeholder="TVA (%)"
                              min="0" max="100" step="0.1" >
                            @error('tva') <div class="invalid-feedback">{{ $message }}</div> @enderror
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="page-footer d-flex justify-content-between align-items-center">
                      <div class="w-50 float-start">
                        <div class="mb-2"><strong>Total HT:</strong> <span id="total-ht">0.00</span> MAD</div>
                        <div><strong>TVA (<span id="tva-taux">{{ number_format($devis->tva, 2) }}</span> %):</strong> <span id="montant-tva">0.00</span> MAD</div>
                      </div>
                      <div class="float-end text-end">
                        <h4>Total TTC : <span id="grand-total" class="text-success">{{ number_format($devis->montant_total, 2) }} MAD</span></h4>
                        <noscript>
                          <small class="text-danger">(Calculé sans JavaScript)</small>
                        </noscript>
                      </div>
                    </div>
                    <div class="m-auto text-center mt-3">
                      <button class="btn btn-success" style="width: 100px; padding:8px">Modifier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
  let index = {{ count($devis->details) }};
  function addRow() {
      let row = `
      <tr>
          <td>
              <input
                  type="text"
                  name="produits[${index}][nom_produit]"
                  class="form-control"
                  placeholder="{{ $nomProduitPlaceholder }}"
                  required
              >
          </td>
          <td>
              <input
                  type="number"
                  step="0.01"
                  name="produits[${index}][prix]"
                  class="form-control prix"
                  placeholder="Prix" min="0"
                  oninput="calculateRow(this)" required
              >
          </td>
          <td>
              <input
                  type="number"
                  name="produits[${index}][quantite]"
                  class="form-control quantite"
                  value="1"
                  min="1"
                  oninput="calculateRow(this)"
                  required
              >
          </td>
          <td>
              <input
                  type="number"
                  step="0.01"
                  name="produits[${index}][total]"
                  class="form-control total"
                  readonly
              >
          </td>
          <td>
              <button
                  type="button"
                  class="btn btn-danger"
                  onclick="removeRow(this)"
              >
                  X
              </button>
          </td>
      </tr>
      `;
      document
          .querySelector('#produits-table tbody')
          .insertAdjacentHTML('beforeend', row);
      index++;
  }

  function calculateRow(el) {
      let row = el.closest('tr');
      let price = parseFloat(row.querySelector('.prix').value) || 0;
      let qty = parseInt(row.querySelector('.quantite').value) || 0;
      let total = price * qty;
      row.querySelector('.total').value = total.toFixed(2);
      calculateTotal();
  }

  function calculateTotal() {
    let totalHt = 0;
    // Calcul du total HT
    document.querySelectorAll('.total').forEach(el => {
      const value = parseFloat(el.value);
      if (Number.isFinite(value)) { totalHt += value; }
    });
    // Récupération de la TVA
    const tvaInput = document.getElementById('tva');
    let tva = tvaInput ? parseFloat(tvaInput.value) : 0;
    if (!Number.isFinite(tva)) { tva = 0; }
    // Sécurité : TVA entre 0 et 100
    tva = Math.min(Math.max(tva, 0), 100);
    // Calcul TVA
    const montantTva = totalHt * (tva / 100);

    // Calcul TTC
    const totalTtc = totalHt + montantTva;

    // Mise à jour affichage
    const totalHtElement = document.getElementById('total-ht');
    const tvaTauxElement = document.getElementById('tva-taux');
    const montantTvaElement = document.getElementById('montant-tva');
    const grandTotalElement = document.getElementById('grand-total');

    if (totalHtElement) {
      totalHtElement.innerText = totalHt.toFixed(2);
    }

    if (tvaTauxElement) {
      tvaTauxElement.innerText = tva.toFixed(2);
    }

    if (montantTvaElement) {
      montantTvaElement.innerText = montantTva.toFixed(2);
    }

    if (grandTotalElement) {
      grandTotalElement.innerText = totalTtc.toFixed(2);
    }
  }

  function removeRow(btn) {
    btn.closest('tr').remove();
    calculateTotal();
  }

  document.addEventListener('DOMContentLoaded', function () {
    calculateTotal();
    const tvaInput = document.getElementById('tva');
    if (tvaInput) {
      tvaInput.addEventListener('input', calculateTotal);
      tvaInput.addEventListener('change', calculateTotal);
    }
  });
</script>
@endsection
