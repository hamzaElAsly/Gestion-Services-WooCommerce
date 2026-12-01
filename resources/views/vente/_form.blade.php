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
                <div class="sale-lines-wrap"><table class="table align-middle mb-0 sale-lines-table"><colgroup><col style="width:45%"><col style="width:12%"><col style="width:17%"><col style="width:15%"><col style="width:11%"></colgroup><thead><tr><th>Produit / Désignation</th><th>Quantité</th><th>Prix unitaire HT</th><th class="text-end">Total HT</th><th class="text-center">Action</th></tr></thead><tbody id="saleLines"></tbody></table></div>
                <div id="emptySaleLines" class="text-center text-muted py-5"><i class="bi bi-cart3 fs-2 d-block mb-2"></i>Ajoutez un produit du stock ou saisissez une désignation libre.</div>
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
@media(max-width:767.98px) { .sale-summary-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:.9rem 1rem; } .sale-grand-total { border-left:0; padding-left:0; } }
@media(max-width:575.98px) {
    .sale-lines-table thead { display:none; }
    .sale-lines-table tbody { display:block; width:100%; }
    .sale-lines-table tbody tr { display:grid; width:100%; grid-template-columns:minmax(0,1fr) 4.5rem 6rem 5rem 2.25rem; align-items:center; }
    .sale-lines-table td { padding:.5rem .25rem; font-size:.75rem; }
    .sale-lines-table td:first-child { min-width:0; }
    .sale-lines-table .sale-name { font-size:.8rem; padding:.5rem; }
    .sale-lines-table .sale-price,.sale-lines-table .sale-quantity { font-size:.8rem; padding:.5rem .2rem; }
    .sale-lines-table td:nth-child(4) { font-size:.72rem; overflow-wrap:anywhere; }
    .sale-lines-table .remove-sale-line { padding:.35rem; }
    .sale-summary-body { padding:1rem; }
    .sale-form-actions { display:grid; grid-template-columns:1fr 1fr; }
    .sale-form-actions .btn { white-space:normal; }
}
</style>
@push('scripts')
<script>
(() => {
    const searchUrl = @json(route('api.vente.produits'));
    const initialLines = @json($initialLines);
    const validationErrors = @json($errors->toArray());
    const tbody = document.getElementById('saleLines');
    let nextIndex = 0;
    const cents = value => Math.round((Number.parseFloat(value) || 0) * 100);
    const money = value => `${(value / 100).toFixed(2)} MAD`;

    function addLine(initial = {}) {
        const index = nextIndex++;
        const row = document.createElement('tr');
        row.innerHTML = `<td><div class="sale-autocomplete"><input type="text" class="form-control sale-name" name="produits[${index}][nom_produit_libre]" maxlength="255" placeholder="Rechercher ou saisir un produit..." autocomplete="off" required><input type="hidden" class="sale-id" name="produits[${index}][id_produit]"><input type="hidden" class="sale-type" name="produits[${index}][type_ligne]" value="libre"><div class="sale-suggestions" hidden role="listbox"></div><div class="form-text sale-stock text-muted" aria-live="polite"></div></div><div class="invalid-feedback sale-name-error">Saisissez une désignation de produit.</div></td>
            <td><input type="number" name="produits[${index}][quantite]" class="form-control sale-quantity" min="1" step="1" value="${initial.quantite || 1}" required><div class="invalid-feedback">Quantité supérieure au stock disponible.</div></td>
            <td><input type="number" name="produits[${index}][prix_unitaire]" class="form-control sale-price" min="0" step="0.01" value="${initial.prix_unitaire ?? ''}" required></td>
            <td class="text-end fw-semibold sale-subtotal">0.00 MAD</td><td class="text-center"><button type="button" class="btn btn-sm btn-light text-danger remove-sale-line" title="Supprimer la ligne" aria-label="Supprimer la ligne"><i class="bi bi-trash"></i></button></td>`;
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
            row.querySelector('.sale-type').value = 'libre';
            row.querySelector('.sale-stock').textContent = 'Produit libre';
            row.querySelector('.sale-quantity').removeAttribute('max');
            row.dataset.stock = '';
        }
        function choose(product) {
            input.value = product.nom_produit;
            idInput.value = product.id_produit;
            row.querySelector('.sale-type').value = 'stock';
            row.querySelector('.sale-price').value = Number(product.prix_vente).toFixed(2);
            row.querySelector('.sale-stock').textContent = `Stock disponible : ${product.quantite_stock}`;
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
                    const response = await fetch(`${searchUrl}?q=${encodeURIComponent(term)}`, { headers: { 'Accept': 'application/json' } });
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
                        const title = document.createElement('span'); title.textContent = product.nom_produit;
                        const details = document.createElement('small'); details.textContent = `${Number(product.prix_vente).toFixed(2)} MAD · Stock : ${product.quantite_stock}`;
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
            row.querySelector('.sale-type').value = 'stock';
            row.querySelector('.sale-stock').textContent = 'Produit du stock';
            row.dataset.stock = '';
        } else if (initial.nom_produit_libre) input.value = initial.nom_produit_libre;
        updateLinesState();
    }
    function updateLinesState() { document.getElementById('emptySaleLines').hidden = tbody.children.length > 0; }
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
    document.getElementById('addSaleLine').addEventListener('click', () => addLine());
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
