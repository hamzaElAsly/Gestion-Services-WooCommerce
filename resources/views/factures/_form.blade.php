@php
    $isEdit = isset($facture) && $facture;
    $action = $isEdit ? route('factures.update', $facture) : route('factures.store');
    $initialLines = old('produits', $lignesInitiales ?? []);
@endphp
<div class="page-header mb-3"><div><h1>{{ $isEdit ? 'Modifier la facture' : 'Nouvelle facture' }}</h1><p class="text-muted mb-0">Facturez vos produits et prestations avec une gestion fiable du stock.</p></div></div>
@if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><strong>Vérifiez les informations de la facture.</strong><ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<form method="POST" action="{{ $action }}" id="invoiceForm" novalidate>
    @csrf @if($isEdit) @method('PUT') @endif
    @if(! $isEdit && ($source ?? null) === 'stock')<input type="hidden" name="source" value="stock">@endif
    <section class="card mb-3"><div class="card-header"><i class="bi bi-receipt me-2 text-primary" aria-hidden="true"></i>Informations de la facture</div><div class="card-body row g-3">
        <div class="col-12 col-md-4"><label class="form-label" for="invoiceNumber">Numéro de facture <span class="text-danger">*</span></label><input id="invoiceNumber" name="num_facture" maxlength="50" required class="form-control @error('num_facture') is-invalid @enderror" value="{{ old('num_facture', $isEdit ? $facture->num_facture : '') }}" placeholder="FAC-2026-001">@error('num_facture')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-12 col-md-4"><label class="form-label" for="invoiceDate">Date de facture <span class="text-danger">*</span></label><input id="invoiceDate" type="date" name="date_facture" required class="form-control @error('date_facture') is-invalid @enderror" value="{{ old('date_facture', $isEdit ? $facture->date_facture->format('Y-m-d') : now()->format('Y-m-d')) }}">@error('date_facture')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-12 col-md-4"><label class="form-label" for="invoiceClient">Nom du client <span class="text-muted">(facultatif)</span></label><input id="invoiceClient" name="nom_client" maxlength="150" class="form-control @error('nom_client') is-invalid @enderror" value="{{ old('nom_client', $isEdit ? $facture->nom_client : '') }}">@error('nom_client')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-12 col-md-4"><label class="form-label" for="invoiceIce">ICE <span class="text-muted">(facultatif)</span></label><input id="invoiceIce" name="ice" inputmode="numeric" maxlength="15" pattern="[0-9]{15}" class="form-control @error('ice') is-invalid @enderror" value="{{ old('ice', $isEdit ? $facture->ice : '') }}" placeholder="15 chiffres">@error('ice')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-12 col-md-4"><label class="form-label" for="invoiceCharges">Charges HT</label><div class="input-group"><input id="invoiceCharges" name="charges" type="number" min="0" max="99999999.99" step="0.01" required class="form-control @error('charges') is-invalid @enderror" value="{{ old('charges', $isEdit ? $facture->charges : '0.00') }}"><span class="input-group-text">MAD</span></div>@error('charges')<div class="text-danger small">{{ $message }}</div>@enderror</div>
        <div class="col-12 col-md-4"><label class="form-label" for="invoiceTax">TVA (%)</label><div class="input-group"><input id="invoiceTax" name="taux_tva" type="number" min="0" max="100" step="0.01" required class="form-control @error('taux_tva') is-invalid @enderror" value="{{ old('taux_tva', $isEdit ? $facture->taux_tva : '0.00') }}"><span class="input-group-text">%</span></div>@error('taux_tva')<div class="text-danger small">{{ $message }}</div>@enderror</div>
    </div></section>

    <section class="card invoice-products-card mb-3"><div class="card-header d-flex align-items-center justify-content-between gap-3"><span><i class="bi bi-basket me-2 text-primary" aria-hidden="true"></i>Produits facturés</span><button type="button" class="btn btn-sm btn-outline-primary" id="addInvoiceLine"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Ajouter une ligne</button></div>
        <fieldset class="invoice-type-filter px-3 pt-3"><legend class="form-label mb-2">Filtrer les produits du catalogue</legend><div class="btn-group flex-wrap" role="group" aria-label="Filtrer par type d'achat"><input class="btn-check" type="radio" name="invoice_type_filter" id="invoiceTypeAll" value="" checked><label class="btn btn-outline-secondary" for="invoiceTypeAll">Tous</label><input class="btn-check" type="radio" name="invoice_type_filter" id="invoiceTypeNormal" value="normal"><label class="btn btn-outline-secondary" for="invoiceTypeNormal">Normal</label><input class="btn-check" type="radio" name="invoice_type_filter" id="invoiceTypeFacture" value="facture"><label class="btn btn-outline-primary" for="invoiceTypeFacture">Facturé</label></div></fieldset>
        <div class="invoice-lines-wrap"><table class="table align-middle mb-0 invoice-lines-table"><colgroup><col style="width:44%"><col style="width:12%"><col style="width:18%"><col style="width:17%"><col style="width:9%"></colgroup><thead><tr><th>Produit / Désignation</th><th>Quantité</th><th>Prix unitaire HT</th><th class="text-end">Total HT</th><th class="text-center">Action</th></tr></thead><tbody id="invoiceLines"></tbody></table></div>
        <div id="emptyInvoiceLines" class="text-center text-muted py-5"><i class="bi bi-receipt fs-2 d-block mb-2" aria-hidden="true"></i>Ajoutez un produit du catalogue ou une désignation libre.</div>
        @error('produits')<div class="text-danger small px-3 pb-2">{{ $message }}</div>@enderror
    </section>

    <section class="card mb-3"><div class="card-header"><i class="bi bi-calculator me-2 text-primary" aria-hidden="true"></i>Récapitulatif</div><div class="card-body"><div class="invoice-summary">
        <div><span>Sous-total produits normaux</span><strong id="invoiceNormalSubtotal">0,00 MAD</strong></div>
        <div><span>Sous-total produits facturés</span><strong id="invoiceFactureSubtotal">0,00 MAD</strong></div>
        <div><span>Sous-total produits libres</span><strong id="invoiceFreeSubtotal">0,00 MAD</strong></div>
        <div><span>Sous-total général des produits</span><strong id="invoiceSubtotal">0,00 MAD</strong></div>
        <div id="invoiceUnknownSubtotalRow" hidden><span>Type d'achat historique non renseigné</span><strong id="invoiceUnknownSubtotal">0,00 MAD</strong></div>
        <div><span>Charges HT</span><strong id="invoiceChargesSummary">0,00 MAD</strong></div>
        <div class="summary-total"><span>Montant HT</span><strong id="invoiceHt">0,00 MAD</strong></div>
        <div><span>TVA (<b id="invoiceTaxLabel">0,00</b> %)</span><strong id="invoiceVat">0,00 MAD</strong></div>
        <div class="summary-grand"><span>Total TTC</span><strong id="invoiceTtc">0,00 MAD</strong></div>
    </div><div class="small text-muted mt-3"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Le stock sera automatiquement mis à jour après l'enregistrement de cette facture.</div></div></section>
    <div class="invoice-actions"><a href="{{ $isEdit ? route('factures.show', $facture) : route('factures.index') }}" class="btn btn-light">Annuler</a><button type="submit" id="saveInvoice" class="btn btn-primary"><i class="bi bi-check2 me-1" aria-hidden="true"></i>{{ $isEdit ? 'Enregistrer les modifications' : 'Enregistrer la facture' }}</button></div>
