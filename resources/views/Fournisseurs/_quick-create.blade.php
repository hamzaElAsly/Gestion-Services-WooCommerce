<div class="modal fade" id="quickFournisseurModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form id="quickFournisseurForm" action="{{ route('fournisseurs.quick-store') }}" method="POST">
      @csrf
      <div class="modal-header"><h5 class="modal-title">Ajouter un fournisseur</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
      <div class="modal-body">
        <div id="quickFournisseurError" class="alert alert-danger d-none" role="alert"></div>
        <div class="mb-3"><label for="quickFournisseurName" class="form-label">Nom de la société <span class="text-danger">*</span></label><input id="quickFournisseurName" name="nom_ste" class="form-control" maxlength="255" required><div class="invalid-feedback" data-error-for="nom_ste"></div></div>
        <div><label for="quickFournisseurPhone" class="form-label">Téléphone</label><input id="quickFournisseurPhone" name="telephone" type="tel" class="form-control" maxlength="20"><div class="invalid-feedback" data-error-for="telephone"></div></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button id="quickFournisseurSubmit" class="btn btn-primary" type="submit">Enregistrer</button></div>
    </form>
  </div></div>
</div>

@push('scripts')
<script>
(() => {
    const select = document.getElementById('id_fournisseur');
    const search = document.getElementById('fournisseurSearch');
    if (!select) return;
    search?.addEventListener('input', () => {
        const needle = search.value.trim().toLocaleLowerCase();
        for (const option of select.options) {
            option.hidden = option.value !== '' && !option.text.toLocaleLowerCase().includes(needle);
        }
    });

    const modalElement = document.getElementById('quickFournisseurModal');
    const modal = new bootstrap.Modal(modalElement);
    const form = document.getElementById('quickFournisseurForm');
    const submit = document.getElementById('quickFournisseurSubmit');
    const errorBox = document.getElementById('quickFournisseurError');
    const clearErrors = () => {
        errorBox.classList.add('d-none');
        errorBox.textContent = '';
        form.querySelectorAll('.is-invalid').forEach(field => field.classList.remove('is-invalid'));
        form.querySelectorAll('[data-error-for]').forEach(node => { node.textContent = ''; node.classList.remove('d-block'); });
    };
    modalElement.addEventListener('show.bs.modal', clearErrors);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        clearErrors();
        submit.disabled = true;
        submit.textContent = 'Enregistrement…';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                body: new FormData(form),
            });
            const result = await response.json();
            if (!response.ok) {
                if (response.status === 422 && result.errors) {
                    for (const [field, messages] of Object.entries(result.errors)) {
                        const input = form.elements.namedItem(field);
                        const feedback = form.querySelector(`[data-error-for="${field}"]`);
                        if (input) input.classList.add('is-invalid');
                        if (feedback) { feedback.textContent = messages[0]; feedback.classList.add('d-block'); }
                    }
                } else {
                    errorBox.textContent = result.message || 'Impossible d’ajouter le fournisseur.';
                    errorBox.classList.remove('d-none');
                }
                return;
            }
            select.add(new Option(result.nom_ste, result.id, true, true));
            select.dispatchEvent(new Event('change', {bubbles: true}));
            search.value = '';
            form.reset();
            modal.hide();
        } catch (error) {
            errorBox.textContent = 'Une erreur réseau empêche la création du fournisseur.';
            errorBox.classList.remove('d-none');
        } finally {
            submit.disabled = false;
            submit.textContent = 'Enregistrer';
        }
    });
})();
</script>
@endpush
