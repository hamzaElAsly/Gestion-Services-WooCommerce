<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\Fournisseur;
use App\Models\Produit;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Throwable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\ApprovisionnementService;

class ProduitController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['type_achat' => ['nullable', Rule::in(['normal', 'facture'])]]);
        $query = Produit::with(['categorie', 'fournisseur']);
        if ($request->filled('type_achat')) {
            $query->where('type_achat', $request->input('type_achat'));
        }
        if ($request->filled('search')) {
            $query->where('nom_produit', 'LIKE', "%{$request->search}%");
        }
        if ($request->filled('id_fournisseur')) {
            $request->id_fournisseur === 'none'
                ? $query->whereNull('id_fournisseur')
                : $query->where('id_fournisseur', $request->id_fournisseur);
        }
        if ($request->filled('stock')) {
            match ($request->stock) {
                'faible' => $query->stockFaible()->where('quantite_stock', '>', 0),
                'rupture' => $query->enRupture(),
                'normal' => $query->whereColumn('quantite_stock', '>', 'seuil_alerte'),
                default => null,
            };
        }
        $produits = $query->orderBy('nom_produit')->orderBy('id_produit')->paginate(15)->withQueryString();
        $fournisseurs = Fournisseur::orderBy('nom_ste')->get();
        $nombreCatalogueTotal = Produit::withTrashed()->count();

        return view('produits.index', compact('produits', 'fournisseurs', 'nombreCatalogueTotal'));
    }

    public function create()
    {
        $categories = Categorie::orderBy('nom_categorie')->get();
        $fournisseurs = Fournisseur::orderBy('nom_ste')->get();

        return view('Produits.Create', compact('categories', 'fournisseurs'));
    }

    public function store(Request $request)
    {
        $request->merge(['type_achat' => $request->input('type_achat', 'normal')]);
        $validated = $request->validate([
            'nom_produit' => 'required|string|max:150',
            'id_categorie' => ['nullable', Rule::exists('categories', 'id_categorie')->whereNull('deleted_at')],
            'id_fournisseur' => ['nullable', 'integer', Rule::exists('fournisseurs', 'id_fournisseur')],
            'type_achat' => ['required', Rule::in(['normal', 'facture'])],
            'prix_unitaire' => 'required|numeric|min:0',
            'prix_vente' => 'required|numeric|min:0|gte:prix_unitaire',
            'quantite_stock' => 'required|integer|min:0',
            'seuil_alerte' => 'required|integer|min:0',
            'description' => 'nullable|string',
        ], [
            'nom_produit.required' => 'Le nom du produit est obligatoire.',
            'prix_unitaire.required' => 'Le prix unitaire est obligatoire.',
            'prix_unitaire.numeric' => 'Le prix doit être un nombre.',
            'prix_vente.required' => 'Le prix de vente est obligatoire.',
            'prix_vente.numeric' => 'Le prix de vente doit être un nombre.',
            'prix_vente.gte' => 'Le prix de vente doit être supérieur ou égal au prix unitaire.',
            'quantite_stock.required' => 'La quantité en stock est obligatoire.',
        ]);

        $produit = Produit::create($validated);

        // Enregistrer le mouvement d'entrée initial si stock > 0
        if ($validated['quantite_stock'] > 0) {
            $produit->mouvementsStock()->create([
                'nom_produit' => $produit->nom_produit,
                'nom_fournisseur' => $produit->fournisseur?->nom_ste,
                'type_mouvement' => 'ENTREE',
                'quantite' => $validated['quantite_stock'],
                'description' => 'Stock initial lors de la création du produit',
                'id_fournisseur' => $produit->id_fournisseur,
                'type_achat' => $produit->type_achat,
                'prix_achat_unitaire' => $produit->prix_unitaire,
                'prix_vente_unitaire' => $produit->prix_vente,
            ]);
        }

        return redirect()->route('produits.index')->with('success', 'Produit ajouté avec succès.');
    }

    public function show(Produit $produit)
    {
        $produit->load(['categorie', 'fournisseur']);
        $mouvements = $produit->mouvementsStock()
            ->orderBy('date_mouvement', 'desc')
            ->paginate(20);

        return view('produits.show', compact('produit', 'mouvements'));
    }

    public function edit(Produit $produit)
    {
        $categories = Categorie::orderBy('nom_categorie')->get();
        $fournisseurs = Fournisseur::orderBy('nom_ste')->get();

        return view('Produits.Edit', compact('produit', 'categories', 'fournisseurs'));
    }

    public function update(Request $request, Produit $produit)
    {
        $request->merge(['id_fournisseur' => $request->input('id_fournisseur', $produit->id_fournisseur)]);
        $request->merge(['type_achat' => $request->input('type_achat', $produit->type_achat ?: 'normal')]);
        $validated = $request->validate([
            'nom_produit' => 'required|string|max:150',
            'id_categorie' => ['nullable', Rule::exists('categories', 'id_categorie')->whereNull('deleted_at')],
            'id_fournisseur' => ['nullable', 'integer', Rule::exists('fournisseurs', 'id_fournisseur')],
            'type_achat' => ['required', Rule::in(['normal', 'facture'])],
            'prix_unitaire' => 'required|numeric|min:0',
            'prix_vente' => 'required|numeric|min:0|gte:prix_unitaire',
            'quantite_stock' => 'required|integer|min:0',
            'seuil_alerte' => 'required|integer|min:0',
            'description' => 'nullable|string',
        ]);
        $nouveauFournisseur = $validated['id_fournisseur'] ?? null;
        if ((string) $nouveauFournisseur !== (string) $produit->id_fournisseur
            && ($produit->quantite_stock > 0 || $produit->mouvementsStock()->exists())) {
            throw ValidationException::withMessages([
                'id_fournisseur' => 'Le fournisseur ne peut pas être modifié après la création de stock ou de mouvements. Créez un produit distinct pour un autre fournisseur.',
            ]);
        }

        if ($validated['type_achat'] !== ($produit->type_achat ?: 'normal')
            && ($produit->quantite_stock > 0 || $produit->mouvementsStock()->exists())) {
            throw ValidationException::withMessages([
                'type_achat' => 'Le type d’achat ne peut pas être modifié après la création de stock ou de mouvements. Créez un produit distinct pour conserver des stocks séparés.',
            ]);
        }

        $ancienStock = $produit->quantite_stock;
        $produit->update($validated);

        // Enregistrer le mouvement si le stock a changé manuellement
        $diff = $validated['quantite_stock'] - $ancienStock;
        if ($diff !== 0) {
            $produit->mouvementsStock()->create([
                'nom_produit' => $produit->nom_produit,
                'nom_fournisseur' => $produit->fournisseur?->nom_ste,
                'type_mouvement' => $diff > 0 ? 'ENTREE' : 'SORTIE',
                'quantite' => abs($diff),
                'description' => 'Ajustement manuel du stock',
                'id_fournisseur' => $diff > 0 ? $produit->id_fournisseur : null,
                'type_achat' => $produit->type_achat,
                'prix_achat_unitaire' => $diff > 0 ? $produit->prix_unitaire : null,
                'prix_vente_unitaire' => $diff > 0 ? $produit->prix_vente : null,
            ]);
        }

        return redirect()->route('produits.index')->with('success', 'Produit modifié avec succès.');
    }

    public function destroy(Produit $produit)
    {
        $produit->delete();

        return redirect()->route('produits.index')->with('success', 'Produit supprimé avec succès.');
    }

    public function viderCatalogue(Request $request)
    {
        Gate::authorize('clear-product-catalog');

        $request->validate([
            'confirmation' => ['required', 'string', Rule::in(['SUPPRIMER'])],
        ], [
            'confirmation.in' => 'Saisissez exactement SUPPRIMER pour confirmer cette opération.',
        ]);

        try {
            $nombreSupprime = DB::transaction(function () {
                $nombre = Produit::withTrashed()->count();

                Produit::withTrashed()->orderBy('id_produit')->chunkById(200, function ($produits) {
                    foreach ($produits as $produit) {
                        $produit->forceDelete();
                    }
                }, 'id_produit');

                return $nombre;
            }, 3);
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('produits.index')->with('error',
                'Le catalogue n’a pas été vidé : une relation non prévue bloque la suppression. Aucune suppression partielle n’a été conservée.');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('produits.index')->with('error',
                'Le catalogue n’a pas pu être vidé. La transaction a été annulée.');
        }

        return redirect()->route('produits.index')->with('success',
            'Le catalogue a été vidé avec succès. Toutes les données historiques ont été conservées.');
    }

    public function ajouterStock(Request $request, Produit $produit)
    {
        $validated = $request->validate([
            'quantite' => 'required|integer|min:1',
            'description' => 'nullable|string|max:255',
            'prix_achat_unitaire' => 'nullable|numeric|min:0',
        ]);
        app(ApprovisionnementService::class)->enregistrer([
            'id_produit' => $produit->id_produit,
            'id_fournisseur' => $produit->id_fournisseur,
            'type_achat' => $produit->type_achat,
            'quantite' => $validated['quantite'],
            'prix_achat_unitaire' => $validated['prix_achat_unitaire'] ?? $produit->prix_unitaire,
            'prix_vente_unitaire' => $produit->prix_vente,
            'description' => $validated['description'] ?? 'Ajout de stock',
        ]);

        return redirect()->back()->with('success', "Stock mis à jour : +{$validated['quantite']} unités.");
    }
}
