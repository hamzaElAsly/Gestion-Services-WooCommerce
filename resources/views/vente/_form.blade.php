@php
    $isEdit = isset($vente) && $vente;
    $formAction = $isEdit ? route('vente.update', $vente) : route('vente.store');
    $initialLines = old('produits', $lignesInitiales ?? []);
    $initialTax = old('taux_tva', $isEdit ? $vente->taux_tva : '0.00');
    $initialCharges = old('charges', $isEdit ? $vente->charges : '0.00');
@endphp

<div class="page-header"><div><h1>{{ $isEdit ? 'Modifier la vente' : 'Nouvelle vente' }}</h1><nav aria-label="breadcrumb"><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="{{ route('vente.index') }}" class="text-muted">Ventes</a></li><li class="breadcrumb-item active text-muted">{{ $isEdit ? 'Modification' : 'Nouvelle' }}</li></ol></nav></div></div>
@if($errors->any())<div class="alert alert-danger"><strong>Vérifiez les informations de la vente.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<form method="POST" action="{{ $formAction }}" id="saleForm">
    @csrf @if($isEdit) @method('PUT') @endif
    <div class="row g-3 sale-form-sections">
        <div class="col-12">
            <div class="card"><div class="card-header"><i class="bi bi-person-vcard me-2 text-primary"></i>Informations de la vente</div><div class="card-body row g-3">
                <div class="col-12 col-md-6"><label class="form-label" for="saleClient">Nom du client</label><input id="saleClient" name="nom_client" maxlength="150" class="form-control @error('nom_client') is-invalid @enderror" value="{{ old('nom_client', $isEdit ? $vente->nom_client : '') }}">@error('nom_client')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-12 col-md-3"><label class="form-label" for="saleCharges">Charges HT</label><div class="input-group"><input id="saleCharges" name="charges" type="number" min="0" step="0.01" class="form-control @error('charges') is-invalid @enderror" value="{{ $initialCharges }}"><span class="input-group-text">MAD</span></div>@error('charges')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                <div class="col-12 col-md-3"><label class="form-label" for="saleTax">TVA (%)</label><div class="input-group"><input id="saleTax" name="taux_tva" type="number" min="0" max="100" step="0.01" required class="form-control @error('taux_tva') is-invalid @enderror" value="{{ $initialTax }}"><span class="input-group-text">%</span></div>@error('taux_tva')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                <div class="col-12 small text-muted">{{ $isEdit ? 'Référence : #' . str_pad($vente->id_vente, 6, '0', STR_PAD_LEFT) . ' · Créée le ' . $vente->created_at->format('d/m/Y H:i') : 'La référence et la date seront attribuées à l’enregistrement.' }}</div>
            </div></div>
        </div>

        <div class="col-12">
            <div class="card sale-products-card"><div class="card-header d-flex justify-content-between align-items-center gap-3"><span><i class="bi bi-basket me-2 text-primary"></i>Produits vendus</span><button type="button" class="btn btn-sm btn-outline-primary flex-shrink-0" id="addSaleLine"><i class="bi bi-plus-lg me-1"></i>Ajouter une ligne</button></div>
                <fieldset class="sale-type-filter px-3 pt-3"><legend class="form-label mb-2">Filtrer le catalogue</legend><div class="btn-group flex-wrap" role="group" aria-label="Filtrer par type d'achat"><input class="btn-check" type="radio" name="sale_type_filter" id="saleTypeAll" value="" checked><label class="btn btn-outline-secondary" for="saleTypeAll">Tous</label><input class="btn-check" type="radio" name="sale_type_filter" id="saleTypeNormal" value="normal"><label class="btn btn-outline-secondary" for="saleTypeNormal">Normal</label><input class="btn-check" type="radio" name="sale_type_filter" id="saleTypeFacture" value="facture"><label class="btn btn-outline-primary" for="saleTypeFacture">Facturé</label></div></fieldset>
                <div class="sale-lines-wrap"><table class="table align-middle mb-0 sale-lines-table"><colgroup><col style="width:45%"><col style="width:12%"><col style="width:17%"><col style="width:15%"><col style="width:11%"></colgroup><thead><tr><th>Produit / Désignation</th><th>Quantité</th><th>Prix unitaire HT</th><th class="text-end">Total HT</th><th class="text-center">Action</th></tr></thead><tbody id="saleLines"></tbody></table></div>
                <div id="emptySaleLines" class="text-center text-muted py-5"><i class="bi bi-cart3 fs-2 d-block mb-2"></i>Ajoutez un produit du stock ou saisissez une désignation libre.</div>
                <div id="saleProductsActions" class="sale-products-actions"></div>
            </div>
            @error('produits')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
            <div class="card"><div class="card-header"><i class="bi bi-calculator me-2 text-primary"></i>Récapitulatif</div><div class="card-body sale-summary-body">
                <div class="sale-summary-grid"><div class="sale-summary-item"><span class="text-muted">Sous-total des produits</span><strong id="sumLines">0.00 MAD</strong></div><div class="sale-summary-item"><span class="text-muted">Charges HT</span><strong id="sumCharges">0.00 MAD</strong></div><div class="sale-summary-item"><span class="text-muted">Montant HT</span><strong id="sumHt">0.00 MAD</strong></div><div class="sale-summary-item"><span class="text-muted">TVA (<span id="sumRate">0.00</span> %)</span><strong id="sumVat">0.00 MAD</strong></div><div class="sale-summary-item sale-grand-total"><span>Total TTC</span><strong id="sumTtc">0.00 MAD</strong></div></div>
                <div class="sale-form-actions"><a href="{{ $isEdit ? route('vente.show', $vente) : route('vente.index') }}" class="btn btn-light">Annuler</a><button class="btn btn-primary" id="submitSale"><i class="bi bi-check-lg me-1"></i>{{ $isEdit ? 'Enregistrer les modifications' : 'Enregistrer la vente' }}</button></div>
            </div></div>
        </div>
    </div>
