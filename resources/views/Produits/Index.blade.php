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
    <a href="{{ route('produits.create') }}" class="btn btn-primary">
      <i class="bi bi-plus-lg me-1"></i> Nouveau Produit
    </a>
  </div>

  <!-- Filtres -->
  <div class="card mb-4">
    <div class="card-body py-3">
      <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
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
        <div class="col-md-3">
          <select name="id_fournisseur" class="form-select form-select-sm" aria-label="Filtrer par fournisseur">
            <option value="">Tous les fournisseurs</option>
            <option value="none" @selected(request('id_fournisseur') === 'none')>Sans fournisseur</option>
            @foreach($fournisseurs as $fournisseur)
              <option value="{{ $fournisseur->id_fournisseur }}" @selected(request('id_fournisseur') == $fournisseur->id_fournisseur)>{{ $fournisseur->nom_ste }}</option>
            @endforeach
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
                  <!-- Ajouter Stock -->
                  <button class="btn btn-sm btn-success" title="Ajouter stock" data-bs-toggle="modal"
                    data-bs-target="#modalStock{{ $produit->id_produit }}">
                    <i class="bi bi-plus"></i>
                  </button>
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

            <!-- Modal Ajouter Stock -->
            <div class="modal fade" id="modalStock{{ $produit->id_produit }}" tabindex="-1">
              <div class="modal-dialog modal-sm">
                <div class="modal-content">
                  <div class="modal-header">
                    <h6 class="modal-title">Ajouter Stock — {{ $produit->nom_produit }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                  </div>
                  <form method="POST" action="{{ route('produits.ajouter-stock', $produit) }}">
                    @csrf
                    <div class="modal-body">
                      <p class="text-muted">Stock actuel : <strong>{{ $produit->quantite_stock }}</strong></p>
                      <div class="mb-3">
                        <label class="form-label">Quantité à ajouter</label>
                        <input type="number" name="quantite" class="form-control" min="1" value="1" required>
                      </div>
                      <div class="mb-3">
                        <label class="form-label">Prix d'achat unitaire au moment de l'entrée (MAD)</label>
                        <input type="number" name="prix_achat_unitaire" class="form-control" min="0" step="0.01" value="{{ $produit->prix_unitaire }}">
                        <div class="form-text">Fournisseur associé : {{ $produit->fournisseur->nom_ste ?? 'Non renseigné' }}</div>
                      </div>
                      <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" class="form-control"
                          placeholder="Réapprovisionnement...">
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Annuler</button>
                      <button type="submit" class="btn btn-success btn-sm">
                        <i class="bi bi-plus-lg me-1"></i> Ajouter
                      </button>
                    </div>
                  </form>
                </div>
              </div>
            </div>

          @empty
            <tr>
              <td colspan="11" class="text-center py-5 text-muted">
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
@endsection
