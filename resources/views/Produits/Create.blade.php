@extends('layouts.app')
@section('title', 'Nouveau Produit')
@section('page-title', 'Produits')

@section('content')
<div class="page-header">
    <div>
        <h1>Nouveau Produit</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('produits.index') }}" class="text-muted">Produits</a></li>
                <li class="breadcrumb-item active text-muted">Nouveau</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-box-seam-fill me-2 text-primary"></i> Informations du produit
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('produits.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Nom du produit <span class="text-danger">*</span></label>
                        <input type="text" name="nom_produit" class="form-control @error('nom_produit') is-invalid @enderror"
                               value="{{ old('nom_produit') }}" placeholder="Ex: Huile moteur 5W30" autofocus required>
                        @error('nom_produit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catégorie</label>
                        <select name="id_categorie" class="form-select @error('id_categorie') is-invalid @enderror">
                            <option value="">— Sans catégorie —</option>
                            @foreach($categories as $cat)<option value="{{ $cat->id_categorie }}" @selected(old('id_categorie') == $cat->id_categorie)>{{ $cat->nom_categorie }}</option>@endforeach
                        </select>
                        @error('id_categorie')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="mb-3">
                        <label for="fournisseurSearch" class="form-label">Fournisseur (facultatif)</label>
                        <div class="input-group">
                            <input id="fournisseurSearch" type="search" class="form-control" placeholder="Rechercher un fournisseur">
                            <select id="id_fournisseur" name="id_fournisseur" class="form-select @error('id_fournisseur') is-invalid @enderror" aria-label="Fournisseur">
                                <option value="">Aucun fournisseur</option>
                                @foreach($fournisseurs as $fournisseur)<option value="{{ $fournisseur->id_fournisseur }}" @selected(old('id_fournisseur') == $fournisseur->id_fournisseur)>{{ $fournisseur->nom_ste }}</option>@endforeach
                            </select>
                            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quickFournisseurModal" title="Ajouter un fournisseur"><i class="bi bi-plus-lg"></i></button>
                        </div>
                        @error('id_fournisseur')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <fieldset class="mb-3">
                        <legend class="form-label mb-2">Type d'achat <span class="text-danger">*</span></legend>
                        <div class="d-flex flex-wrap gap-3">
                            <label class="btn btn-outline-secondary"><input class="form-check-input me-2" type="radio" name="type_achat" value="normal" @checked(old('type_achat', 'normal') === 'normal') required>Normal</label>
                            <label class="btn btn-outline-primary"><input class="form-check-input me-2" type="radio" name="type_achat" value="facture" @checked(old('type_achat') === 'facture') required>Facturé</label>
                        </div>
                        @error('type_achat')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </fieldset>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Prix unitaire (MAD) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="prix_unitaire" step="0.01" min="0"
                                       class="form-control @error('prix_unitaire') is-invalid @enderror"
                                       value="{{ old('prix_unitaire', '0.00') }}" required>
                                <span class="input-group-text">MAD</span>
                            </div>
                            @error('prix_unitaire')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Prix Vente (MAD) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="prix_vente" step="0.01" min="0"
                                       class="form-control @error('prix_vente') is-invalid @enderror"
                                       value="{{ old('prix_vente', '0.00') }}" required>
                                <span class="input-group-text">MAD</span>
                            </div>
                            @error('prix_vente')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Quantité en stock <span class="text-danger">*</span></label>
                            <input type="number" name="quantite_stock" min="0"
                                   class="form-control @error('quantite_stock') is-invalid @enderror"
                                   value="{{ old('quantite_stock', 0) }}" required>
                            @error('quantite_stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Seuil d'alerte <span class="text-danger">*</span></label>
                            <input type="number" name="seuil_alerte" min="0"
                                   class="form-control @error('seuil_alerte') is-invalid @enderror"
                                   value="{{ old('seuil_alerte', 5) }}" required>
                            <div class="form-text">Alerte si stock ≤ cette valeur</div>
                            @error('seuil_alerte')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"
                                  placeholder="Description optionnelle du produit...">{{ old('description') }}</textarea>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i> Enregistrer
                        </button>
                        <a href="{{ route('produits.index') }}" class="btn btn-light">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@include('Fournisseurs._quick-create')
@endsection