</form>

<style>
.sale-form-sections { overflow:visible; }
.sale-products-card { overflow:visible; }
.sale-lines-wrap { overflow:visible; }
.sale-lines-table { width:100%; table-layout:fixed; }
.sale-lines-table th,.sale-lines-table td { min-width:0; overflow:visible; }
.sale-lines-table th { white-space:normal; }
.sale-lines-table .sale-name { min-width:0; min-height:44px; font-size:14px; }
.sale-lines-table .sale-quantity,.sale-lines-table .sale-price { min-width:0; width:100%; padding-left:.5rem; padding-right:.5rem; }
.sale-line-heading,.sale-field-label,.sale-total-label { display:none; }
.sale-products-actions { display:none; }
.sale-autocomplete { position: relative; }
.sale-suggestions { position:fixed; z-index:1150; max-height:300px; overflow-y:auto; overflow-x:hidden; background:#fff; border:1px solid #e2e8f0; border-radius:.65rem; box-shadow:0 12px 30px rgba(15,23,42,.18); }
.sale-suggestion { display:block; width:100%; padding:.65rem .75rem; border:0; background:transparent; text-align:left; }
.sale-suggestion:hover,.sale-suggestion:focus { background:var(--bs-tertiary-bg,#f1f5f9); }
.sale-suggestion small { display:block; color:var(--bs-secondary-color,#6c757d); }
.sale-summary-grid { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:1rem; align-items:center; }
.sale-summary-item { display:flex; flex-direction:column; gap:.25rem; min-width:0; }
.sale-summary-item strong { white-space:nowrap; font-variant-numeric:tabular-nums; }
.sale-grand-total { border-left:1px solid #e2e8f0; padding-left:1rem; color:var(--primary); }
.sale-grand-total strong { color:var(--primary); font-size:1.25rem; }
.sale-form-actions { display:flex; justify-content:flex-end; gap:.65rem; margin-top:1.25rem; padding-top:1rem; border-top:1px solid #f1f5f9; }
@media(max-width:767.98px) {
    .sale-form-sections,.sale-products-card,.sale-lines-wrap { width:100%; min-width:0; box-sizing:border-box; }
    .sale-summary-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:.75rem 1rem; }
    .sale-grand-total { border-left:0; padding-left:0; }
    .sale-lines-table { display:block; width:100%; min-width:0; }
    .sale-lines-table thead { display:none; }
    .sale-lines-table tbody { display:grid; gap:.75rem; width:100%; }
    .sale-lines-table tbody tr { position:relative; display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:.7rem; width:100%; min-width:0; margin:0; padding:3.25rem .75rem .8rem; box-sizing:border-box; border:1px solid #e2e8f0; border-radius:12px; background:#fff; box-shadow:0 2px 8px rgba(15,23,42,.05); }
    .sale-lines-table tbody td { display:block; min-width:0; width:100%; padding:0; border:0; overflow:visible; box-sizing:border-box; font-size:.875rem; }
    .sale-lines-table tbody td:first-child { grid-column:1/-1; }
    .sale-line-heading { position:absolute; top:.9rem; left:.8rem; right:3.5rem; font-weight:700; color:#334155; }
    .sale-field-label { display:block; margin:0 0 .3rem; font-size:.78rem; font-weight:600; color:#64748b; }
    .sale-lines-table .sale-autocomplete { display:block; width:100%; min-width:0; }
    .sale-lines-table .sale-name { display:block; width:100%; min-width:0; min-height:46px; padding:.65rem .75rem; font-size:16px; line-height:1.25; box-sizing:border-box; }
    .sale-lines-table .sale-stock { display:block; min-width:0; margin-top:.35rem; white-space:normal; overflow-wrap:anywhere; font-size:.78rem; }
    .sale-lines-table .sale-quantity,.sale-lines-table .sale-price { display:block; width:100%; min-width:0; min-height:44px; padding:.5rem .55rem; font-size:16px; box-sizing:border-box; }
    .sale-lines-table .sale-subtotal-cell { grid-column:1/-1; display:flex!important; justify-content:space-between; align-items:center; gap:.5rem; padding-top:.65rem!important; border-top:1px solid #f1f5f9!important; text-align:left!important; white-space:nowrap; }
    .sale-total-label { display:inline; color:#64748b; font-weight:600; }
    .sale-lines-table .sale-subtotal { color:#1e293b; font-size:1rem; }
    .sale-lines-table .sale-actions { position:absolute; top:.55rem; right:.55rem; width:auto; }
    .sale-lines-table .remove-sale-line { display:flex; align-items:center; justify-content:center; width:38px; height:38px; padding:0; }
    .sale-products-card > .card-header { min-height:58px; }
    .sale-products-card > .card-header #addSaleLine { display:none; }
    .sale-products-actions { display:block; padding:.75rem; }
    .sale-products-actions #addSaleLine { display:block; width:100%; min-height:44px; }
    .sale-suggestion { min-height:48px; padding:.75rem; }
    .sale-form-actions { display:grid; grid-template-columns:1fr; }
    .sale-form-actions .btn { width:100%; min-height:44px; }
    .sale-summary-body { padding:1rem; }
}
</style>
@push('scripts')
<script>
(() => {
    const searchUrl = @json(route('api.vente.produits'));
    const initialLines = @json($initialLines);
    const validationErrors = @json($errors->toArray());
    const tbody = document.getElementById('saleLines');
    const addButton = document.getElementById('addSaleLine');
    const addButtonHome = addButton.parentElement;
    const mobileActions = document.getElementById('saleProductsActions');
    let nextIndex = 0;
    const cents = value => Math.round((Number.parseFloat(value) || 0) * 100);
    const purchaseTypeFilter = () => document.querySelector('[name="sale_type_filter"]:checked')?.value || '';
    const money = value => `${(value / 100).toFixed(2)} MAD`;

    function addLine(initial = {}) {
        const index = nextIndex++;
        const row = document.createElement('tr');
        row.innerHTML = `<td><div class="sale-line-heading">Produit <span class="sale-line-number"></span></div><div class="sale-autocomplete"><input type="text" class="form-control sale-name" name="produits[${index}][nom_produit_libre]" maxlength="255" placeholder="Rechercher ou saisir un produit..." autocomplete="off" required><input type="hidden" class="sale-id" name="produits[${index}][id_produit]"><input type="hidden" class="sale-detail-id" name="produits[${index}][id_detail]"><input type="hidden" class="sale-type" name="produits[${index}][type_ligne]" value="libre"><div class="sale-suggestions" hidden role="listbox"></div><div class="form-text sale-stock text-muted" aria-live="polite"></div></div><div class="invalid-feedback sale-name-error">Saisissez une désignation de produit.</div></td>
            <td><label class="sale-field-label" for="saleQuantity${index}">Quantité</label><input id="saleQuantity${index}" type="number" name="produits[${index}][quantite]" class="form-control sale-quantity" min="1" step="1" value="${initial.quantite || 1}" required><div class="invalid-feedback">Quantité supérieure au stock disponible.</div></td>
            <td><label class="sale-field-label" for="salePrice${index}">Prix unitaire HT</label><input id="salePrice${index}" type="number" name="produits[${index}][prix_unitaire]" class="form-control sale-price" min="0" step="0.01" value="${initial.prix_unitaire ?? ''}" required></td>
            <td class="sale-subtotal-cell text-end fw-semibold"><span class="sale-total-label">Total HT</span><strong class="sale-subtotal">0.00 MAD</strong></td><td class="sale-actions text-center"><button type="button" class="btn btn-sm btn-light text-danger remove-sale-line" title="Supprimer la ligne" aria-label="Supprimer la ligne"><i class="bi bi-trash"></i></button></td>`;
        const input = row.querySelector('.sale-name');
        const suggestions = row.querySelector('.sale-suggestions');
        const idInput = row.querySelector('.sale-id');
        const suggestionHome = suggestions.parentElement;
        let timer, requestNumber = 0;
        function positionSuggestions() {
            if (suggestions.hidden || suggestions.parentElement !== document.body) return;
            const rect = input.getBoundingClientRect();
            const gap = 6;
            const below = window.innerHeight - rect.bottom - gap;
            const above = rect.top - gap;
            const openUp = below < Math.min(220, above) && above > below;
            const maxHeight = Math.max(100, Math.min(300, (openUp ? above : below) - 8));
            const width = Math.min(rect.width, window.innerWidth - 16);
            const left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
            suggestions.style.left = `${left}px`;
            suggestions.style.width = `${width}px`;
            suggestions.style.maxHeight = `${maxHeight}px`;
            suggestions.style.top = openUp ? `${Math.max(8, rect.top - maxHeight - gap)}px` : `${rect.bottom + gap}px`;
        }
        function showSuggestions() {
            if (suggestions.parentElement !== document.body) document.body.append(suggestions);
            suggestions.hidden = false;
            positionSuggestions();
        }
        function hideSuggestions() {
            suggestions.hidden = true;
            suggestions.style.left = suggestions.style.top = suggestions.style.width = suggestions.style.maxHeight = '';
            if (suggestions.parentElement === document.body) suggestionHome.append(suggestions);
        }
        const inlineError = (field, key) => {
            const messages = validationErrors[`produits.${index}.${key}`];
            if (!messages?.length) return;
            const target = row.querySelector(field);
            target.classList.add('is-invalid');
            const message = document.createElement('div');
            message.className = 'invalid-feedback d-block';
            message.textContent = messages[0];
            target.insertAdjacentElement('afterend', message);
        };
        inlineError('.sale-name', 'nom_produit_libre');
        inlineError('.sale-name', 'id_produit');
        inlineError('.sale-quantity', 'quantite');
        inlineError('.sale-price', 'prix_unitaire');
        input.addEventListener('input', () => input.classList.remove('is-invalid'));
        row.querySelector('.sale-quantity').addEventListener('input', () => row.querySelector('.sale-quantity').classList.remove('is-invalid'));
        row.querySelector('.sale-price').addEventListener('input', () => row.querySelector('.sale-price').classList.remove('is-invalid'));

        function resetSelection() {
            idInput.value = '';
            row.querySelector('.sale-detail-id').value = '';
            row.querySelector('.sale-type').value = 'libre';
            row.querySelector('.sale-stock').textContent = 'Produit libre';
            row.querySelector('.sale-quantity').removeAttribute('max');
            row.dataset.stock = '';
        }
        function choose(product) {
            row.querySelector('.sale-detail-id').value = '';
            input.value = product.nom_produit;
            idInput.value = product.id_produit;
            row.querySelector('.sale-type').value = 'stock';
            row.querySelector('.sale-price').value = Number(product.prix_vente).toFixed(2);
            row.querySelector('.sale-stock').textContent = `Produit #${product.id_produit} · ${product.fournisseur || 'Aucun fournisseur'} · Stock disponible : ${product.quantite_stock}`;
            row.querySelector('.sale-quantity').max = product.quantite_stock;
            row.dataset.stock = product.quantite_stock;
            hideSuggestions();
            recalculate();
        }
        input.addEventListener('input', () => {
            const current = ++requestNumber;
            resetSelection();
            const term = input.value.trim();
            suggestions.replaceChildren();
            if (!term) { hideSuggestions(); recalculate(); return; }
            showSuggestions();
            suggestions.innerHTML = '<div class="p-2 small text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Recherche...</div>';
            clearTimeout(timer);
            timer = setTimeout(async () => {
                try {
                    const response = await fetch(`${searchUrl}?q=${encodeURIComponent(term)}&type_achat=${encodeURIComponent(purchaseTypeFilter())}`, { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) throw new Error('Recherche indisponible');
                    const result = await response.json();
                    if (current !== requestNumber) return;
                    suggestions.replaceChildren();
                    if (!result.data.length) {
                        const empty = document.createElement('div'); empty.className = 'p-2 small text-muted'; empty.textContent = 'Aucun produit du catalogue.';
                        suggestions.append(empty);
                    }
                    result.data.forEach(product => {
                        const button = document.createElement('button'); button.type = 'button'; button.className = 'sale-suggestion'; button.setAttribute('role', 'option');
                        const title = document.createElement('span'); title.textContent = `${product.nom_produit} #${product.id_produit}`;
                        const details = document.createElement('small'); details.textContent = `${product.fournisseur || 'Aucun fournisseur'}${product.categorie ? ` · ${product.categorie}` : ''} · ${product.type_achat === 'facture' ? 'Facturé' : 'Normal'} · ${Number(product.prix_vente).toFixed(2)} MAD · Stock : ${product.quantite_stock}`;
                        button.append(title, details); button.addEventListener('click', () => choose(product)); suggestions.append(button);
                    });
                    const free = document.createElement('button'); free.type = 'button'; free.className = 'sale-suggestion border-top text-muted';
                    free.textContent = `Saisir comme produit libre : « ${term} »`; free.addEventListener('click', () => { input.value = term; resetSelection(); hideSuggestions(); });
                    suggestions.append(free);
                    positionSuggestions();
                } catch (error) {
                    if (current === requestNumber) { suggestions.innerHTML = '<div class="p-2 small text-danger">Recherche temporairement indisponible. Vous pouvez saisir un produit libre.</div>'; positionSuggestions(); }
                }
                recalculate();
            }, 220);
            recalculate();
        });
        input.addEventListener('focus', () => { if (input.value.trim() && suggestions.childElementCount && suggestions.parentElement !== document.body) showSuggestions(); });
        row.querySelector('.sale-quantity').addEventListener('input', recalculate);
        row.querySelector('.sale-price').addEventListener('input', recalculate);
        const outsideClick = event => { if (!row.contains(event.target) && !suggestions.contains(event.target)) hideSuggestions(); };
        document.addEventListener('click', outsideClick);
        window.addEventListener('scroll', positionSuggestions, true);
        window.addEventListener('resize', positionSuggestions);
        row.querySelector('.remove-sale-line').addEventListener('click', () => {
            hideSuggestions();
            document.removeEventListener('click', outsideClick);
            window.removeEventListener('scroll', positionSuggestions, true);
            window.removeEventListener('resize', positionSuggestions);
            row.remove(); updateLinesState(); recalculate();
        });
        tbody.append(row);
        if (initial.id_produit) {
            input.value = initial.nom_produit || '';
            idInput.value = initial.id_produit;
            row.querySelector('.sale-detail-id').value = initial.id_detail || '';
            row.querySelector('.sale-type').value = 'stock';
            row.querySelector('.sale-stock').textContent = 'Produit du stock';
            row.dataset.stock = '';
        } else if (initial.type_ligne === 'stock' && initial.id_detail) {
            input.value = initial.nom_produit || '';
            row.querySelector('.sale-detail-id').value = initial.id_detail;
            row.querySelector('.sale-type').value = 'stock';
            row.querySelector('.sale-stock').textContent = 'Produit supprimé — stock non modifiable';
        } else if (initial.nom_produit_libre) input.value = initial.nom_produit_libre;
        updateLinesState();
    }
    function updateLinesState() {
        document.getElementById('emptySaleLines').hidden = tbody.children.length > 0;
        [...tbody.rows].forEach((row, lineIndex) => { row.querySelector('.sale-line-number').textContent = lineIndex + 1; });
    }
    function recalculate() {
        let lineTotal = 0;
        [...tbody.rows].forEach(row => {
            const quantity = row.querySelector('.sale-quantity');
            const qty = Number.parseInt(quantity.value, 10) || 0;
            const priceTotal = cents(row.querySelector('.sale-price').value) * qty;
            row.querySelector('.sale-subtotal').textContent = money(priceTotal);
            lineTotal += priceTotal;
            if (row.querySelector('.sale-id').value && row.dataset.stock !== '') {
                quantity.setCustomValidity(qty > Number(row.dataset.stock) ? `Stock disponible : ${row.dataset.stock}.` : '');
            } else quantity.setCustomValidity('');
        });
        const charges = cents(document.getElementById('saleCharges').value);
        const ht = lineTotal + charges;
        const rate = Number.parseFloat(document.getElementById('saleTax').value) || 0;
        const vat = Math.round(ht * rate / 100);
        document.getElementById('sumLines').textContent = money(lineTotal);
        document.getElementById('sumCharges').textContent = money(charges);
        document.getElementById('sumHt').textContent = money(ht);
        document.getElementById('sumRate').textContent = rate.toFixed(2);
        document.getElementById('sumVat').textContent = money(vat);
        document.getElementById('sumTtc').textContent = money(ht + vat);
    }
    addButton.addEventListener('click', () => addLine());
    let mobileButtonPosition = null;
    function syncAddButtonPosition() {
        const isMobile = window.matchMedia('(max-width: 767.98px)').matches;
        if (isMobile === mobileButtonPosition) return;
        (isMobile ? mobileActions : addButtonHome).append(addButton);
        mobileButtonPosition = isMobile;
    }
    syncAddButtonPosition();
    window.addEventListener('resize', syncAddButtonPosition);
    document.getElementById('saleCharges').addEventListener('input', recalculate);
    document.getElementById('saleTax').addEventListener('input', recalculate);
    initialLines.forEach(addLine);
    if (!initialLines.length) addLine();
    recalculate();
    document.getElementById('saleForm').addEventListener('submit', event => {
        if (!tbody.children.length) { event.preventDefault(); return; }
        if (!event.currentTarget.reportValidity()) { event.preventDefault(); return; }
        const button = document.getElementById('submitSale'); button.disabled = true; button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Enregistrement…';
    });
})();
</script>
@endpush
