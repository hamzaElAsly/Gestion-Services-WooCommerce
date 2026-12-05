@extends('layouts.app')
@section('title', 'Gestion des fournisseurs')
@section('page-title', 'Gestion des fournisseurs')

@section('content')
@if(session('success') || session('error'))
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:1200"><div id="fournisseurToast" class="toast align-items-center {{ session('success') ? 'text-bg-success' : 'text-bg-danger' }} border-0" role="status" aria-live="polite"><div class="d-flex"><div class="toast-body">{{ session('success') ?? session('error') }}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Fermer"></button></div></div></div>
@endif
<div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
  <div><h1>Gestion des fournisseurs</h1><p class="text-muted mb-0">Gérez vos fournisseurs et suivez vos approvisionnements.</p></div>
  <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#fournisseurModal"><i class="bi bi-plus-lg me-1"></i> Ajouter un fournisseur</button>
</div>

<div class="row g-3 mb-4">
  @foreach ([['Nombre total de fournisseurs', $stats['total'], 'bi-truck', 'blue'], ['Fournisseurs associés', $stats['associes'], 'bi-link-45deg', 'green'], ['Produits associés', $stats['produits'], 'bi-box-seam', 'purple'], ['Approvisionnements enregistrés', $stats['approvisionnements'], 'bi-arrow-down-circle', 'orange']] as [$label, $value, $icon, $color])
  <div class="col-12 col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body d-flex align-items-center gap-3"><div class="stat-icon {{ $color }}"><i class="bi {{ $icon }}"></i></div><div><div class="text-muted small">{{ $label }}</div><div class="fs-4 fw-bold">{{ $value }}</div></div></div></div></div>
  @endforeach
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <form method="GET" class="d-flex gap-2 flex-wrap"><input class="form-control" style="max-width:360px" type="search" name="search" placeholder="Rechercher par société ou téléphone" value="{{ request('search') }}"><button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Rechercher</button>@if(request('search'))<a class="btn btn-light" href="{{ route('fournisseurs.index') }}">Effacer</a>@endif</form>
    <span class="text-muted small">{{ $fournisseurs->total() }} résultat(s)</span>
  </div>
  <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>ID</th><th>Société</th><th>Téléphone</th><th class="text-center">Produits associés</th><th class="text-center">Approvisionnements</th><th class="text-center">Actions</th></tr></thead><tbody>
  @forelse($fournisseurs as $fournisseur)
  <tr><td class="text-muted">{{ $fournisseur->id_fournisseur }}</td><td class="fw-semibold">{{ $fournisseur->nom_ste }}</td><td>{{ $fournisseur->telephone ?: '—' }}</td><td class="text-center"><span class="badge bg-primary-subtle text-primary">{{ $fournisseur->produits_count }}</span></td><td class="text-center"><span class="badge bg-success-subtle text-success">{{ $fournisseur->approvisionnements_count }}</span></td><td><div class="d-flex justify-content-center gap-1">
    <a href="{{ route('fournisseurs.show', $fournisseur) }}" class="btn btn-sm btn-light" title="Consulter" aria-label="Consulter"><i class="bi bi-eye"></i></a>
    <button type="button" class="btn btn-sm btn-light" title="Modifier" aria-label="Modifier" data-bs-toggle="modal" data-bs-target="#fournisseurModal" data-fournisseur="{{ $fournisseur->id_fournisseur }}" data-url="{{ route('fournisseurs.update', $fournisseur) }}" data-name="{{ $fournisseur->nom_ste }}" data-phone="{{ $fournisseur->telephone }}"><i class="bi bi-pencil"></i></button>
    <button type="button" class="btn btn-sm btn-light text-danger" title="Supprimer" aria-label="Supprimer" data-bs-toggle="modal" data-bs-target="#fournisseurDeleteModal" data-url="{{ route('fournisseurs.destroy', $fournisseur) }}"><i class="bi bi-trash"></i></button>
  </div></td></tr>
  @empty
  <tr><td colspan="6" class="text-center text-muted py-5"><i class="bi bi-truck fs-2 d-block mb-2"></i>{{ request('search') ? 'Aucun fournisseur ne correspond à cette recherche.' : 'Aucun fournisseur enregistré. Ajoutez votre premier fournisseur.' }}</td></tr>
  @endforelse
  </tbody></table></div>
  @if($fournisseurs->hasPages())<div class="card-body border-top">{{ $fournisseurs->links() }}</div>@endif
</div>
@include('Fournisseurs._modals')
@endsection

@push('scripts')
<script>
const fournisseurToast = document.getElementById('fournisseurToast');
if (fournisseurToast) new bootstrap.Toast(fournisseurToast, {delay: 4500}).show();
</script>
@endpush
