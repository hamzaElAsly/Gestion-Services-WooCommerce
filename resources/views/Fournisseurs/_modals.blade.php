<div class="modal fade" id="fournisseurModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form id="fournisseurForm" method="POST" action="{{ route('fournisseurs.store') }}">
      @csrf
      <input type="hidden" id="fournisseurEditId" name="fournisseur_edit_id" value="{{ old('fournisseur_edit_id') }}">
      <div id="fournisseurMethod"></div>
      <div class="modal-header"><h5 class="modal-title" id="fournisseurModalTitle">Ajouter un fournisseur</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
      <div class="modal-body">
        <label class="form-label" for="fournisseurName">Nom de la société <span class="text-danger">*</span></label>
        <input id="fournisseurName" name="nom_ste" class="form-control @error('nom_ste') is-invalid @enderror" value="{{ old('nom_ste') }}" maxlength="255" required>
        @error('nom_ste')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <label class="form-label mt-3" for="fournisseurPhone">Téléphone</label>
        <input id="fournisseurPhone" name="telephone" type="tel" class="form-control @error('telephone') is-invalid @enderror" value="{{ old('telephone') }}" maxlength="20">
        @error('telephone')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button class="btn btn-primary" id="fournisseurSubmit">Enregistrer</button></div>
    </form>
  </div></div>
</div>

<div class="modal fade" id="fournisseurDeleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form id="fournisseurDeleteForm" method="POST">@csrf @method('DELETE')
      <div class="modal-header"><h5 class="modal-title">Supprimer ce fournisseur ?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div>
      <div class="modal-body">Êtes-vous sûr de vouloir supprimer ce fournisseur ? Cette action est irréversible.</div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button class="btn btn-danger">Confirmer la suppression</button></div>
    </form>
  </div></div>
</div>

@push('scripts')
<script>
const fournisseurModal = document.getElementById('fournisseurModal');
fournisseurModal.addEventListener('show.bs.modal', event => {
    const trigger = event.relatedTarget;
    const form = document.getElementById('fournisseurForm');
    const oldId = document.getElementById('fournisseurEditId').value;
    const editing = trigger ? trigger.dataset.fournisseur : oldId;
    const oldName = @json(old('nom_ste'));
    const oldPhone = @json(old('telephone'));
    form.action = editing
        ? (trigger ? trigger.dataset.url : @json(route('fournisseurs.update', ['fournisseur' => '__ID__'])).replace('__ID__', editing))
        : @json(route('fournisseurs.store'));
    document.getElementById('fournisseurMethod').innerHTML = editing ? '<input type="hidden" name="_method" value="PUT">' : '';
    document.getElementById('fournisseurModalTitle').textContent = editing ? 'Modifier un fournisseur' : 'Ajouter un fournisseur';
    document.getElementById('fournisseurSubmit').textContent = editing ? 'Enregistrer les modifications' : 'Enregistrer';
    document.getElementById('fournisseurEditId').value = editing || '';
    document.getElementById('fournisseurName').value = trigger ? (editing ? trigger.dataset.name : '') : oldName;
    document.getElementById('fournisseurPhone').value = trigger ? (editing ? (trigger.dataset.phone || '') : '') : oldPhone;
});
document.getElementById('fournisseurForm').addEventListener('submit', () => {
    const button = document.getElementById('fournisseurSubmit');
    button.disabled = true;
    button.textContent = 'Enregistrement…';
});
document.getElementById('fournisseurDeleteModal').addEventListener('show.bs.modal', event => {
    document.getElementById('fournisseurDeleteForm').action = event.relatedTarget.dataset.url;
});
@if($errors->any())
new bootstrap.Modal(fournisseurModal).show();
@elseif(old('fournisseur_edit_id'))
new bootstrap.Modal(fournisseurModal).show();
@endif
</script>
@endpush
