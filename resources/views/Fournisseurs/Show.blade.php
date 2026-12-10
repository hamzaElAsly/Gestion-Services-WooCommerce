@extends('layouts.app')
@section('title', $fournisseur->nom_ste)
@section('page-title', 'Fournisseurs')

@section('content')
@if(session('success') || session('error'))
<div class="alert {{ session('success') ? 'alert-success' : 'alert-danger' }}" role="status">{{ session('success') ?? session('error') }}</div>
@endif
<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div><h1>{{ $fournisseur->nom_ste }}</h1><p class="text-muted mb-0">Fiche fournisseur et suivi des approvisionnements.</p></div>
  <div class="d-flex gap-2 flex-wrap"><a href="{{ route('fournisseurs.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Retour à la liste</a><a href="{{ route('stock.index', ['fournisseur_id' => $fournisseur->id_fournisseur, 'approvisionnement' => 1]) }}" class="btn btn-success"><i class="bi bi-plus-lg me-1"></i>Nouvel approvisionnement</a><button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#fournisseurModal" data-fournisseur="{{ $fournisseur->id_fournisseur }}" data-url="{{ route('fournisseurs.update', $fournisseur) }}" data-name="{{ $fournisseur->nom_ste }}" data-phone="{{ $fournisseur->telephone }}"><i class="bi bi-pencil me-1"></i>Modifier</button></div>
</div>

<div class="card mb-4"><div class="card-header">Informations générales</div><div class="card-body row g-3"><div class="col-12 col-md-5"><div class="text-muted small">Société</div><div class="fw-semibold">{{ $fournisseur->nom_ste }}</div></div><div class="col-12 col-md-4"><div class="text-muted small">Téléphone</div><div>{{ $fournisseur->telephone ?: 'Non renseigné' }}</div></div><div class="col-12 col-md-3"><div class="text-muted small">Date d’ajout</div><div>{{ $fournisseur->created_at?->format('d/m/Y') }}</div></div></div></div>

<div class="row g-3 mb-4">
  @foreach ([['Produits associés', $stats['produits'], 'bi-box-seam', 'blue'], ['Quantité en stock', $stats['stock'], 'bi-archive', 'green'], ['Approvisionnements', $stats['approvisionnements'], 'bi-arrow-down-circle', 'purple'], ['Achats enregistrés', number_format($stats['achats'], 2).' MAD', 'bi-currency-exchange', 'orange']] as [$label, $value, $icon, $color])
  <div class="col-12 col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body d-flex align-items-center gap-3"><div class="stat-icon {{ $color }}"><i class="bi {{ $icon }}"></i></div><div><div class="text-muted small">{{ $label }}</div><div class="fs-4 fw-bold">{{ $value }}</div></div></div></div></div>
  @endforeach
</div>
@if($stats['sans_prix'] > 0)<div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-1"></i>{{ $stats['sans_prix'] }} approvisionnement(s) n’ont pas de prix d’achat historique ; leur montant n’est pas inclus dans le total.</div>@endif

