@extends('layouts.app')
@section('title', 'Gestion des factures')
@section('page-title', 'Factures')
@section('content')
<div class="page-header mb-4"><div><h1>Gestion des factures</h1><p class="text-muted mb-0">Gérez et consultez vos factures.</p></div><a href="{{ route('factures.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Nouvelle facture</a></div>
@if(session('success'))<div class="alert alert-success alert-dismissible fade show" role="status">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button></div>@endif
@if(session('error'))<div class="alert alert-danger" role="alert">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="invoice-stat-icon blue"><i class="bi bi-receipt" aria-hidden="true"></i></span><div><div class="text-muted small">Nombre de factures</div><strong class="fs-5">{{ number_format($stats->nombre, 0, ',', ' ') }}</strong></div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="invoice-stat-icon violet"><i class="bi bi-calculator" aria-hidden="true"></i></span><div><div class="text-muted small">Total HT</div><strong>{{ number_format($stats->total_ht, 2, ',', ' ') }} MAD</strong></div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="invoice-stat-icon amber"><i class="bi bi-percent" aria-hidden="true"></i></span><div><div class="text-muted small">Total TVA</div><strong>{{ number_format($stats->total_tva, 2, ',', ' ') }} MAD</strong></div></div></div></div>
    <div class="col-6 col-xl-3"><div class="card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="invoice-stat-icon green"><i class="bi bi-currency-exchange" aria-hidden="true"></i></span><div><div class="text-muted small">Total TTC</div><strong>{{ number_format($stats->total_ttc, 2, ',', ' ') }} MAD</strong></div></div></div></div>
</div>

<div class="card mb-3"><div class="card-body">
    <form method="GET" action="{{ route('factures.index') }}" class="row g-2 align-items-end">
        <div class="col-12 col-lg-5"><label for="invoiceSearch" class="form-label">Recherche</label><input id="invoiceSearch" type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Numéro, client ou ICE"></div>
        <div class="col-6 col-lg-2"><label for="invoiceStart" class="form-label">Date de début</label><input id="invoiceStart" type="date" name="date_debut" value="{{ $filters['date_debut'] ?? '' }}" class="form-control"></div>
        <div class="col-6 col-lg-2"><label for="invoiceEnd" class="form-label">Date de fin</label><input id="invoiceEnd" type="date" name="date_fin" value="{{ $filters['date_fin'] ?? '' }}" class="form-control"></div>
        <div class="col-12 col-lg-3 d-flex gap-2"><button class="btn btn-primary flex-fill" type="submit"><i class="bi bi-funnel me-1" aria-hidden="true"></i>Filtrer</button><a class="btn btn-light flex-fill" href="{{ route('factures.index') }}"><i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Réinitialiser</a></div>
    </form>
</div></div>

<div class="card"><div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><strong>Factures</strong><span class="text-muted small">{{ $factures->total() }} résultat(s)</span></div>
    <div class="table-responsive"><table class="table align-middle mb-0 invoice-index-table"><thead><tr><th>Numéro de facture</th><th>Date</th><th>Client</th><th>ICE</th><th class="text-end">Montant HT</th><th class="text-end">TVA</th><th class="text-end">Total TTC</th><th class="text-center">Actions</th></tr></thead><tbody>
        @forelse($factures as $facture)
            <tr><td data-label="Facture"><a class="fw-semibold text-decoration-none" href="{{ route('factures.show', $facture) }}">{{ $facture->num_facture }}</a></td><td data-label="Date">{{ $facture->date_facture->format('d/m/Y') }}</td><td data-label="Client">{{ $facture->nom_client ?: '—' }}</td><td data-label="ICE">{{ $facture->ice ?: '—' }}</td><td data-label="Montant HT" class="text-end">{{ number_format($facture->montant_ht, 2, ',', ' ') }} MAD</td><td data-label="TVA" class="text-end">{{ number_format($facture->montant_tva, 2, ',', ' ') }} MAD</td><td data-label="Total TTC" class="text-end fw-bold text-primary">{{ number_format($facture->montant_ttc, 2, ',', ' ') }} MAD</td><td data-label="Actions"><div class="invoice-row-actions"><a href="{{ route('factures.show', $facture) }}" class="btn btn-sm btn-light" title="Consulter" aria-label="Consulter {{ $facture->num_facture }}"><i class="bi bi-eye" aria-hidden="true"></i></a><a href="{{ route('factures.edit', $facture) }}" class="btn btn-sm btn-light" title="Modifier" aria-label="Modifier {{ $facture->num_facture }}"><i class="bi bi-pencil" aria-hidden="true"></i></a><a href="{{ route('factures.pdf', $facture) }}" class="btn btn-sm btn-light" title="Télécharger le PDF" aria-label="Télécharger {{ $facture->num_facture }} en PDF"><i class="bi bi-download" aria-hidden="true"></i></a><a href="{{ route('factures.pdf', [$facture, 'inline' => 1]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-light" title="Imprimer" aria-label="Imprimer {{ $facture->num_facture }}"><i class="bi bi-printer" aria-hidden="true"></i></a><button type="button" class="btn btn-sm btn-light text-danger" data-bs-toggle="modal" data-bs-target="#deleteInvoiceModal" data-url="{{ route('factures.destroy', $facture) }}" data-number="{{ $facture->num_facture }}" title="Supprimer" aria-label="Supprimer {{ $facture->num_facture }}"><i class="bi bi-trash" aria-hidden="true"></i></button></div></td></tr>
        @empty
            <tr><td colspan="8"><div class="invoice-empty"><i class="bi bi-receipt-cutoff" aria-hidden="true"></i><strong>Aucune facture trouvée</strong><span>Modifiez les filtres ou créez une nouvelle facture.</span><a href="{{ route('factures.create') }}" class="btn btn-sm btn-primary mt-1">Nouvelle facture</a></div></td></tr>
        @endforelse
    </tbody></table></div>
    @if($factures->hasPages())<div class="card-body border-top">{{ $factures->links() }}</div>@endif
