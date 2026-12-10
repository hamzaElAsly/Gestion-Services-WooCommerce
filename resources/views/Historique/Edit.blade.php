@extends('layouts.app')
@section('title', 'Modifier Service #' . $historique->id_historique)
@section('page-title', 'Historique des Services')

@section('content')
<div class="page-header">
    <div>
        <h1>Modifier Service #{{ $historique->id_historique }}</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('historique.index') }}" class="text-muted">Historique</a></li>
                <li class="breadcrumb-item active text-muted">Modifier</li>
            </ol>
        </nav>
    </div>
</div>

@if($historique->details->contains(fn ($detail) => !$detail->produit || $detail->produit->trashed()))
    <div class="alert alert-warning" role="status">
        <strong>Des produits de ce service ne sont plus actifs dans le catalogue.</strong>
        Les désignations et quantités historiques seront conservées lors de l’enregistrement. Leur stock ne pourra pas être restauré.
        <ul class="mb-0 mt-2">
            @foreach($historique->details->filter(fn ($detail) => !$detail->produit || $detail->produit->trashed()) as $detail)
                <li>{{ $detail->nom_produit ?: ($detail->produit?->nom_produit ?? 'Produit supprimé') }} — {{ $detail->quantite_utilisee }} unité(s)</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('historique.update', $historique) }}">
@csrf
@method('PUT')

<div class="row g-4">

    <!-- ===== INFOS ===== -->
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header">
                Informations du service
            </div>
            <div class="card-body">

                <div class="mb-3">
                    <label class="form-label">Client</label>
                    <input type="text" class="form-control"
                        value="{{ $historique->client->nom }}" disabled>
                </div>

                <div class="mb-3">
                    <label class="form-label">Date</label>
                    <input type="text" class="form-control"
                        value="{{ $historique->date_service->format('d/m/Y H:i') }}" disabled>
                </div>
                @if($historique->client->ICE)
                    <div class="mb-3">
                        <label class="form-label">N° ICE</label>
                        <input type="text" class="form-control"
                            value="{{ $historique->client->ICE }}" disabled>
                    </div>
                @endif

                <div class="mb-3">
                    <label class="form-label">Statut</label>
                    <select name="statut" class="form-select">
                        <option value="termine" {{ $historique->statut == 'termine' ? 'selected' : '' }}>✅ Terminé</option>
                        <option value="en_cours" {{ $historique->statut == 'en_cours' ? 'selected' : '' }}>🔄 En cours</option>
                        <option value="annule" {{ $historique->statut == 'annule' ? 'selected' : '' }}>❌ Annulé</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Remarque</label>
                    <textarea name="remarque" class="form-control" rows="3">{{ old('remarque', $historique->remarque) }}</textarea>
                </div>

                <div class="card mt-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between"><strong>Total HT :</strong><span id="recap-ht">0.00 MAD</span></div>
                        <div class="d-flex justify-content-between"><strong>TVA (<span id="recap-taux-tva">0.00</span> %) :</strong><span id="recap-tva">0.00 MAD</span></div>
                        <div class="d-flex justify-content-between text-primary"><strong>Total TTC :</strong><span id="recap-total">{{ $historique->montant_total }} MAD</span></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card mb-4">
            <div class="m-2 d-flex justify-content-around gap-2">
                <button type="submit" class="btn btn-primary">
                    💾 Enregistrer
                </button>

                <a href="{{ route('historique.show', $historique) }}" class="btn btn-light">
                    Annuler
                </a>
            </div>
        </div>
    </div>

    <!-- ===== PRODUITS ===== -->
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-box-seam-fill me-2 text-primary"></i>Frais de Service (MAD)</span>
                <input type="number" class="form-control form-control-sm w-auto" value="{{ old('charges', $historique->charges) }}"
                name="charges" id="charges" min="0" step="0.01" placeholder="Frais de Service ...">
                @error('charges')
                    <div class="alert alert-danger mt-2">{{ $message }}</div>
                @enderror
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-percent me-2 text-primary"></i>TVA (%)</span>
                <input type="number" class="form-control form-control-sm w-auto @error('tva') is-invalid @enderror"
                    value="{{ old('tva', $historique->tva ?? 0) }}" name="tva" id="tva" min="0" max="100" step="0.01">
                @error('tva')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="card">
            <div class="card-header"> Produits </div>

            <div class="card-body">
                <!-- HEADER -->
                <div class="row fw-bold mb-2">
                    <div class="col-md-4">Produit</div>
                    <div class="col-md-3">Qté</div>
                    <div class="col-md-3">Total</div>
                    <div class="col-md-2"></div>
                </div>

                <!-- LOOP PRODUITS -->
                <div id="produits-container">

                    @foreach($historique->details as $index => $detail)
                    <div class="row mb-2 produit-row">

                        @if(!$detail->id_produit || !$detail->produit || $detail->produit->trashed())
                            <div class="col-md-4">
                                <input type="text" class="form-control" value="{{ $detail->nom_produit ?: ($detail->produit?->nom_produit ?? 'Produit supprimé') }}" disabled>
                                <small class="text-muted">Produit supprimé · ligne historique conservée</small>
                            </div>
                            <div class="col-md-3"><input type="number" class="form-control" value="{{ $detail->quantite_utilisee }}" disabled></div>
                        @else
                            <div class="col-md-4">
                                <input type="hidden" name="produits[{{ $index }}][id_detail]" value="{{ $detail->id_detail }}">
                                <select name="produits[{{ $index }}][id_produit]" class="form-select produit-select">
                                    @foreach($produits as $produit)
                                        <option value="{{ $produit->id_produit }}"
                                                data-prix="{{ $produit->id_produit == $detail->id_produit ? $detail->prix_vente : $produit->prix_vente }}"
                                                {{ $produit->id_produit == $detail->id_produit ? 'selected' : '' }}>
                                            {{ $produit->nom_produit }} #{{ $produit->id_produit }} · {{ $produit->fournisseur->nom_ste ?? 'Aucun fournisseur' }} · {{ $produit->type_achat === 'facture' ? 'Facturé' : 'Normal' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="number" name="produits[{{ $index }}][quantite]" class="form-control produit-quantite" value="{{ $detail->quantite_utilisee }}" min="1">
                            </div>
                        @endif

                        <!-- Total -->
                        <div class="col-md-3">
                            <input type="text"
                                class="form-control prix-total"
                                value="{{ $detail->prix_total }}"
                                readonly>
                        </div>

                        <!-- Delete -->
                        <div class="col-md-2">
                            @if(!$detail->id_produit || !$detail->produit || $detail->produit->trashed())
                                <button type="button" class="btn btn-danger" disabled aria-label="Ligne historique conservée">×</button>
                            @else
                                <button type="button" class="btn btn-danger remove-produit">×</button>
                            @endif
                        </div>

                    </div>
                    @endforeach

                </div>

                <!-- ADD BTN -->
                <button type="button" class="btn btn-success mt-2" id="add-produit">
                    ➕ Ajouter produit
                </button>

            </div>
        </div>
    </div>
