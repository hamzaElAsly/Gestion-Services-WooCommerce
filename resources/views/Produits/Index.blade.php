@extends('layouts.app')
@section('title', 'Produits')
@section('page-title', 'Produits')

@section('content')
  <div class="page-header">
    <div>
      <h1>Produits</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item active text-muted">Catalogue des produits</li>
        </ol>
      </nav>
    </div>
    <div class="d-flex flex-wrap gap-2">
      @can('clear-product-catalog')
        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#viderCatalogueModal">
          <i class="bi bi-trash3 me-1" aria-hidden="true"></i> Vider le catalogue
        </button>
      @endcan
      <a href="{{ route('produits.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Nouveau Produit
      </a>
    </div>
  </div>

  <!-- Filtres -->
  <div class="card mb-4">
    <div class="card-body py-3">
      <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
          <div class="search-box">
            <i class="bi bi-search"></i>
            <input type="text" name="search" class="form-control form-control-sm"
              placeholder="Rechercher un produit..." value="{{ request('search') }}">
          </div>
        </div>
        <div class="col-md-2">
          <select name="stock" class="form-select form-select-sm">
            <option value="">Tout le stock</option>
            <option value="normal" {{ request('stock') == 'normal' ? 'selected' : '' }}>✅ Normal</option>
            <option value="faible" {{ request('stock') == 'faible' ? 'selected' : '' }}>⚠️ Faible</option>
            <option value="rupture" {{ request('stock') == 'rupture' ? 'selected' : '' }}>❌ Rupture</option>
          </select>
        </div>
        <div class="col-md-2">
          <select name="id_fournisseur" class="form-select form-select-sm" aria-label="Filtrer par fournisseur">
            <option value="">Tous les fournisseurs</option>
            <option value="none" @selected(request('id_fournisseur') === 'none')>Sans fournisseur</option>
            @foreach($fournisseurs as $fournisseur)
              <option value="{{ $fournisseur->id_fournisseur }}" @selected(request('id_fournisseur') == $fournisseur->id_fournisseur)>{{ $fournisseur->nom_ste }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <select name="type_achat" class="form-select form-select-sm" aria-label="Filtrer par type d'achat">
            <option value="">Tous les types d'achat</option>
            <option value="normal" @selected(request('type_achat') === 'normal')>Normal</option>
            <option value="facture" @selected(request('type_achat') === 'facture')>Facturé</option>
          </select>
        </div>
        <div class="col-md-3">
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
            <a href="{{ route('produits.index') }}" class="btn btn-light btn-sm">Réinitialiser</a>
          </div>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th colspan="2">Produit</th>
            <th>Catégorie</th>
            <th>Fournisseur</th>
            <th>Type d'achat</th>
            <th class="text-end">Prix Unitaire</th>
            <th class="text-end">Prix de Vente</th>
            <th class="text-center">Stock Actuel</th>
            <th class="text-center">Seuil Alerte</th>
            <th>Statut</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse($produits as $produit)
            <tr
              class="{{ $produit->statut_stock === 'rupture' ? 'table-danger-subtle' : ($produit->statut_stock === 'faible' ? 'table-warning-subtle' : '') }}">
              <td class="text-muted">{{ $produit->id_produit }}</td>
              <td colspan="2">
                <div class="fw-semibold">{{ $produit->nom_produit }}</div>
                @if ($produit->description)
                  <div class="text-muted" style="font-size:11.5px;">{{ Str::limit($produit->description, 60) }}</div>
                @endif
              </td>
              <td><span class="badge bg-light text-dark border">{{ $produit->categorie->nom_categorie ?? '—' }}</span></td>
              <td>{{ $produit->fournisseur->nom_ste ?? 'Non renseigné' }}</td>
              <td><span class="badge {{ $produit->type_achat === 'facture' ? 'bg-primary-subtle text-primary' : 'bg-light text-secondary border' }}">{{ $produit->type_achat === 'facture' ? 'Facturé' : 'Normal' }}</span></td>
              <td class="text-end money">{{ number_format($produit->prix_unitaire, 1) }} MAD</td>
              <td class="text-end money">{{ number_format($produit->prix_vente, 1) }} MAD</td>
              <td class="text-center">
                <span class="fw-bold" style="font-size:15px;">{{ $produit->quantite_stock }}</span>
              </td>
              <td class="text-center text-muted">{{ $produit->seuil_alerte }}</td>
              <td>
                <span class="stock-badge {{ $produit->statut_stock }}">
                  <i class="bi bi-circle-fill" style="font-size:6px;"></i>
                  @if ($produit->statut_stock === 'normal')
                    Stock OK
                  @elseif($produit->statut_stock === 'faible')
                    Stock Faible
                  @else
                    Rupture
                  @endif
                </span>
              </td>
              <td class="text-center">
                <div class="d-flex gap-1 justify-content-center">
                  <a href="{{ route('produits.show', $produit) }}" class="btn btn-sm btn-light" title="Voir">
                    <i class="bi bi-eye"></i>
                  </a>
                  <a href="{{ route('produits.edit', $produit) }}" class="btn btn-sm btn-light" title="Modifier">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <a class="btn btn-sm btn-success" title="Nouvel approvisionnement" href="{{ route('stock.index', ['id_produit' => $produit->id_produit, 'fournisseur_id' => $produit->id_fournisseur ?? 'none', 'approvisionnement' => 1]) }}">
                    <i class="bi bi-plus"></i>
                  </a>
                  <form method="POST" action="{{ route('produits.destroy', $produit) }}"
                    onsubmit="return confirm('Supprimer ce produit ?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-light text-danger" title="Supprimer">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>

          @empty
            <tr>
              <td colspan="12" class="text-center py-5 text-muted">
                <i class="bi bi-box-seam" style="font-size:2.5rem;display:block;opacity:.3;margin-bottom:10px;"></i>
                Aucun produit trouvé.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <!-- PAGINATION -->
    @if ($produits->hasPages())
      <div class="card-body bg-orange-400 border-top py-3">
        <div class="pagination">
          {{-- Informations --}}
          <div class="pagination-info">
            Affichage de
            <strong>{{ $produits->firstItem() }}</strong>
            à
            <strong>{{ $produits->lastItem() }}</strong>
            sur
            <strong>{{ $produits->total() }}</strong>
            résultats
          </div>
          {{-- Pagination --}}
          <div class="pagination-buttons">

            {{-- Previous --}}
            @if ($produits->onFirstPage())
              <span class="page-btn disabled"> &laquo; Précédent </span>
            @else
              <a href="{{ $produits->previousPageUrl() }}" class="page-btn">
                &laquo; Précédent
              </a>
            @endif
            @php
              $current = $produits->currentPage();
              $last = $produits->lastPage();

              $pages = [];

              if ($last <= 7) {
                  $pages = range(1, $last);
              } else {
                  $pages[] = 1;

                  if ($current > 4) {
                      $pages[] = '...';
                  }

                  $start = max(2, $current - 1);
                  $end = min($last - 1, $current + 1);

                  for ($i = $start; $i <= $end; $i++) {
                      $pages[] = $i;
                  }

                  if ($current < $last - 3) {
                      $pages[] = '...';
                  }
                  $pages[] = $last;
              }
            @endphp
            {{-- Pages --}}
            @foreach ($pages as $page)
              @if ($page === '...')
                <span class="page-btn dots">...</span>
              @elseif ($page == $current)
                <span class="page-btn active"> {{ $page }}</span>
              @else
                <a href="{{ $produits->url($page) }}" class="page-btn"> {{ $page }} </a>
              @endif
            @endforeach
            {{-- Next --}}
            @if ($produits->hasMorePages())
              <a href="{{ $produits->nextPageUrl() }}" class="page-btn">
                Suivant &raquo;
              </a>
            @else
              <span class="page-btn disabled">
                Suivant &raquo;
              </span>
            @endif

          </div>
        </div>
      </div>
    @endif
  </div>

  @can('clear-product-catalog')
  <div class="modal fade" id="viderCatalogueModal" tabindex="-1" aria-labelledby="viderCatalogueTitle" aria-describedby="viderCatalogueDescription" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" method="POST" action="{{ route('produits.vider-catalogue') }}">
        @csrf
        @method('DELETE')
        <div class="modal-header">
          <h2 class="modal-title fs-5 text-danger" id="viderCatalogueTitle"><i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>Vider entièrement le catalogue ?</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
        </div>
        <div class="modal-body">
          <p id="viderCatalogueDescription">Cette opération supprimera définitivement tous les produits et leurs quantités disponibles. Vos anciennes prestations, ventes, devis, factures et mouvements de stock seront conservés.</p>
          <p class="alert alert-warning py-2 mb-3"><strong>{{ number_format($nombreCatalogueTotal, 0, ',', ' ') }}</strong> produit(s) seront supprimés, y compris ceux déjà archivés.</p>
          <label for="confirmationCatalogue" class="form-label">Saisissez <code>SUPPRIMER</code> pour confirmer.</label>
          <input id="confirmationCatalogue" name="confirmation" class="form-control" type="text" autocomplete="off" required aria-describedby="confirmationCatalogueHelp">
          <div id="confirmationCatalogueHelp" class="form-text">La suppression sera annulée si une autre relation bloque la conservation des historiques.</div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button>
          <button type="submit" class="btn btn-danger" id="confirmViderCatalogue" disabled>Vider le catalogue</button>
        </div>
      </form>
    </div>
  </div>
  @endcan
@endsection

@push('scripts')
<script>
(() => {
  const input = document.getElementById('confirmationCatalogue');
  const button = document.getElementById('confirmViderCatalogue');
  if (!input || !button) return;
  input.addEventListener('input', () => { button.disabled = input.value !== 'SUPPRIMER'; });
})();
</script>
@endpush