</form>

@push('styles')
<style>
.invoice-lines-wrap{width:100%;overflow:visible}.invoice-lines-table{table-layout:fixed}.invoice-lines-table th{font-size:11px;color:#64748b;white-space:nowrap}.invoice-lines-table td{padding:10px 8px;vertical-align:top}.invoice-autocomplete{position:relative;min-width:0}.invoice-product-name{width:100%;min-height:42px}.invoice-product-meta{min-height:18px;font-size:11px}.invoice-suggestions{position:fixed;z-index:3000;max-height:280px;overflow:auto;border:1px solid #e2e8f0;border-radius:9px;background:#fff;box-shadow:0 12px 30px rgba(15,23,42,.16)}.invoice-suggestion{width:100%;min-height:48px;display:flex;flex-direction:column;align-items:flex-start;gap:3px;padding:9px 12px;border:0;border-bottom:1px solid #f1f5f9;background:#fff;color:#0f172a;text-align:left}.invoice-suggestion:hover,.invoice-suggestion:focus{background:#eff6ff;outline:0}.invoice-suggestion small{color:#64748b}.invoice-field-label,.invoice-line-heading{display:none}.invoice-total{text-align:right;white-space:nowrap;font-weight:650}.invoice-summary{width:min(100%,480px);margin-left:auto}.invoice-summary>div{display:flex;justify-content:space-between;gap:16px;padding:8px 0;color:#64748b;font-size:13px}.invoice-summary strong{color:#0f172a;white-space:nowrap;font-variant-numeric:tabular-nums}.invoice-summary .summary-total{border-top:1px solid #e2e8f0;color:#0f172a;font-weight:700}.invoice-summary .summary-grand{margin-top:6px;padding:13px 14px;border-radius:9px;background:#eff6ff;color:#0f172a;font-weight:750}.invoice-summary .summary-grand strong{color:#2563eb;font-size:18px}.invoice-actions{display:flex;justify-content:flex-end;gap:9px}.remove-invoice-line{width:36px;height:36px}.invoice-form-error{display:block}.invoice-lines-wrap .table{margin-bottom:0}.invoice-line-row{border-bottom:1px solid #eef2f7}
@media(max-width:767.98px){.invoice-lines-wrap{overflow:visible}.invoice-lines-table,.invoice-lines-table tbody{display:block;width:100%}.invoice-lines-table colgroup,.invoice-lines-table thead{display:none}.invoice-lines-table tr.invoice-line-row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;padding:14px;border-bottom:1px solid #e2e8f0}.invoice-lines-table td{display:flex;min-width:0;flex-direction:column;gap:5px;padding:0;border:0}.invoice-lines-table td:first-child{grid-column:1/-1}.invoice-lines-table td[data-cell="total"]{align-items:flex-start}.invoice-line-heading,.invoice-field-label{display:block;color:#64748b;font-size:10px;font-weight:700}.invoice-line-actions{grid-column:1/-1;align-items:flex-end!important}.invoice-line-actions .btn{min-height:40px}.invoice-total{text-align:left}.invoice-actions{display:grid;grid-template-columns:1fr}.invoice-actions .btn{min-height:44px}.invoice-summary{width:100%}}
@media(max-width:359.98px){.invoice-lines-table tr.invoice-line-row{padding:11px}.invoice-summary>div{font-size:12px}}
</style>
@endpush

@push('scripts')
<script>
(() => {
    const searchUrl = @json(route('api.vente.produits'));
    const initialLines = @json($initialLines);
    const validationErrors = @json($errors->toArray());
    const tbody = document.getElementById('invoiceLines');
    const addButton = document.getElementById('addInvoiceLine');
    let nextIndex = 0;
    const money = cents => `${(cents / 100).toLocaleString('fr-FR',{minimumFractionDigits:2,maximumFractionDigits:2})} MAD`;
    const cents = value => Math.round((Number.parseFloat(value) || 0) * 100);
    const purchaseTypeFilter = () => document.querySelector('[name="invoice_type_filter"]:checked')?.value || '';

    function addLine(initial = {}) {
        const index = nextIndex++;
        const row = document.createElement('tr'); row.className = 'invoice-line-row';
        row.innerHTML = `<td><span class="invoice-line-heading">Produit / Désignation</span><div class="invoice-autocomplete"><input type="text" class="form-control invoice-product-name" name="produits[${index}][nom_produit_libre]" maxlength="255" placeholder="Rechercher ou saisir un produit..." autocomplete="off" required><input type="hidden" class="invoice-product-id" name="produits[${index}][id_produit]"><input type="hidden" class="invoice-detail-id" name="produits[${index}][id_detail]"><input type="hidden" class="invoice-line-type" name="produits[${index}][type_ligne]" value="libre"><input type="hidden" class="invoice-purchase-type" name="produits[${index}][type_achat]" value=""><div class="invoice-product-meta text-muted" aria-live="polite"></div><div class="invoice-suggestions" hidden role="listbox"></div><div class="invalid-feedback invoice-name-error">Saisissez ou sélectionnez un produit.</div></div></td>
          <td><label class="invoice-field-label" for="invoiceQty${index}">Quantité</label><input id="invoiceQty${index}" type="number" name="produits[${index}][quantite]" class="form-control invoice-quantity" min="1" max="2147483647" step="1" value="1" required><div class="invalid-feedback"></div></td>
          <td><label class="invoice-field-label" for="invoicePrice${index}">Prix unitaire HT</label><div class="input-group"><input id="invoicePrice${index}" type="number" name="produits[${index}][prix_unitaire]" class="form-control invoice-price" min="0" max="9999999999.99" step="0.01" value="" required><span class="input-group-text">MAD</span></div><div class="invalid-feedback"></div></td>
          <td data-cell="total"><span class="invoice-field-label">Total HT</span><strong class="invoice-total">0,00 MAD</strong></td><td class="invoice-line-actions text-center"><button type="button" class="btn btn-light text-danger remove-invoice-line" title="Supprimer la ligne" aria-label="Supprimer la ligne"><i class="bi bi-trash" aria-hidden="true"></i></button></td>`;

        const input = row.querySelector('.invoice-product-name');
        const idInput = row.querySelector('.invoice-product-id');
        const typeInput = row.querySelector('.invoice-line-type');
        const purchaseTypeInput = row.querySelector('.invoice-purchase-type');
        const detailInput = row.querySelector('.invoice-detail-id');
        const suggestions = row.querySelector('.invoice-suggestions');
        const suggestionHome = suggestions.parentElement;
        let timer, requestNumber = 0;
        const fieldErrors = {
            nom_produit_libre: row.querySelector('.invoice-name-error'),
            id_produit: row.querySelector('.invoice-name-error'),
            quantite: row.querySelector('.invoice-quantity').nextElementSibling,
            prix_unitaire: row.querySelector('.invoice-price').parentElement.nextElementSibling,
        };
        Object.entries(fieldErrors).forEach(([key,message])=>{
            const errors=validationErrors[`produits.${index}.${key}`];
            if(errors?.length){message.textContent=errors[0];message.classList.add('d-block');const field=key==='quantite'?row.querySelector('.invoice-quantity'):key==='prix_unitaire'?row.querySelector('.invoice-price'):input;field.classList.add('is-invalid');}
        });
        function positionSuggestions(){
            if(suggestions.hidden || suggestions.parentElement !== document.body) return;
            const rect=input.getBoundingClientRect(), gap=6, below=innerHeight-rect.bottom-gap, above=rect.top-gap;
            const openUp=below<Math.min(220,above)&&above>below, maxHeight=Math.max(100,Math.min(280,(openUp?above:below)-8));
            const width=Math.min(rect.width,innerWidth-16), left=Math.max(8,Math.min(rect.left,innerWidth-width-8));
            suggestions.style.left=`${left}px`; suggestions.style.width=`${width}px`; suggestions.style.maxHeight=`${maxHeight}px`;
            suggestions.style.top=openUp?`${Math.max(8,rect.top-maxHeight-gap)}px`:`${rect.bottom+gap}px`;
        }
        function showSuggestions(){if(suggestions.parentElement!==document.body)document.body.append(suggestions);suggestions.hidden=false;positionSuggestions();}
        function hideSuggestions(){suggestions.hidden=true;suggestions.style.left=suggestions.style.top=suggestions.style.width=suggestions.style.maxHeight='';if(suggestions.parentElement===document.body)suggestionHome.append(suggestions);}
        function resetToFree(){idInput.value='';typeInput.value='libre';purchaseTypeInput.value='';detailInput.value='';row.querySelector('.invoice-quantity').removeAttribute('max');row.querySelector('.invoice-product-meta').textContent='Produit libre';}
        function choose(product){
            const changed=idInput.value!==String(product.id_produit);
            input.value=product.nom_produit; idInput.value=product.id_produit; typeInput.value='stock'; purchaseTypeInput.value=product.type_achat||'normal'; sourceProduct=null;
            row.querySelector('.invoice-quantity').max=product.quantite_stock;
            if(changed) detailInput.value='';
            row.querySelector('.invoice-product-meta').textContent=`Produit #${product.id_produit} · ${product.fournisseur||'Aucun fournisseur'}${product.categorie?` · ${product.categorie}`:''} · Stock : ${product.quantite_stock} · ${Number(product.prix_vente).toFixed(2)} MAD`;
            if(changed || !row.querySelector('.invoice-price').value) row.querySelector('.invoice-price').value=Number(product.prix_vente).toFixed(2);
            hideSuggestions(); recalculate();
        }
        input.addEventListener('input',()=>{
            const current=++requestNumber, term=input.value.trim(); resetToFree();
            suggestions.replaceChildren();
            if(!term){hideSuggestions();recalculate();return;}
            showSuggestions(); suggestions.innerHTML='<div class="p-2 small text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Recherche...</div>';
            clearTimeout(timer); timer=setTimeout(async()=>{
                try{
                    const params=new URLSearchParams({q:term});const typeFilter=purchaseTypeFilter();if(typeFilter)params.set('type_achat',typeFilter);
                    const response=await fetch(`${searchUrl}?${params}`,{headers:{Accept:'application/json'}});
                    if(!response.ok)throw new Error('Recherche indisponible');
                    const result=await response.json();if(current!==requestNumber)return;suggestions.replaceChildren();
                    if(!result.data.length){const empty=document.createElement('div');empty.className='p-2 small text-muted';empty.textContent='Aucun produit du catalogue.';suggestions.append(empty);}
                    result.data.forEach(product=>{const button=document.createElement('button');button.type='button';button.className='invoice-suggestion';button.setAttribute('role','option');const title=document.createElement('span');title.textContent=`${product.nom_produit} #${product.id_produit}`;const details=document.createElement('small');details.textContent=`${product.fournisseur||'Aucun fournisseur'}${product.categorie?` · ${product.categorie}`:''} · ${Number(product.prix_vente).toFixed(2)} MAD · Stock : ${product.quantite_stock}`;details.textContent+=' · '+(product.type_achat==='facture'?'Facturé':'Normal');button.append(title,details);button.addEventListener('click',()=>choose(product));suggestions.append(button);});
                    const free=document.createElement('button');free.type='button';free.className='invoice-suggestion';free.textContent=`Saisir comme produit libre : « ${term} »`;free.addEventListener('click',()=>{input.value=term;resetToFree();hideSuggestions();recalculate();});suggestions.append(free);positionSuggestions();
                }catch(error){if(current===requestNumber){suggestions.replaceChildren();const message=document.createElement('div');message.className='p-2 small text-danger';message.textContent='Recherche temporairement indisponible. Vous pouvez saisir cette désignation librement.';suggestions.append(message);positionSuggestions();}}
            },220); recalculate();
        });
        input.addEventListener('focus',()=>{if(input.value.trim()&&suggestions.childElementCount&&suggestions.parentElement!==document.body)showSuggestions();});
        const outside=event=>{if(!row.contains(event.target)&&!suggestions.contains(event.target))hideSuggestions();};
        const refilter=()=>{if(!idInput.value&&!detailInput.value&&input.value.trim())input.dispatchEvent(new Event('input'));};
        document.addEventListener('click',outside);document.addEventListener('invoice-filter-change',refilter);window.addEventListener('scroll',positionSuggestions,true);window.addEventListener('resize',positionSuggestions);
        row.querySelectorAll('.invoice-quantity,.invoice-price').forEach(field=>field.addEventListener('input',recalculate));
        row.querySelector('.remove-invoice-line').addEventListener('click',()=>{hideSuggestions();document.removeEventListener('click',outside);document.removeEventListener('invoice-filter-change',refilter);window.removeEventListener('scroll',positionSuggestions,true);window.removeEventListener('resize',positionSuggestions);row.remove();updateEmpty();recalculate();});
        if(initial.id_produit){input.value=initial.nom_produit||initial.nom_produit_libre||'';idInput.value=initial.id_produit;typeInput.value='stock';purchaseTypeInput.value=initial.type_achat||'';detailInput.value=initial.id_detail||'';row.querySelector('.invoice-product-meta').textContent='Produit du catalogue · Désignation et prix historiques conservés';}
        else if(initial.type_ligne==='stock'&&initial.id_detail){input.value=initial.nom_produit||'';typeInput.value='stock';purchaseTypeInput.value=initial.type_achat||'';detailInput.value=initial.id_detail;row.querySelector('.invoice-product-meta').textContent='Produit supprimé du catalogue · ligne historique conservée';}
        else if(initial.nom_produit_libre){input.value=initial.nom_produit_libre;typeInput.value='libre';detailInput.value=initial.id_detail||'';row.querySelector('.invoice-product-meta').textContent='Produit libre';}
        row.querySelector('.invoice-quantity').value=String(initial.quantite ?? 1);
        row.querySelector('.invoice-price').value=String(initial.prix_unitaire ?? '');
        tbody.append(row);updateEmpty();recalculate();
    }
    function updateEmpty(){document.getElementById('emptyInvoiceLines').hidden=tbody.children.length>0;}
    function recalculate(){
        let lineCents=0, normalCents=0, billedCents=0, freeCents=0, unknownCents=0;
        [...tbody.rows].forEach(row=>{const qty=parseInt(row.querySelector('.invoice-quantity').value,10)||0, total=cents(row.querySelector('.invoice-price').value)*qty;row.querySelector('.invoice-total').textContent=money(total);lineCents+=total;const lineType=row.querySelector('.invoice-line-type').value, purchaseType=row.querySelector('.invoice-purchase-type').value;if(lineType==='libre')freeCents+=total;else if(purchaseType==='normal')normalCents+=total;else if(purchaseType==='facture')billedCents+=total;else unknownCents+=total;});
        const charges=cents(document.getElementById('invoiceCharges').value), rate=Number.parseFloat(document.getElementById('invoiceTax').value)||0, ht=lineCents+charges, vat=Math.round(ht*rate/100);
        document.getElementById('invoiceNormalSubtotal').textContent=money(normalCents);document.getElementById('invoiceFactureSubtotal').textContent=money(billedCents);document.getElementById('invoiceFreeSubtotal').textContent=money(freeCents);document.getElementById('invoiceUnknownSubtotal').textContent=money(unknownCents);document.getElementById('invoiceUnknownSubtotalRow').hidden=unknownCents===0;document.getElementById('invoiceSubtotal').textContent=money(lineCents);document.getElementById('invoiceChargesSummary').textContent=money(charges);document.getElementById('invoiceHt').textContent=money(ht);document.getElementById('invoiceTaxLabel').textContent=rate.toFixed(2).replace('.',',');document.getElementById('invoiceVat').textContent=money(vat);document.getElementById('invoiceTtc').textContent=money(ht+vat);
    }
    addButton.addEventListener('click',()=>addLine());
    document.querySelectorAll('[name="invoice_type_filter"]').forEach(radio=>radio.addEventListener('change',()=>document.dispatchEvent(new Event('invoice-filter-change'))));
    document.getElementById('invoiceCharges').addEventListener('input',recalculate);document.getElementById('invoiceTax').addEventListener('input',recalculate);
    initialLines.forEach(line=>addLine(line));if(!initialLines.length)addLine();
    document.getElementById('invoiceForm').addEventListener('submit',event=>{if(!event.currentTarget.reportValidity()){event.preventDefault();return;}const button=document.getElementById('saveInvoice');button.disabled=true;button.innerHTML='<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Enregistrement...';});
})();
</script>
@endpush
