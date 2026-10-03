@extends('layouts.app')
@section('title', 'Produits')
@section('page-title', 'Produits')

@section('content')

  {{-- <style>

</style> --}}

  <div class="container mt-4">

    <!-- HEADER -->
    <div class="page-header d-flex justify-content-between align-items-center mb-3">
      <div>
        <h1>Liste des Devis</h1>
      </div>
      <a href="{{ route('devis.create') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg me-1"></i> Nouveau Devis
      </a>
    </div>

    <!-- SUCCESS MESSAGE -->
    @if (session('success'))
      <div class="alert alert-success">
        {{ session('success') }}
      </div>
    @endif

    <!-- TABLE -->
    <div class="card">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>#</th>
              <th>Titre</th>
              <th>Client</th>
              <th>Date</th>
              <th>Total</th>
              <th style="width: 185px;">Actions</th>
            </tr>
          </thead>

          <tbody>
            @forelse($devis as $d)
              <tr>
                <td>{{ $d->id_devis }}</td>
                <td>{{ $d->titre }}</td>
                <td>{{ $d->nom_client }}</td>
                <td>{{ $d->created_at->format('d/m/Y') }}</td>
                <td>
                  <strong class="text-success">
                    {{ number_format($d->montant_total, 2) }} MAD
                  </strong>
                </td>

                <td>
                  <a href="{{ route('devis.show', $d->id_devis) }}" class="btn btn-sm btn-light" title="Voir">
                    <i class="bi bi-eye"></i>
                  </a>
                  <a href="{{ route('devis.edit', $d->id_devis) }}" class="btn btn-sm btn-light" title="Modifier">
                    <i class="bi bi-pencil"></i>
                  </a>
                  <a href="{{ route('devis.print', $d->id_devis) }}" class="btn btn-sm btn-light" title="Imprimer facture"
                    target="_blank"> <i class="bi bi-printer"></i>
                  </a>
                  <form action="{{ route('devis.destroy', $d->id_devis) }}" method="POST" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-light text-danger" title="Supprimer"
                      onclick="return confirm('Supprimer ce devis ?')">
                      <i class="bi bi-trash"></i>
                    </button>
                  </form>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="text-center">Aucun devis trouvé</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <!-- PAGINATION -->
      @if ($devis->hasPages())
        <div class="pagination">
          {{-- Informations --}}
          <div class="pagination-info">
            Affichage de
            <strong>{{ $devis->firstItem() }}</strong>
            à
            <strong>{{ $devis->lastItem() }}</strong>
            sur
            <strong>{{ $devis->total() }}</strong>
            résultats
          </div>
          {{-- Pagination --}}
          <div class="pagination-buttons">

            {{-- Previous --}}
            @if ($devis->onFirstPage())
              <span class="page-btn disabled"> &laquo; Précédent </span>
            @else
              <a href="{{ $devis->previousPageUrl() }}" class="page-btn">
                &laquo; Précédent
              </a>
            @endif
            @php
              $current = $devis->currentPage();
              $last = $devis->lastPage();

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
                <a href="{{ $devis->url($page) }}" class="page-btn"> {{ $page }} </a>
              @endif
            @endforeach
            {{-- Next --}}
            @if ($devis->hasMorePages())
              <a href="{{ $devis->nextPageUrl() }}" class="page-btn">
                Suivant &raquo;
              </a>
            @else
              <span class="page-btn disabled">
                Suivant &raquo;
              </span>
            @endif

          </div>
        </div>
      @endif
    </div>
  </div>
@endsection