<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2"><span>Produits associés</span><span class="text-muted small">{{ $produits->total() }} produit(s)</span></div>
  <div class="card-body border-bottom py-3"><form method="GET" action="{{ route('fournisseurs.show', $fournisseur) }}" class="d-flex gap-2 flex-wrap"><input type="hidden" name="date_debut" value="{{ request('date_debut') }}"><input type="hidden" name="date_fin" value="{{ request('date_fin') }}"><input type="hidden" name="supply_search" value="{{ request('supply_search') }}"><input type="search" name="product_search" class="form-control" style="max-width:360px" placeholder="Rechercher un produit" value="{{ request('product_search') }}"><button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Rechercher</button></form></div>
  <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Produit</th><th>Référence</th><th>Catégorie</th><th>Type d'achat</th><th class="text-end">Prix achat</th><th class="text-end">Prix vente</th><th class="text-center">Stock</th><th class="text-center">Actions</th></tr></thead><tbody>
  @forelse($produits as $produit)<tr><td class="fw-semibold">{{ $produit->nom_produit }}</td><td class="text-muted">#{{ $produit->id_produit }}</td><td>{{ $produit->categorie->nom_categorie ?? '—' }}</td><td><span class="badge {{ $produit->type_achat === 'facture' ? 'bg-primary-subtle text-primary' : 'bg-light text-secondary border' }}">{{ $produit->type_achat === 'facture' ? 'Facturé' : 'Normal' }}</span></td><td class="text-end">{{ number_format($produit->prix_unitaire, 2) }} MAD</td><td class="text-end">{{ number_format($produit->prix_vente, 2) }} MAD</td><td class="text-center">{{ $produit->quantite_stock }}</td><td class="text-center"><div class="d-flex justify-content-center gap-1"><a href="{{ route('produits.show', $produit) }}" class="btn btn-sm btn-light" title="Consulter le produit"><i class="bi bi-eye"></i></a><a href="{{ route('produits.edit', $produit) }}" class="btn btn-sm btn-light" title="Modifier le produit"><i class="bi bi-pencil"></i></a></div></td></tr>
  @empty<tr><td colspan="8" class="text-center text-muted py-4">Aucun produit associé à ce fournisseur.</td></tr>@endforelse
  </tbody></table></div>
  @if($produits->hasPages())<div class="card-body border-top">{{ $produits->links() }}</div>@endif
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2"><span>Historique des approvisionnements</span><span class="text-muted small">{{ $approvisionnements->total() }} résultat(s)</span></div>
  <div class="card-body border-bottom py-3"><form method="GET" action="{{ route('fournisseurs.show', $fournisseur) }}" class="row g-2 align-items-end"><input type="hidden" name="product_search" value="{{ request('product_search') }}">
    <div class="col-12 col-md-3"><label for="date_debut" class="form-label">Date de début</label><input id="date_debut" type="date" name="date_debut" class="form-control" value="{{ request('date_debut') }}">@error('date_debut')<div class="text-danger small">{{ $message }}</div>@enderror</div>
    <div class="col-12 col-md-3"><label for="date_fin" class="form-label">Date de fin</label><input id="date_fin" type="date" name="date_fin" class="form-control" value="{{ request('date_fin') }}">@error('date_fin')<div class="text-danger small">{{ $message }}</div>@enderror</div>
    <div class="col-12 col-md-3"><label for="supply_search" class="form-label">Produit</label><input id="supply_search" type="search" name="supply_search" class="form-control" placeholder="Rechercher un produit" value="{{ request('supply_search') }}"></div>
    <div class="col-12 col-md-3 d-flex gap-2"><button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filtrer</button><a href="{{ route('fournisseurs.show', $fournisseur) }}" class="btn btn-light"><i class="bi bi-arrow-counterclockwise me-1"></i>Réinitialiser</a></div>
  </form></div>
  <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Date</th><th>Produit</th><th class="text-end">Quantité</th><th class="text-end">Prix achat U.</th><th class="text-end">Prix vente U.</th><th class="text-end">Total achat</th></tr></thead><tbody>
  @forelse($approvisionnements as $mouvement)<tr><td>{{ $mouvement->date_mouvement?->format('d/m/Y H:i') }}</td><td>{{ $mouvement->nom_produit ?: ($mouvement->produit?->nom_produit ?? 'Produit supprimé') }} @if(!$mouvement->id_produit)<span class="badge bg-secondary-subtle text-secondary">Produit supprimé</span>@endif</td><td class="text-end">{{ $mouvement->quantite }}</td><td class="text-end">{{ $mouvement->prix_achat_unitaire !== null ? number_format($mouvement->prix_achat_unitaire, 2).' MAD' : 'Non renseigné' }}</td><td class="text-end">{{ $mouvement->prix_vente_unitaire !== null ? number_format($mouvement->prix_vente_unitaire, 2).' MAD' : '—' }}</td><td class="text-end">{{ $mouvement->prix_achat_unitaire !== null ? number_format($mouvement->prix_achat_unitaire * $mouvement->quantite, 2).' MAD' : 'Indisponible' }}</td></tr>
  @empty<tr><td colspan="6" class="text-center text-muted py-4">Aucun approvisionnement ne correspond aux filtres.</td></tr>@endforelse
  </tbody></table></div>
  @if($approvisionnements->hasPages())<div class="card-body border-top">{{ $approvisionnements->links() }}</div>@endif
</div>
@include('Fournisseurs._modals')
@endsection