</div>

<div class="modal fade" id="deleteInvoiceModal" tabindex="-1" aria-labelledby="deleteInvoiceTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h2 class="modal-title fs-5" id="deleteInvoiceTitle">Supprimer cette facture ?</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button></div><div class="modal-body">Confirmer la suppression de <strong id="deleteInvoiceNumber"></strong> ? La facture sera archivée et son numéro restera réservé.</div><div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Annuler</button><form id="deleteInvoiceForm" method="POST">@csrf @method('DELETE')<button type="submit" class="btn btn-danger">Confirmer la suppression</button></form></div></div></div></div>
@endsection

@push('styles')
<style>
.invoice-stat-icon{width:40px;height:40px;flex:0 0 40px;display:grid;place-items:center;border-radius:10px;font-size:18px}.invoice-stat-icon.blue{color:#2563eb;background:#eff6ff}.invoice-stat-icon.violet{color:#7c3aed;background:#f5f3ff}.invoice-stat-icon.amber{color:#d97706;background:#fffbeb}.invoice-stat-icon.green{color:#16a34a;background:#f0fdf4}.invoice-index-table{min-width:900px}.invoice-index-table th{font-size:11px;color:#64748b;white-space:nowrap}.invoice-index-table td{font-size:12px}.invoice-row-actions{display:flex;justify-content:center;gap:4px}.invoice-row-actions .btn{min-width:32px;min-height:32px;display:grid;place-items:center}.invoice-empty{min-height:220px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:#64748b;text-align:center}.invoice-empty>i{font-size:28px;color:#94a3b8}.invoice-empty strong{color:#0f172a}.invoice-empty span{font-size:12px}
@media(max-width:767.98px){.invoice-index-table{min-width:0}.invoice-index-table thead{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}.invoice-index-table tbody tr{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0;padding:9px 10px;border-bottom:1px solid #e2e8f0}.invoice-index-table tbody td{min-width:0;display:flex;flex-direction:column;align-items:flex-start;gap:4px;padding:7px 6px;border:0;text-align:left!important;overflow-wrap:anywhere}.invoice-index-table tbody td::before{content:attr(data-label);color:#64748b;font-size:9px;font-weight:700;text-transform:uppercase}.invoice-index-table tbody td:first-child{grid-column:1/-1}.invoice-index-table tbody td:last-child{grid-column:1/-1}.invoice-row-actions{width:100%;justify-content:flex-start}.invoice-empty{grid-column:1/-1}}
</style>
@endpush
@push('scripts')
<script>
document.getElementById('deleteInvoiceModal')?.addEventListener('show.bs.modal',function(event){const button=event.relatedTarget;document.getElementById('deleteInvoiceForm').action=button.dataset.url;document.getElementById('deleteInvoiceNumber').textContent=button.dataset.number;});
</script>
@endpush
