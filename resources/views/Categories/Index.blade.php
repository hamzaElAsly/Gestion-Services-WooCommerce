@extends('layouts.app')
@section('title', 'Gestion des catégories')
@section('page-title', 'Gestion des catégories')

@section('content')
@if(session('success') || session('error'))
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:1200"><div id="categoryToast" class="toast align-items-center {{ session('success') ? 'text-bg-success' : 'text-bg-danger' }} border-0" role="status" aria-live="polite" aria-atomic="true"><div class="d-flex"><div class="toast-body"><i class="bi {{ session('success') ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }} me-2"></i>{{ session('success') ?? session('error') }}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fermer"></button></div></div></div>
@endif
<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div><h1>Gestion des catégories</h1><p class="text-muted mb-0">Organisez vos produits par catégorie.</p></div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal"><i class="bi bi-plus-lg me-1"></i> Ajouter une catégorie</button>
</div>

<div class="row g-3 mb-4">
    @foreach([['Toutes les catégories', $totalCategories, 'bi-tags', 'blue'], ['Avec des produits', $categoriesWithProducts, 'bi-box-seam', 'green'], ['Catégories vides', $emptyCategories, 'bi-tag', 'orange']] as [$label, $value, $icon, $color])
    <div class="col-md-4"><div class="card h-100"><div class="card-body d-flex align-items-center gap-3"><div class="stat-icon {{ $color }}"><i class="bi {{ $icon }}"></i></div><div><div class="text-muted small">{{ $label }}</div><div class="fs-4 fw-bold">{{ $value }}</div></div></div></div></div>
    @endforeach
</div>

<div class="card">
    <div class="card-header"><form method="GET" class="d-flex gap-2 flex-wrap"><input class="form-control" style="max-width:360px" type="search" name="search" placeholder="Rechercher par nom ou description" value="{{ request('search') }}"><button class="btn btn-primary">Rechercher</button>@if(request('search'))<a class="btn btn-light" href="{{ route('categories.index') }}">Effacer</a>@endif</form></div>
    <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>ID</th><th>Nom</th><th>Description</th><th class="text-center">Nombre de produits</th><th>Date de création</th><th class="text-center">Actions</th></tr></thead><tbody>
    @forelse($categories as $category)
        <tr><td class="text-muted">{{ $category->id_categorie }}</td><td class="fw-semibold">{{ $category->nom_categorie }}</td><td class="text-muted">{{ $category->description ? Str::limit($category->description, 80) : '—' }}</td><td class="text-center"><span class="badge bg-primary-subtle text-primary">{{ $category->produits_count }}</span></td><td>{{ $category->created_at?->format('d/m/Y') }}</td><td><div class="d-flex justify-content-center gap-1"><button type="button" class="btn btn-sm btn-light" title="Modifier" data-bs-toggle="modal" data-bs-target="#categoryModal" data-category="{{ $category->id_categorie }}" data-url="{{ route('categories.update', $category) }}" data-name="{{ $category->nom_categorie }}" data-description="{{ $category->description }}"><i class="bi bi-pencil"></i></button><button type="button" class="btn btn-sm btn-light text-danger" title="Supprimer" data-bs-toggle="modal" data-bs-target="#deleteModal" data-url="{{ route('categories.destroy', $category) }}" data-name="{{ $category->nom_categorie }}"><i class="bi bi-trash"></i></button></div></td></tr>
    @empty
        <tr><td colspan="6" class="text-center text-muted py-5"><i class="bi bi-tags fs-2 d-block mb-2"></i>{{ request('search') ? 'Aucun résultat ne correspond à votre recherche.' : 'Aucune catégorie. Ajoutez votre première catégorie.' }}</td></tr>
    @endforelse
    </tbody></table></div>
    @if($categories->hasPages())<div class="card-body border-top">{{ $categories->links() }}</div>@endif
</div>

<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="categoryForm" method="POST" action="{{ route('categories.store') }}">@csrf<input type="hidden" id="categoryEditId" name="category_edit_id" value="{{ old('category_edit_id') }}"><div id="categoryMethod"></div><div class="modal-header"><h5 class="modal-title" id="categoryModalTitle">Ajouter une catégorie</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div><div class="modal-body"><label class="form-label" for="categoryName">Nom de la catégorie <span class="text-danger">*</span></label><input id="categoryName" name="nom_categorie" class="form-control @error('nom_categorie') is-invalid @enderror" value="{{ old('nom_categorie') }}" required maxlength="255">@error('nom_categorie')<div class="invalid-feedback">{{ $message }}</div>@enderror<label class="form-label mt-3" for="categoryDescription">Description</label><textarea id="categoryDescription" name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>@error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror</div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button class="btn btn-primary" id="categorySubmit">Enregistrer</button></div></form></div></div></div>

<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="deleteForm" method="POST">@csrf @method('DELETE')<div class="modal-header"><h5 class="modal-title">Supprimer cette catégorie ?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div><div class="modal-body"><div class="text-warning fs-2 mb-2"><i class="bi bi-exclamation-triangle-fill"></i></div>Êtes-vous sûr de vouloir supprimer la catégorie « <strong id="deleteCategoryName"></strong> » ? Cette action est irréversible.</div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><button class="btn btn-danger">Confirmer la suppression</button></div></form></div></div></div>
@endsection

@push('scripts')
<script>
const categoryModal = document.getElementById('categoryModal');
categoryModal.addEventListener('show.bs.modal', event => {
    const trigger = event.relatedTarget;
    const form = document.getElementById('categoryForm');
    const oldId = document.getElementById('categoryEditId').value;
    const editing = trigger ? trigger.dataset.category : oldId;
    const name = trigger ? trigger.dataset.name : @json(old('nom_categorie'));
    const description = trigger ? trigger.dataset.description : @json(old('description'));
    form.action = editing ? (trigger ? trigger.dataset.url : @json(route('categories.update', ['categorie' => '__CATEGORY__'])).replace('__CATEGORY__', editing)) : @json(route('categories.store'));
    document.getElementById('categoryMethod').innerHTML = editing ? '<input type="hidden" name="_method" value="PUT">' : '';
    document.getElementById('categoryModalTitle').textContent = editing ? 'Modifier la catégorie' : 'Ajouter une catégorie';
    document.getElementById('categorySubmit').textContent = editing ? 'Enregistrer les modifications' : 'Enregistrer';
    document.getElementById('categoryEditId').value = editing || '';
    document.getElementById('categoryName').value = trigger ? (editing ? name : '') : name;
    document.getElementById('categoryDescription').value = trigger ? (editing ? description : '') : description;
});
document.getElementById('categoryForm').addEventListener('submit', () => { const button = document.getElementById('categorySubmit'); button.disabled = true; button.textContent = 'Enregistrement…'; });
document.getElementById('deleteModal').addEventListener('show.bs.modal', event => { document.getElementById('deleteForm').action = event.relatedTarget.dataset.url; document.getElementById('deleteCategoryName').textContent = event.relatedTarget.dataset.name; });
const categoryToast = document.getElementById('categoryToast');
if (categoryToast) new bootstrap.Toast(categoryToast, { delay: 4500 }).show();
@if($errors->any())
new bootstrap.Modal(categoryModal).show();
@elseif(old('category_edit_id'))
new bootstrap.Modal(categoryModal).show();
@endif
</script>
@endpush
