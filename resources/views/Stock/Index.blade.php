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
              <td colspan="11" class="text-center text-muted py-5">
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

  <div class="modal fade" id="approvisionnementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
      <form method="POST" action="{{ route('stock.approvisionnements.store') }}" id="supplyForm">@csrf
        <input type="hidden" name="id_produit" id="supplyProductId" value="{{ old('id_produit') }}"><input type="hidden" name="cle_soumission" value="{{ $cleSoumission }}">
        <div class="modal-header"><div><h5 class="modal-title">Nouvel approvisionnement</h5><div class="small text-muted">Sélectionnez un enregistrement produit précis.</div></div><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <div class="mb-3"><label class="form-label">Produit</label><div class="input-group"><input class="form-control" id="supplySearch" placeholder="Rechercher un produit..." autocomplete="off"><button type="button" class="btn btn-outline-primary" id="quickProductOpen" title="Ajouter un produit"><i class="bi bi-plus-lg"></i></button></div><div id="supplySuggestions" class="list-group mt-1" style="max-height:230px;overflow:auto;position:relative;z-index:5"></div><div class="form-text" id="selectedProductInfo">Choisissez un produit dans les résultats.</div><div class="text-warning small mt-1" id="noMatch" hidden>Ce produit n'existe pas encore chez ce fournisseur. <button type="button" class="btn btn-link btn-sm p-0" id="addProductFromNoMatch">Ajouter un produit</button></div>@error('id_produit')<div class="text-danger small">{{ $message }}</div>@enderror</div>
          <div class="mb-3"><label class="form-label">Fournisseur (facultatif)</label><div class="input-group"><select class="form-select" name="id_fournisseur" id="supplySupplier"><option value="">Choisir un fournisseur (sans filtre)</option><option value="none">Aucun fournisseur</option>@foreach($fournisseurs as $f)<option value="{{ $f->id_fournisseur }}">{{ $f->nom_ste }}</option>@endforeach</select><button class="btn btn-outline-primary" type="button" id="quickSupplierOpen" title="Ajouter un fournisseur"><i class="bi bi-plus-lg"></i></button></div><div class="form-text">Le fournisseur doit correspondre au produit sélectionné.</div>@error('id_fournisseur')<div class="text-danger small">{{ $message }}</div>@enderror</div>
          <div class="row g-3"><div class="col-md-4"><label class="form-label">Prix d'achat unitaire (MAD)</label><input class="form-control" name="prix_achat_unitaire" id="supplyBuy" type="number" step="0.01" min="0" value="{{ old('prix_achat_unitaire', $produitPreselectionne?->prix_unitaire) }}" required>@error('prix_achat_unitaire')<div class="text-danger small">{{ $message }}</div>@enderror</div><div class="col-md-4"><label class="form-label">Prix de vente unitaire (MAD)</label><input class="form-control" name="prix_vente_unitaire" id="supplySell" type="number" step="0.01" min="0" value="{{ old('prix_vente_unitaire', $produitPreselectionne?->prix_vente) }}" required>@error('prix_vente_unitaire')<div class="text-danger small">{{ $message }}</div>@enderror</div><div class="col-md-4"><label class="form-label">Quantité achetée</label><input class="form-control" name="quantite" id="supplyQty" type="number" min="1" step="1" value="{{ old('quantite', 1) }}" required>@error('quantite')<div class="text-danger small">{{ $message }}</div>@enderror</div></div>
          <div class="alert alert-light border mt-3 mb-0"><div class="d-flex flex-wrap justify-content-between gap-3"><span>Stock actuel : <b id="currentStock">—</b></span><span>Après : <b id="newStock">—</b></span><span>Coût : <b id="buyTotal">0,00 MAD</b></span><span>Vente potentielle : <b id="sellTotal">0,00 MAD</b></span><span>Marge estimée : <b id="marginTotal">0,00 MAD</b></span></div><div class="small text-muted mt-2">Estimation pour les unités approvisionnées uniquement.</div><div class="small text-warning" id="priceWarning" hidden>Le prix de vente est inférieur au prix d'achat.</div></div>
        </div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary" id="supplySubmit" disabled>Enregistrer l'approvisionnement</button></div>
      </form>
    </div></div>
  </div>

  <div class="modal fade" id="quickProductModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><form id="quickProductForm">@csrf
    <div class="modal-header"><h5 class="modal-title">Ajouter un produit</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label">Désignation</label><input class="form-control" name="nom_produit" required maxlength="150"></div><div class="row g-3"><div class="col-md-6"><label class="form-label">Catégorie</label><select class="form-select" name="id_categorie"><option value="">Sans catégorie</option>@foreach(\App\Models\Categorie::orderBy('nom_categorie')->get() as $c)<option value="{{ $c->id_categorie }}">{{ $c->nom_categorie }}</option>@endforeach</select></div><div class="col-md-6"><label class="form-label">Fournisseur</label><select class="form-select" name="id_fournisseur" id="quickProductSupplier"><option value="">Aucun fournisseur</option>@foreach($fournisseurs as $f)<option value="{{ $f->id_fournisseur }}">{{ $f->nom_ste }}</option>@endforeach</select></div><div class="col-md-6"><label class="form-label">Prix d'achat</label><input class="form-control" name="prix_unitaire" type="number" min="0" step="0.01" required></div><div class="col-md-6"><label class="form-label">Prix de vente</label><input class="form-control" name="prix_vente" type="number" min="0" step="0.01" required></div><div class="col-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div></div><div class="form-text mt-2">Le produit sera créé avec un stock nul. La quantité sera ajoutée après confirmation de l'approvisionnement.</div><div class="text-danger small" id="quickProductError"></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Créer le produit</button></div>
  </form></div></div></div>

  <div class="modal fade" id="quickSupplierModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="quickSupplierForm">@csrf<div class="modal-header"><h5 class="modal-title">Ajouter un fournisseur</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><label class="form-label">Nom de la société</label><input class="form-control mb-3" name="nom_ste" required maxlength="255"><label class="form-label">Téléphone</label><input class="form-control" name="telephone" maxlength="20"><div class="text-danger small mt-2" id="quickSupplierError"></div></div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button type="submit" class="btn btn-primary">Enregistrer</button></div></form></div></div></div>

  <script>
  (()=>{const $=id=>document.getElementById(id), form=$('supplyForm'), search=$('supplySearch'), suggestions=$('supplySuggestions'), supplier=$('supplySupplier');let chosen=null,sourceProduct=null,timer=null,openingModal=null,selecting=false;
  function choose(p){chosen=p;sourceProduct=p;$('supplyProductId').value=p.id_produit;search.value=p.nom_produit+' (#'+p.id_produit+')';let category=typeof p.categorie==='object'?p.categorie?.nom_categorie:p.categorie;let vendor=typeof p.fournisseur==='object'?p.fournisseur?.nom_ste:p.fournisseur;$('selectedProductInfo').textContent=`#${p.id_produit} • ${category||'Sans catégorie'} • ${vendor||'Aucun fournisseur'} • Stock : ${p.quantite_stock}`;$('currentStock').dataset.value=p.quantite_stock;$('currentStock').textContent=p.quantite_stock;selecting=true;supplier.value=p.id_fournisseur||'none';selecting=false;$('supplyBuy').value=Number(p.prix_unitaire||0).toFixed(2);$('supplySell').value=Number(p.prix_vente||0).toFixed(2);$('supplySubmit').disabled=false;$('noMatch').hidden=true;calc();}
  function calc(){let q=Number($('supplyQty').value||0),b=Number($('supplyBuy').value||0),s=Number($('supplySell').value||0),stock=Number($('currentStock').dataset.value||0);$('newStock').textContent=chosen?stock+q:'—';$('buyTotal').textContent=(b*q).toFixed(2)+' MAD';$('sellTotal').textContent=(s*q).toFixed(2)+' MAD';$('marginTotal').textContent=((s-b)*q).toFixed(2)+' MAD';$('priceWarning').hidden=!(s<b);}
  async function find(){let q=search.value.trim().replace(/\s*\(#\d+\)$/,'');if(q.length<1){suggestions.innerHTML='';return}let params=new URLSearchParams({q});if(supplier.value)params.set('fournisseur_id',supplier.value);let r=await fetch('{{ route('api.stock.produits') }}?'+params,{headers:{Accept:'application/json'}}),j=await r.json();suggestions.innerHTML='';j.data.forEach(p=>{let a=document.createElement('button');a.type='button';a.className='list-group-item list-group-item-action';let title=document.createElement('b');title.textContent=`${p.nom_produit} #${p.id_produit}`;let details=document.createElement('div');details.className='small text-muted';details.textContent=`${p.reference||'Sans référence'} · ${p.categorie||'Sans catégorie'} · ${p.fournisseur||'Aucun fournisseur'} · Achat ${Number(p.prix_unitaire).toFixed(2)} MAD · Vente ${Number(p.prix_vente).toFixed(2)} MAD · Stock ${p.quantite_stock}`;a.append(title,details);a.onclick=()=>choose(p);suggestions.append(a)});$('noMatch').hidden=!(supplier.value&&j.data.length===0);}
  search.addEventListener('input',()=>{clearTimeout(timer);chosen=null;sourceProduct=null;$('supplyProductId').value='';$('supplySubmit').disabled=true;timer=setTimeout(find,220)});supplier.addEventListener('change',()=>{if(selecting)return;if(chosen){sourceProduct=chosen;search.value=chosen.nom_produit;chosen=null;$('supplyProductId').value='';$('supplySubmit').disabled=true;find()}else if(search.value.trim())find()});['supplyBuy','supplySell','supplyQty'].forEach(id=>$(id).addEventListener('input',calc));
  const stockModal=bootstrap.Modal.getOrCreateInstance($('approvisionnementModal'));function openQuick(id){openingModal=id;stockModal.hide();setTimeout(()=>bootstrap.Modal.getOrCreateInstance($(id)).show(),350)}function returnStock(){setTimeout(()=>stockModal.show(),350)}
  $('quickProductOpen').onclick=()=>{let f=$('quickProductForm');f.nom_produit.value=sourceProduct?.nom_produit||chosen?.nom_produit||search.value.trim().replace(/\s*\(#\d+\)$/,'');f.id_categorie.value=sourceProduct?.id_categorie||'';f.id_fournisseur.value=supplier.value==='none'?'':supplier.value;f.prix_unitaire.value=$('supplyBuy').value;f.prix_vente.value=$('supplySell').value;f.description.value=sourceProduct?.description||'';openQuick('quickProductModal')};$('addProductFromNoMatch').onclick=()=>$('quickProductOpen').click();
  $('quickProductForm').onsubmit=async e=>{e.preventDefault();let r=await fetch('{{ route('stock.produits.quick-store') }}',{method:'POST',headers:{'X-CSRF-TOKEN':form.querySelector('[name=_token]').value,Accept:'application/json'},body:new FormData(e.target)}),j=await r.json();if(!r.ok){$('quickProductError').textContent=Object.values(j.errors||{}).flat().join(' ');return}bootstrap.Modal.getInstance($('quickProductModal')).hide();choose(j);returnStock()};
  $('quickSupplierOpen').onclick=()=>openQuick('quickSupplierModal');$('quickSupplierForm').onsubmit=async e=>{e.preventDefault();let r=await fetch('{{ route('fournisseurs.quick-store') }}',{method:'POST',headers:{'X-CSRF-TOKEN':form.querySelector('[name=_token]').value,Accept:'application/json'},body:new FormData(e.target)}),j=await r.json();if(!r.ok){$('quickSupplierError').textContent=Object.values(j.errors||{}).flat().join(' ');return}document.querySelectorAll('#supplySupplier,#quickProductSupplier').forEach(sel=>{let o=new Option(j.nom_ste,j.id);sel.add(o)});supplier.value=j.id;bootstrap.Modal.getInstance($('quickSupplierModal')).hide();returnStock();if(search.value.trim())find()};
  form.onsubmit=()=>{if(!chosen||!$('supplyProductId').value)return false;$('supplySubmit').disabled=true;return true};$('approvisionnementModal').addEventListener('show.bs.modal',()=>{if(!chosen){let pid={{ $produitPreselectionne?->id_produit ?? 'null' }};let fid=@json($idFournisseurPreselectionne);if(pid){let p=@json($produitPreselectionne);if(p)choose(p)}if(fid!==null&&fid!=='')supplier.value=String(fid);let oldBuy=@json(old('prix_achat_unitaire'));let oldSell=@json(old('prix_vente_unitaire'));let oldQty=@json(old('quantite'));if(oldBuy!==null)$('supplyBuy').value=oldBuy;if(oldSell!==null)$('supplySell').value=oldSell;if(oldQty!==null)$('supplyQty').value=oldQty;calc()}});@if(request('approvisionnement') || $errors->any())document.addEventListener('DOMContentLoaded',()=>stockModal.show());@endif
  })();
  </script>
@endsection