</div>



</form>

<template id="produit-template">
    <div class="row mb-2 produit-row">

        <div class="col-md-4">
            <select class="form-select produit-select">
                <option value="">__ Choisir __</option>
                @foreach($produits as $produit)
                    <option value="{{ $produit->id_produit }}"
                            data-prix="{{ $produit->prix_vente }}">
                        {{ $produit->nom_produit }} #{{ $produit->id_produit }} · {{ $produit->fournisseur->nom_ste ?? 'Aucun fournisseur' }} · {{ $produit->type_achat === 'facture' ? 'Facturé' : 'Normal' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-3">
            <input type="number" class="form-control produit-quantite" value="1" min="1">
        </div>

        <div class="col-md-3">
            <input type="text" class="form-control prix-total" readonly>
        </div>

        <div class="col-md-2">
            <button type="button" class="btn btn-danger remove-produit">❌</button>
        </div>
    </div>
</template>
@endsection

@push('scripts')
<script>
    let index = {{ count($historique->details) }};

    // ================== UPDATE ROW ==================
    function updateRow(row) {
        let select = row.querySelector('.produit-select');
        let quantite = row.querySelector('.produit-quantite');
        let prixTotal = row.querySelector('.prix-total');

        if (!select || !quantite || !prixTotal) return;

        let selectedOption = select.options[select.selectedIndex];
        let prix = parseFloat(selectedOption?.dataset?.prix || 0);
        let qte = parseInt(quantite.value || 0);

        let total = prix * qte;

        prixTotal.value = total.toFixed(2);

        mettreAJourRecap();
    }

    // ================== TOTAL GLOBAL ==================
    function mettreAJourRecap() {
        let total = 0;

        document.querySelectorAll('.prix-total').forEach(input => {
            total += parseFloat(input.value || 0);
        });
        const charges = parseFloat(document.getElementById('charges').value) || 0;
        const tva = parseFloat(document.getElementById('tva').value) || 0;
        const totalHt = total + charges;
        const montantTva = totalHt * tva / 100;
        document.getElementById('recap-ht').textContent = totalHt.toFixed(2) + ' MAD';
        document.getElementById('recap-taux-tva').textContent = tva.toFixed(2);
        document.getElementById('recap-tva').textContent = montantTva.toFixed(2) + ' MAD';
        document.getElementById('recap-total').textContent = (totalHt + montantTva).toFixed(2) + ' MAD';
    }

    // ================== ADD PRODUIT ==================
    document.getElementById('add-produit')?.addEventListener('click', function () {

        let template = document.getElementById('produit-template').content.cloneNode(true);
        let row = template.querySelector('.produit-row');

        let select = row.querySelector('.produit-select');
        let input = row.querySelector('.produit-quantite');

        select.name = `produits[${index}][id_produit]`;
        input.name = `produits[${index}][quantite]`;

        document.getElementById('produits-container').appendChild(row);

        updateRow(row); // init

        index++;
    });

    // ================== EVENTS ==================
    document.addEventListener('change', function(e){
        if (
            e.target.classList.contains('produit-select') ||
            e.target.classList.contains('produit-quantite')
        ) {
            let row = e.target.closest('.produit-row');
            if (row) updateRow(row);
        }
    });

    document.getElementById('charges').addEventListener('input', mettreAJourRecap);
    document.getElementById('tva').addEventListener('input', mettreAJourRecap);

    // supprimer produit
    document.addEventListener('click', function(e){
        if (e.target.classList.contains('remove-produit')) {
            let row = e.target.closest('.produit-row');
            if (row) {
                row.remove();
                mettreAJourRecap();
            }
        }
    });

    // ================== INIT ==================
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.produit-row').forEach(row => {
            updateRow(row);
        });
    });
</script>
@endpush
