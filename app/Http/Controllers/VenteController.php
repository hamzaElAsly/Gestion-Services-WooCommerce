<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use App\Models\Vente;
use App\Services\VenteService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class VenteController extends Controller
{
    public function index(Request $request)
    {
        $query = Vente::with('details')->latest();
        if ($request->filled('search')) $query->where('nom_client', 'like', '%' . $request->search . '%');
        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            $query->whereBetween('created_at', [$request->date_debut . ' 00:00:00', $request->date_fin . ' 23:59:59']);
        }
        if ($request->filled('mois') && $request->filled('annee')) {
            $query->whereMonth('created_at', $request->mois)->whereYear('created_at', $request->annee);
        }

        $totalFiltre = (clone $query)->sum('montant_total');
        $ventes = $query->paginate(15)->withQueryString();

        return view('vente.index', compact('ventes', 'totalFiltre'));
    }

    public function create()
    {
        $lignesInitiales = old('produits', []);
        return view('vente.create', compact('lignesInitiales'));
    }

    public function store(Request $request, VenteService $ventes)
    {
        $data = $this->validatedSale($request);
        try {
            $vente = $ventes->create($data);
            return redirect()->route('vente.show', $vente)->with('success', 'Vente enregistrée avec succès.');
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            return back()->withInput()->with('error', 'La vente n’a pas pu être enregistrée. Aucun stock n’a été modifié.');
        }
    }

    public function show(string $id)
    {
        $vente = Vente::with('details')->findOrFail($id);
        return view('vente.show', compact('vente'));
    }

    public function edit(string $id)
    {
        $vente = Vente::with('details')->findOrFail($id);
        $lignesInitiales = old('produits', $vente->details->map(fn ($detail) => [
            'id_detail' => $detail->id_detail,
            'type_ligne' => $detail->type_ligne ?: 'stock',
            'id_produit' => $detail->id_produit,
            'nom_produit' => $detail->nom_produit,
            'nom_produit_libre' => $detail->nom_produit_libre,
            'quantite' => $detail->quantite,
            'prix_unitaire' => $detail->prix_vente,
        ])->all());

        return view('vente.edit', compact('vente', 'lignesInitiales'));
    }

    public function update(Request $request, string $id, VenteService $ventes)
    {
        $data = $this->validatedSale($request);
        $vente = Vente::findOrFail($id);
        try {
            $ventes->update($vente, $data);
            return redirect()->route('vente.show', $vente)->with('success', 'Vente mise à jour avec succès.');
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        } catch (Throwable $exception) {
            report($exception);
            return back()->withInput()->with('error', 'La vente n’a pas pu être modifiée. Aucun changement n’a été conservé.');
        }
    }

    public function destroy(string $id, VenteService $ventes)
    {
        $vente = Vente::findOrFail($id);
        $stockNonRestaurable = $vente->details()->where('type_ligne', 'stock')->whereNull('id_produit')->exists();
        try {
            $ventes->delete($vente);
            return redirect()->route('vente.index')->with('success', $stockNonRestaurable
                ? 'Vente supprimée. Le stock des produits existants a été restauré ; celui du produit supprimé ne pouvait pas l’être.'
                : 'Vente supprimée. Stock restauré automatiquement.');
        } catch (Throwable $exception) {
            report($exception);
            return back()->with('error', 'La vente n’a pas pu être supprimée. Aucun changement n’a été conservé.');
        }
    }

    public function imprimerTicket(string $id)
    {
        $vente = Vente::with('details')->findOrFail($id);
        $entreprise = config('entreprise');
        return Pdf::loadView('PDF.vente', compact('vente', 'entreprise'))
            ->setPaper('a4', 'portrait')
            ->download("vente-{$vente->id_vente}.pdf");
    }

    public function getProduitInfo(Produit $produit)
    {
        return response()->json([
            'id_produit' => $produit->id_produit,
            'nom_produit' => $produit->nom_produit,
            'prix_vente' => $produit->prix_vente,
            'quantite_stock' => $produit->quantite_stock,
            'statut_stock' => $produit->statut_stock,
        ]);
    }

    public function searchProducts(Request $request)
    {
        $filters = $request->validate(['type_achat' => ['nullable', Rule::in(['normal', 'facture'])]]);
        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 1) return response()->json(['data' => []]);

        $products = Produit::query()->with(['fournisseur', 'categorie'])
            ->when(! empty($filters['type_achat']), fn ($query) => $query->where('type_achat', $filters['type_achat']))
            ->where(function ($query) use ($term) {
                $query->whereRaw('LOWER(nom_produit) LIKE ?', ['%' . mb_strtolower($term) . '%'])
                    ->orWhereHas('categorie', fn ($categorie) => $categorie->whereRaw('LOWER(nom_categorie) LIKE ?', ['%' . mb_strtolower($term) . '%']));
                if (ctype_digit($term)) $query->orWhere('id_produit', (int) $term);
            })
            ->orderBy('nom_produit')->orderBy('id_produit')->limit(25)
            ->get(['id_produit', 'nom_produit', 'prix_vente', 'quantite_stock', 'id_fournisseur', 'id_categorie', 'type_achat']);

        return response()->json(['data' => $products->map(fn (Produit $produit) => [
            'id_produit' => $produit->id_produit, 'nom_produit' => $produit->nom_produit,
            'reference' => null, 'fournisseur' => $produit->fournisseur?->nom_ste,
            'categorie' => $produit->categorie?->nom_categorie, 'type_achat' => $produit->type_achat, 'prix_vente' => $produit->prix_vente,
            'quantite_stock' => $produit->quantite_stock,
        ])]);
    }

    private function validatedSale(Request $request): array
    {
        $request->mergeIfMissing(['taux_tva' => 0, 'charges' => 0]);

        return $request->validate([
            'nom_client' => ['nullable', 'string', 'max:150'],
            'charges' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'taux_tva' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'produits' => ['required', 'array', 'min:1'],
            'produits.*.type_ligne' => ['required', Rule::in(['stock', 'libre'])],
            'produits.*.id_detail' => ['nullable', 'integer'],
            'produits.*.id_produit' => ['nullable', 'integer', 'exists:produits,id_produit'],
            'produits.*.nom_produit_libre' => ['required_if:produits.*.type_ligne,libre', 'nullable', 'string', 'max:255'],
            'produits.*.quantite' => ['required', 'integer', 'min:1'],
            'produits.*.prix_unitaire' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
        ], [
            'produits.required' => 'Veuillez ajouter au moins une ligne à la vente.',
            'produits.min' => 'Veuillez ajouter au moins une ligne à la vente.',
            'produits.*.id_produit.required_if' => 'Sélectionnez un produit du stock.',
            'produits.*.nom_produit_libre.required_if' => 'Saisissez la désignation du produit libre.',
            'produits.*.quantite.min' => 'La quantité doit être supérieure à zéro.',
            'taux_tva.max' => 'Le taux de TVA ne peut pas dépasser 100 %.',
        ]);
    }
}
