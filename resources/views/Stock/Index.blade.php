@extends('layouts.app')
@section('title', 'Mouvements de Stock')
@section('page-title', 'Gestion du Stock')

@section('content')
  @if(session('success') || session('error'))
    <div class="alert {{ session('success') ? 'alert-success' : 'alert-danger' }}" role="status">{{ session('success') ?? session('error') }}</div>
  @endif
  <div class="page-header">
    <div>
      <h1>Mouvements de Stock</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item active text-muted">Historique entrées / sorties</li>
        </ol>
      </nav>
    </div>
    <div class="d-flex gap-2 flex-wrap">
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#approvisionnementModal"><i class="bi bi-plus-lg me-1"></i>Nouvel approvisionnement</button>
    <a href="{{ route('factures.create', ['source' => 'stock']) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-receipt me-1"></i>Nouvelle facture</a>
    <a href="{{ route('stock.etat') }}" class="btn btn-light btn-sm">
      <i class="bi bi-archive me-1"></i> État du Stock
    </a>
    </div>
  </div>

  <!-- Stats entrées/sorties -->
  <div class="row g-3 mb-4">
    <div class="col-md-6">
      <div class="stat-card">
        <div class="stat-icon green"><i class="bi bi-arrow-up-circle-fill"></i></div>
        <div>
          <div class="stat-value">{{ number_format($totaux['entrees']) }}</div>
          <div class="stat-label">Total entrées (unités)</div>
        </div>
      </div>
    </div>
    <div class="col-md-6">
      <div class="stat-card">
        <div class="stat-icon red"><i class="bi bi-arrow-down-circle-fill"></i></div>
        <div>
          <div class="stat-value">{{ number_format($totaux['sorties']) }}</div>
          <div class="stat-label">Total sorties (unités)</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Filtres -->
  <div class="card mb-4">
    <div class="card-body py-3">
      <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
          <label class="form-label">Produit</label>
          <select name="produit_id" class="form-select form-select-sm">
            <option value="">Tous les produits</option>
            @foreach ($produits as $p)
              <option value="{{ $p->id_produit }}" {{ request('produit_id') == $p->id_produit ? 'selected' : '' }}>
                {{ $p->nom_produit }} #{{ $p->id_produit }} · {{ $p->fournisseur->nom_ste ?? 'Aucun fournisseur' }}
              </option>
            @endforeach
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Fournisseur</label>
          <select name="fournisseur_id" class="form-select form-select-sm">
            <option value="">Tous</option><option value="none" {{ request('fournisseur_id') === 'none' ? 'selected' : '' }}>Aucun fournisseur</option>
            @foreach($fournisseurs as $f)<option value="{{ $f->id_fournisseur }}" {{ request('fournisseur_id') == $f->id_fournisseur ? 'selected' : '' }}>{{ $f->nom_ste }}</option>@endforeach
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Type</label>
          <select name="type" class="form-select form-select-sm">
            <option value="">Tous</option>
            <option value="ENTREE" {{ request('type') == 'ENTREE' ? 'selected' : '' }}>↑ Entrée</option>
            <option value="SORTIE" {{ request('type') == 'SORTIE' ? 'selected' : '' }}>↓ Sortie</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Type d'achat</label>
          <select name="type_achat" class="form-select form-select-sm">
            <option value="">Tous les types</option>
            <option value="normal" @selected(request('type_achat') === 'normal')>Normal</option>
            <option value="facture" @selected(request('type_achat') === 'facture')>Facturé</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Date début</label>
          <input type="date" name="date_debut" class="form-control form-control-sm"
            value="{{ request('date_debut') }}">
        </div>
        <div class="col-md-2">
          <label class="form-label">Date fin</label>
          <input type="date" name="date_fin" class="form-control form-control-sm" value="{{ request('date_fin') }}">
        </div>
        <div class="col-md-3">
          <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
            <a href="{{ route('stock.index') }}" class="btn btn-light btn-sm">Réinitialiser</a>
          </div>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <i class="bi bi-arrow-left-right me-2 text-secondary"></i>
      {{ $mouvements->total() }} mouvement(s)
    </div>
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Produit</th>
            <th>Fournisseur</th>
            <th>Type d'achat</th>
            <th>Type</th>
            <th class="text-center">Quantité</th>
            <th class="text-end">Prix achat U.</th>
            <th class="text-end">Prix vente U.</th>
            <th class="text-end">Total achat</th>
            <th>Description</th>
            <th>Service lié</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          @forelse($mouvements as $mvt)
            <tr>
              <td class="text-muted">{{ $mvt->id_stock }}</td>
              <td>
                <div class="fw-semibold">{{ $mvt->nom_produit ?: ($mvt->produit?->nom_produit ?? 'N/A') }}
                  @if(!$mvt->id_produit)<span class="badge bg-secondary-subtle text-secondary">Produit supprimé</span>@endif
                </div>
                <div class="text-muted" style="font-size:11.5px;">{{ $mvt->id_produit ? '#'.$mvt->id_produit.' · ' : '' }}{{ $mvt->produit?->categorie?->nom_categorie ?? '' }}
                </div>
              </td>
              @php
                $estAchat = $mvt->type_mouvement === 'ENTREE'
                    && !str_starts_with((string) $mvt->description, 'Ajustement manuel du stock');
              @endphp
              <td>{{ $mvt->fournisseur->nom_ste ?? '—' }}</td>
              <td><span class="badge {{ $mvt->type_achat === 'facture' ? 'bg-primary-subtle text-primary' : ($mvt->type_achat === 'normal' ? 'bg-light text-secondary border' : 'bg-secondary-subtle text-secondary') }}">{{ $mvt->type_achat ? ucfirst($mvt->type_achat) : 'Non renseigné' }}</span></td>
              <td>
                <span
                  class="badge bg-{{ $mvt->type_badge }}-subtle text-{{ $mvt->type_badge }} d-flex align-items-center gap-1"
                  style="width:fit-content;">
                  <i class="bi bi-arrow-{{ $mvt->type_mouvement === 'ENTREE' ? 'up' : 'down' }}"></i>
                  {{ $mvt->type_mouvement }}
                </span>
              </td>
              <td class="text-end">{{ $estAchat && $mvt->prix_achat_unitaire !== null ? number_format($mvt->prix_achat_unitaire, 2, ',', ' ').' MAD' : '—' }}</td>
              <td class="text-end">{{ $estAchat && $mvt->prix_vente_unitaire !== null ? number_format($mvt->prix_vente_unitaire, 2, ',', ' ').' MAD' : '—' }}</td>
              <td class="text-end">{{ $estAchat && $mvt->prix_achat_unitaire !== null ? number_format($mvt->prix_achat_unitaire * $mvt->quantite, 2, ',', ' ').' MAD' : '—' }}</td>
              <td class="text-center">
                <span class="money fw-bold {{ $mvt->type_mouvement === 'ENTREE' ? 'text-success' : 'text-danger' }}"
                  style="font-size:15px;">
                  {{ $mvt->type_mouvement === 'ENTREE' ? '+' : '-' }}{{ $mvt->quantite }}
                </span>
              </td>
              <td class="text-muted" style="font-size:12.5px; max-width:200px;">{{ $mvt->description ?? '—' }}</td>
              <td>
                @if ($mvt->historique)
                  <a href="{{ route('historique.show', $mvt->historique) }}" class="btn btn-xs btn-light"
                    style="font-size:12px;padding:3px 8px;">
                    <i
                      class="bi bi-link me-1"></i>{{ $mvt->historique->client->nom ?? "Service #{$mvt->id_historique}" }}
                  </a>
                @else
                  <span class="text-muted">—</span>
                @endif
              </td>
              <td class="text-muted" style="font-size:12.5px;">{{ $mvt->date_mouvement->format('d/m/Y H:i') }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="12" class="text-center text-muted py-5">
                <i class="bi bi-arrow-left-right"
                  style="font-size:2.5rem;display:block;opacity:.3;margin-bottom:10px;"></i>
                Aucun mouvement trouvé.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <!-- PAGINATION -->
    @if ($mouvements->hasPages())
      <div class="card-body border-top py-3">
        <div class="pagination">
          {{-- Informations --}}
          <div class="pagination-info">
            Affichage de
            <strong>{{ $mouvements->firstItem() }}</strong>
            à
            <strong>{{ $mouvements->lastItem() }}</strong>
            sur
            <strong>{{ $mouvements->total() }}</strong>
            résultats
          </div>
          {{-- Pagination --}}
          <div class="pagination-buttons">
            {{-- Previous --}}
            @if ($mouvements->onFirstPage())
              <span class="page-btn disabled"> &laquo; Précédent </span>
            @else
              <a href="{{ $mouvements->previousPageUrl() }}" class="page-btn">
                &laquo; Précédent
              </a>
            @endif
            @php
              $current = $mouvements->currentPage();
              $last = $mouvements->lastPage();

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
                <a href="{{ $mouvements->url($page) }}" class="page-btn"> {{ $page }} </a>
              @endif
            @endforeach
            {{-- Next --}}
            @if ($mouvements->hasMorePages())
              <a href="{{ $mouvements->nextPageUrl() }}" class="page-btn">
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

  @push('styles')
    <style>
      .supply-modal .modal-dialog { width: min(900px, calc(100% - 1rem)); max-width: 900px; height: 90vh; height: 90dvh; max-height: 90vh; max-height: 90dvh; margin: auto; }
      .supply-modal .modal-content, .supply-secondary-modal .modal-content { display: flex; flex-direction: column; min-height: 0; max-height: 90vh; max-height: 90dvh; border: 0; border-radius: 16px; box-shadow: 0 24px 70px rgba(15,23,42,.22); overflow: hidden; }
      .supply-modal .modal-content, .supply-secondary-modal .modal-dialog-scrollable .modal-content { height: 100%; }
      .supply-modal form, .supply-secondary-modal form { display: flex; flex: 1 1 auto; flex-direction: column; min-height: 0; overflow: hidden; }
      .supply-modal .modal-header { flex: 0 0 auto; padding: 1rem 1.25rem; border-bottom: 1px solid #e9edf3; }
      .supply-modal .modal-title { color: #172033; font-size: 1.1rem; font-weight: 700; }
      .supply-modal .modal-body { flex: 1 1 auto; min-height: 0; padding: 1rem 1.25rem; overflow-x: hidden; overflow-y: auto; overscroll-behavior: contain; -webkit-overflow-scrolling: touch; }
      .supply-modal .modal-footer { flex: 0 0 auto; padding: .75rem 1.25rem; background: #fff; border-top: 1px solid #e9edf3; }
      .supply-modal .form-label, .supply-secondary-modal .form-label { color: #334155; font-size: .875rem; font-weight: 600; margin-bottom: .45rem; }
      .supply-modal .form-control, .supply-modal .form-select, .supply-modal .btn, .supply-secondary-modal .form-control, .supply-secondary-modal .form-select, .supply-secondary-modal .btn { min-height: 44px; }
      .supply-modal .input-group > .btn { min-width: 46px; }
      .supply-modal .form-control:focus, .supply-modal .form-select:focus { border-color: #7b9cf5; box-shadow: 0 0 0 .2rem rgba(37,99,235,.13); }
      .supply-summary { display: grid; grid-template-columns: 1fr; gap: .9rem; padding: 0; border: 0; background: transparent; }
      .supply-summary-section { min-width: 0; padding: 1rem; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; }
      .supply-summary-heading { margin: 0 0 .75rem; color: #334155; font-size: .82rem; font-weight: 700; }
      .supply-quantity-grid { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: .75rem; }
      .supply-stock-card { display: grid; grid-template-columns: 1fr auto; align-items: center; gap: .25rem .75rem; min-width: 0; padding: .75rem; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; }
      .supply-stock-card .supply-summary-label { grid-column: 1 / -1; display: block; color: #64748b; font-size: .75rem; }
      .supply-stock-card strong { color: #172033; font-size: 1.25rem; font-variant-numeric: tabular-nums; }
      .supply-stock-card > span:last-child { color: #64748b; font-size: .75rem; text-align: right; }
      .supply-stock-card-next { border-color: #bfdbfe; background: #eff6ff; }
      .supply-stock-card-next strong, .supply-stock-card-next > span:last-child { color: #1d4ed8; }
      .supply-financial-grid { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: .65rem; }
      .supply-financial-card { display: flex; flex-direction: column; justify-content: space-between; gap: .5rem; min-width: 0; padding: .75rem; border: 1px solid #e2e8f0; border-radius: 10px; background: #fff; }
      .supply-financial-card span { color: #64748b; font-size: .75rem; line-height: 1.35; }
      .supply-financial-card strong { color: #172033; font-size: .9rem; font-variant-numeric: tabular-nums; overflow-wrap: anywhere; }
      .supply-margin.is-positive { color: #16a34a; }
      .supply-margin.is-negative { color: #dc2626; }
      .supply-type-choice .btn { display: inline-flex; align-items: center; gap: .45rem; min-width: 112px; justify-content: center; }
      .supply-type-choice input { margin: 0; }
      .supply-type-choice .btn:has(input:checked) { box-shadow: 0 0 0 3px rgba(37,99,235,.13); }
      #supplySuggestions { display: none; position: fixed; z-index: 1320; max-height: 45vh; overflow-y: auto; overflow-x: hidden; margin: 0; border: 1px solid #dbe3ef; border-radius: 10px; background: #fff; box-shadow: 0 14px 32px rgba(15,23,42,.18); }
      #supplySuggestions:not(:empty) { display: block; }
      #supplySuggestions .list-group-item { padding: .7rem .85rem; border-color: #eef2f7; white-space: normal; }
      #supplySuggestions .list-group-item:hover, #supplySuggestions .list-group-item:focus { background: #f3f6ff; }
      .supply-secondary-modal .modal-dialog { width: min(640px, calc(100% - 1rem)); max-width: 640px; max-height: 90vh; max-height: 90dvh; }
      .supply-secondary-modal .modal-dialog-scrollable { height: 90vh; height: 90dvh; }
      .supply-secondary-modal .modal-body { flex: 1 1 auto; min-height: 0; overflow-x: hidden; overflow-y: auto; overscroll-behavior: contain; -webkit-overflow-scrolling: touch; }
      .supply-secondary-modal .modal-header, .supply-secondary-modal .modal-footer { padding: 1rem 1.25rem; }
      .supply-secondary-modal .modal-body { padding: 1rem 1.25rem; }
      body.stock-modal-open .modal-backdrop { z-index: 1290 !important; }
      body.stock-modal-open .supply-modal.show, body.stock-modal-open .supply-secondary-modal.show { z-index: 1300 !important; }
      @media (max-width: 767.98px) {
        .supply-modal .modal-dialog, .supply-secondary-modal .modal-dialog { width: calc(100% - 1rem); height: 90vh; height: 90dvh; max-height: 90vh; max-height: 90dvh; margin: auto; }
        .supply-modal .modal-content, .supply-secondary-modal .modal-content { max-height: 90vh; max-height: 90dvh; border-radius: 14px; }
        .supply-modal .modal-header, .supply-modal .modal-body { padding: .875rem 1rem; }
        .supply-modal .modal-footer { padding: .75rem 1rem; gap: .5rem; }
        .supply-modal .modal-footer .btn { flex: 1 1 auto; }
        .supply-summary { grid-template-columns: 1fr; }
        .supply-quantity-grid, .supply-financial-grid { grid-template-columns: repeat(2,minmax(0,1fr)); gap: .65rem; }
        .supply-secondary-modal .modal-dialog-scrollable { height: 90vh; height: 90dvh; }
        .supply-secondary-modal .modal-header, .supply-secondary-modal .modal-body, .supply-secondary-modal .modal-footer { padding-inline: 1rem; }
      }
      @media (max-width: 359.98px) { .supply-modal .modal-footer { flex-direction: column-reverse; align-items: stretch; } .supply-modal .modal-footer .btn { width: 100%; } .supply-quantity-grid, .supply-financial-grid { grid-template-columns: 1fr; } }
    </style>
  @endpush

  <div class="modal fade supply-modal" id="approvisionnementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
      <form method="POST" action="{{ route('stock.approvisionnements.store') }}" id="supplyForm">@csrf
        <input type="hidden" name="id_produit" id="supplyProductId" value="{{ old('id_produit') }}"><input type="hidden" name="cle_soumission" value="{{ $cleSoumission }}">
        <div class="modal-header"><div><h5 class="modal-title">Nouvel approvisionnement</h5><div class="small text-muted">Sélectionnez un enregistrement produit précis.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Produit</label><div class="input-group"><input class="form-control" id="supplySearch" placeholder="Rechercher un produit..." autocomplete="off"><button type="button" class="btn btn-outline-primary" id="quickProductOpen" title="Ajouter un produit"><i class="bi bi-plus-lg"></i></button></div><div id="supplySuggestions" class="list-group" role="listbox" aria-label="Résultats de recherche des produits"></div><div class="form-text" id="selectedProductInfo">Choisissez un produit dans les résultats.</div><div class="text-warning small mt-1" id="noMatch" hidden>Ce produit n'existe pas encore chez ce fournisseur. <button type="button" class="btn btn-link btn-sm p-0" id="addProductFromNoMatch">Ajouter un produit</button></div>@error('id_produit')<div class="text-danger small">{{ $message }}</div>@enderror</div>
          <div class="mb-3"><label class="form-label">Fournisseur (facultatif)</label><div class="input-group"><select class="form-select" name="id_fournisseur" id="supplySupplier"><option value="">Choisir un fournisseur (sans filtre)</option><option value="none">Aucun fournisseur</option>@foreach($fournisseurs as $f)<option value="{{ $f->id_fournisseur }}">{{ $f->nom_ste }}</option>@endforeach</select><button class="btn btn-outline-primary" type="button" id="quickSupplierOpen" title="Ajouter un fournisseur"><i class="bi bi-plus-lg"></i></button></div><div class="form-text">Le fournisseur doit correspondre au produit sélectionné.</div>@error('id_fournisseur')<div class="text-danger small">{{ $message }}</div>@enderror</div>
          <fieldset class="mb-4">
            <legend class="form-label">Type d'achat <span class="text-danger">*</span></legend>
            <div class="d-flex flex-wrap gap-2 supply-type-choice">
              <label class="btn btn-outline-secondary"><input type="radio" name="type_achat" value="normal" @checked(old('type_achat', $produitPreselectionne?->type_achat ?: 'normal') === 'normal') required> Normal</label>
              <label class="btn btn-outline-primary"><input type="radio" name="type_achat" value="facture" @checked(old('type_achat', $produitPreselectionne?->type_achat) === 'facture') required> Facturé</label>
            </div>
            @error('type_achat')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          </fieldset>          <div class="row g-3"><div class="col-md-5"><label class="form-label">Prix d'achat unitaire (MAD)</label><input class="form-control" name="prix_achat_unitaire" id="supplyBuy" type="number" step="0.01" min="0" value="{{ old('prix_achat_unitaire', $produitPreselectionne?->prix_unitaire) }}" required>@error('prix_achat_unitaire')<div class="text-danger small">{{ $message }}</div>@enderror</div><div class="col-md-5"><label class="form-label">Prix de vente unitaire (MAD)</label><input class="form-control" name="prix_vente_unitaire" id="supplySell" type="number" step="0.01" min="0" value="{{ old('prix_vente_unitaire', $produitPreselectionne?->prix_vente) }}" required>@error('prix_vente_unitaire')<div class="text-danger small">{{ $message }}</div>@enderror</div><div class="col-md-2"><label class="form-label">Quantité achetée</label><input class="form-control" name="quantite" id="supplyQty" type="number" min="1" step="1" value="{{ old('quantite', 1) }}" required>@error('quantite')<div class="text-danger small">{{ $message }}</div>@enderror</div></div>
          <section class="supply-summary mt-4" aria-label="Récapitulatif de l’approvisionnement">
            <div class="supply-summary-section">
              <h6 class="supply-summary-heading">Quantités</h6>
              <div class="supply-quantity-grid">
                <div class="supply-stock-card"><span class="supply-summary-label">Stock actuel</span><strong id="currentStock">—</strong><span>unités disponibles</span></div>
                <div class="supply-stock-card supply-stock-card-next"><span class="supply-summary-label">Stock après approvisionnement</span><strong id="newStock">—</strong><span id="stockIncrease">En attente de sélection</span></div>
              </div>
            </div>
            <div class="supply-summary-section">
              <h6 class="supply-summary-heading">Informations financières</h6>
              <div class="supply-financial-grid">
                <div class="supply-financial-card"><span>Coût total d’achat</span><strong id="buyTotal">0,00 MAD</strong></div>
                <div class="supply-financial-card"><span>Valeur de vente potentielle</span><strong id="sellTotal">0,00 MAD</strong></div>
                <div class="supply-financial-card"><span>Marge brute potentielle</span><strong id="marginTotal" class="supply-margin">0,00 MAD</strong></div>
                <div class="supply-financial-card"><span>Marge sur coût d’achat</span><strong id="marginPercent">—</strong></div>
              </div>
            </div>
            <div class="small text-muted">Estimation pour les unités approvisionnées uniquement.</div>
            <div class="small text-warning" id="priceWarning" role="status" hidden>Le prix de vente est inférieur au prix d’achat.</div>
          </section>
        </div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary" id="supplySubmit" disabled>Enregistrer l'approvisionnement</button></div>
      </form>
    </div></div>
  </div>

  <div class="modal fade supply-secondary-modal" id="quickProductModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><form id="quickProductForm">@csrf
    <div class="modal-header"><h5 class="modal-title">Ajouter un produit</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label">Désignation</label><input class="form-control" name="nom_produit" required maxlength="150"></div><div class="row g-3"><div class="col-md-6"><label class="form-label">Catégorie</label><select class="form-select" name="id_categorie"><option value="">Sans catégorie</option>@foreach(\App\Models\Categorie::orderBy('nom_categorie')->get() as $c)<option value="{{ $c->id_categorie }}">{{ $c->nom_categorie }}</option>@endforeach</select></div><div class="col-md-6"><label class="form-label">Fournisseur</label><select class="form-select" name="id_fournisseur" id="quickProductSupplier"><option value="">Aucun fournisseur</option>@foreach($fournisseurs as $f)<option value="{{ $f->id_fournisseur }}">{{ $f->nom_ste }}</option>@endforeach</select></div><div class="col-12"><fieldset><legend class="form-label">Type d'achat</legend><div class="d-flex gap-2 supply-type-choice"><label class="btn btn-outline-secondary"><input type="radio" name="type_achat" value="normal" required> Normal</label><label class="btn btn-outline-primary"><input type="radio" name="type_achat" value="facture" required> Facturé</label></div></fieldset></div><div class="col-md-6"><label class="form-label">Prix d'achat</label><input class="form-control" name="prix_unitaire" type="number" min="0" step="0.01" required></div><div class="col-md-6"><label class="form-label">Prix de vente</label><input class="form-control" name="prix_vente" type="number" min="0" step="0.01" required></div><div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div></div><div class="form-text mt-2">Le produit sera créé avec un stock nul. La quantité sera ajoutée après confirmation de l'approvisionnement.</div><div class="text-danger small" id="quickProductError"></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Créer le produit</button></div>
  </form></div></div></div>

  <div class="modal fade supply-secondary-modal" id="quickSupplierModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><form id="quickSupplierForm">@csrf<div class="modal-header"><h5 class="modal-title">Ajouter un fournisseur</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div><div class="modal-body"><label class="form-label">Nom de la société</label><input class="form-control mb-3" name="nom_ste" required maxlength="255"><label class="form-label">Téléphone</label><input class="form-control" name="telephone" maxlength="20"><div class="text-danger small mt-2" id="quickSupplierError"></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div></form></div></div></div>

  <script>
  (() => {
    const $ = id => document.getElementById(id);
    const form = $('supplyForm'), modalEl = $('approvisionnementModal'), search = $('supplySearch');
    const suggestions = $('supplySuggestions'), supplier = $('supplySupplier');
    let chosen = null, sourceProduct = null, timer = null, pendingModal = null, pendingProduct = null, selecting = false, refreshSearchOnReturn = false;
    const purchaseType = () => modalEl.querySelector('[name="type_achat"]:checked')?.value || 'normal';
    const modalElements = [modalEl, $('quickProductModal'), $('quickSupplierModal')];
    modalElements.forEach(element => {
      document.body.appendChild(element);
      element.addEventListener('show.bs.modal', () => document.body.classList.add('stock-modal-open'));
      element.addEventListener('hidden.bs.modal', () => setTimeout(() => {
        if (!document.querySelector('.supply-modal.show, .supply-secondary-modal.show')) document.body.classList.remove('stock-modal-open');
      }, 0));
    });
    document.body.appendChild(suggestions);

    function hideSuggestions() { suggestions.style.display = 'none'; suggestions.replaceChildren(); }
    function placeSuggestions() {
      if (!suggestions.childElementCount) return;
      const rect = search.getBoundingClientRect(), gap = 5;
      const below = window.innerHeight - rect.bottom - gap, above = rect.top - gap;
      const openAbove = below < 150 && above > below;
      const maxHeight = Math.max(100, Math.min(260, (openAbove ? above : below) - 8, window.innerHeight * .45));
      suggestions.style.left = Math.max(8, rect.left) + 'px';
      suggestions.style.width = Math.min(rect.width, window.innerWidth - 16) + 'px';
      suggestions.style.maxHeight = maxHeight + 'px';
      suggestions.style.top = openAbove ? 'auto' : (rect.bottom + gap) + 'px';
      suggestions.style.bottom = openAbove ? (window.innerHeight - rect.top + gap) + 'px' : 'auto';
      suggestions.style.display = 'block';
    }
    function choose(p) {
      chosen = p; sourceProduct = p; $('supplyProductId').value = p.id_produit;
      search.value = p.nom_produit + ' (#' + p.id_produit + ')';
      const category = typeof p.categorie === 'object' ? p.categorie?.nom_categorie : p.categorie;
      const vendor = typeof p.fournisseur === 'object' ? p.fournisseur?.nom_ste : p.fournisseur;
      const typeRadio = modalEl.querySelector('[name="type_achat"][value="' + (p.type_achat || 'normal') + '"]');
      if (typeRadio) typeRadio.checked = true;
      $('selectedProductInfo').textContent = '#' + p.id_produit + ' · ' + (category || 'Sans catégorie') + ' · ' + (vendor || 'Aucun fournisseur') + ' · Stock : ' + p.quantite_stock;
      $('currentStock').dataset.value = p.quantite_stock; $('currentStock').textContent = p.quantite_stock;
      selecting = true; supplier.value = p.id_fournisseur || 'none'; selecting = false;
      $('supplyBuy').value = Number(p.prix_unitaire || 0).toFixed(2);
      $('supplySell').value = Number(p.prix_vente || 0).toFixed(2);
      $('supplySubmit').disabled = false; $('noMatch').hidden = true; hideSuggestions(); calc();
    }
    function calc() {
      const q = Number($('supplyQty').value || 0), buy = Number($('supplyBuy').value || 0);
      const sell = Number($('supplySell').value || 0), stock = Number($('currentStock').dataset.value || 0);
      $('newStock').textContent = chosen ? stock + q : '—';
      $('stockIncrease').textContent = chosen ? '+' + q + (q === 1 ? ' unité ajoutée' : ' unités ajoutées') : 'En attente de sélection';
      $('buyTotal').textContent = (buy * q).toFixed(2) + ' MAD';
      $('sellTotal').textContent = (sell * q).toFixed(2) + ' MAD';
      const margin = (sell - buy) * q;
      $('marginTotal').textContent = margin.toFixed(2) + ' MAD';
      $('marginTotal').classList.toggle('is-positive', margin > 0);
      $('marginTotal').classList.toggle('is-negative', margin < 0);
      $('marginPercent').textContent = buy === 0 ? '—' : (((sell - buy) / buy) * 100).toFixed(2).replace('.', ',') + ' %';
      $('priceWarning').hidden = !(sell < buy);
    }
    async function find() {
      const q = search.value.trim().replace(/\s*\(#\d+\)$/, '');
      if (!q) { hideSuggestions(); $('noMatch').hidden = true; return; }
      const params = new URLSearchParams({ q }); if (supplier.value) params.set('fournisseur_id', supplier.value);
      params.set('type_achat', purchaseType());
      try {
        const response = await fetch('{{ route('api.stock.produits') }}?' + params, { headers: { Accept: 'application/json' } });
        const result = await response.json(); suggestions.replaceChildren();
        result.data.forEach(p => {
          const option = document.createElement('button'); option.type = 'button'; option.className = 'list-group-item list-group-item-action'; option.setAttribute('role', 'option');
          const title = document.createElement('b'); title.textContent = p.nom_produit + ' #' + p.id_produit;
          const details = document.createElement('div'); details.className = 'small text-muted mt-1';
          details.textContent = (p.reference || 'Sans référence') + ' · ' + (p.categorie || 'Sans catégorie') + ' · ' + (p.fournisseur || 'Aucun fournisseur') + ' · Achat ' + Number(p.prix_unitaire).toFixed(2) + ' MAD · Vente ' + Number(p.prix_vente).toFixed(2) + ' MAD · Stock ' + p.quantite_stock;
          option.append(title, details); option.addEventListener('click', () => choose(p)); suggestions.append(option);
        });
        if (result.data.length) placeSuggestions(); else hideSuggestions();
        $('noMatch').hidden = !(result.data.length === 0 && (Boolean(supplier.value) || Boolean(sourceProduct)));
      } catch (error) { hideSuggestions(); }
    }
    search.addEventListener('input', () => {
      clearTimeout(timer); chosen = null; sourceProduct = null; $('supplyProductId').value = ''; $('supplySubmit').disabled = true;
      timer = setTimeout(find, 220);
    });
    search.addEventListener('focus', () => { if (search.value.trim()) find(); });
    supplier.addEventListener('change', () => {
      if (selecting) return;
      if (chosen) { sourceProduct = chosen; search.value = chosen.nom_produit; chosen = null; $('supplyProductId').value = ''; $('supplySubmit').disabled = true; find(); }
      else if (search.value.trim()) find();
    });
    modalEl.querySelectorAll('[name="type_achat"]').forEach(radio => radio.addEventListener('change', () => {
      if (chosen && chosen.type_achat !== radio.value) {
        sourceProduct = chosen; chosen = null; $('supplyProductId').value = ''; $('supplySubmit').disabled = true;
        search.value = sourceProduct.nom_produit;
      }
      if (search.value.trim()) find(); else calc();
    }));
    ['supplyBuy', 'supplySell', 'supplyQty'].forEach(id => $(id).addEventListener('input', calc));
    const stockModal = bootstrap.Modal.getOrCreateInstance(modalEl);
    function openQuick(id) { pendingModal = id; hideSuggestions(); stockModal.hide(); }
    function returnStock() { pendingModal = null; stockModal.show(); }
    modalEl.addEventListener('hidden.bs.modal', () => { if (pendingModal) bootstrap.Modal.getOrCreateInstance($(pendingModal)).show(); hideSuggestions(); });
    modalEl.addEventListener('shown.bs.modal', () => {
      search.focus({ preventScroll: true });
      if (refreshSearchOnReturn && search.value.trim()) { refreshSearchOnReturn = false; find(); }
    });
    ['quickProductModal', 'quickSupplierModal'].forEach(id => $(id).addEventListener('hidden.bs.modal', () => {
      if (pendingProduct) { choose(pendingProduct); pendingProduct = null; }
      returnStock();
    }));
    window.addEventListener('resize', placeSuggestions); window.addEventListener('scroll', placeSuggestions, true);
    $('quickProductOpen').addEventListener('click', () => {
      const f = $('quickProductForm');
      f.nom_produit.value = sourceProduct?.nom_produit || chosen?.nom_produit || search.value.trim().replace(/\s*\(#\d+\)$/, '');
      f.id_categorie.value = sourceProduct?.id_categorie || ''; f.id_fournisseur.value = supplier.value === 'none' ? '' : supplier.value;
      f.prix_unitaire.value = $('supplyBuy').value; f.prix_vente.value = $('supplySell').value; f.description.value = sourceProduct?.description || '';
      const typeRadio = f.querySelector('[name="type_achat"][value="' + purchaseType() + '"]'); if (typeRadio) typeRadio.checked = true;
      openQuick('quickProductModal');
    });
    $('addProductFromNoMatch').addEventListener('click', () => $('quickProductOpen').click());
    $('quickProductForm').addEventListener('submit', async e => {
      e.preventDefault(); const submit = e.submitter; submit.disabled = true;
      try {
        const response = await fetch('{{ route('stock.produits.quick-store') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': form.querySelector('[name=_token]').value, Accept: 'application/json' }, body: new FormData(e.currentTarget) });
        const result = await response.json();
        if (!response.ok) { $('quickProductError').textContent = Object.values(result.errors || {}).flat().join(' '); submit.disabled = false; return; }
        pendingProduct = result; bootstrap.Modal.getInstance($('quickProductModal')).hide();
      } catch (error) { $('quickProductError').textContent = 'Une erreur réseau empêche la création du produit.'; submit.disabled = false; }
    });
    $('quickSupplierOpen').addEventListener('click', () => openQuick('quickSupplierModal'));
    $('quickSupplierForm').addEventListener('submit', async e => {
      e.preventDefault(); const submit = e.submitter; submit.disabled = true;
      try {
        const response = await fetch('{{ route('fournisseurs.quick-store') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': form.querySelector('[name=_token]').value, Accept: 'application/json' }, body: new FormData(e.currentTarget) });
        const result = await response.json();
        if (!response.ok) { $('quickSupplierError').textContent = Object.values(result.errors || {}).flat().join(' '); submit.disabled = false; return; }
        document.querySelectorAll('#supplySupplier,#quickProductSupplier').forEach(select => {
          if (!Array.from(select.options).some(option => option.value == result.id)) select.add(new Option(result.nom_ste, result.id));
        });
        supplier.value = result.id; supplier.dispatchEvent(new Event('change', { bubbles: true })); refreshSearchOnReturn = true;
        bootstrap.Modal.getInstance($('quickSupplierModal')).hide();
      } catch (error) { $('quickSupplierError').textContent = 'Une erreur réseau empêche la création du fournisseur.'; submit.disabled = false; }
    });
    form.addEventListener('submit', e => { if (!chosen || !$('supplyProductId').value) { e.preventDefault(); return; } $('supplySubmit').disabled = true; });
    modalEl.addEventListener('show.bs.modal', () => {
      if (!chosen) {
        const pid = {{ $produitPreselectionne?->id_produit ?? 'null' }}, fid = @json($idFournisseurPreselectionne);
        if (pid) { const p = @json($produitPreselectionne); if (p) choose(p); }
        if (fid !== null && fid !== '') supplier.value = String(fid);
        const oldBuy = @json(old('prix_achat_unitaire')), oldSell = @json(old('prix_vente_unitaire')), oldQty = @json(old('quantite'));
        if (oldBuy !== null) $('supplyBuy').value = oldBuy; if (oldSell !== null) $('supplySell').value = oldSell; if (oldQty !== null) $('supplyQty').value = oldQty; calc();
      }
    });
    @if(request('approvisionnement') || $errors->any())document.addEventListener('DOMContentLoaded', () => stockModal.show());@endif
  })();
  </script>
@endsection
