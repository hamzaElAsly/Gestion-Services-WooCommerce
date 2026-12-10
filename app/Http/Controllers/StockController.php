<?php

namespace App\Http\Controllers;

use App\Models\GestionStock;
use App\Models\Categorie;
use App\Models\Fournisseur;
use App\Models\Produit;
use App\Services\ApprovisionnementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'date_debut' => ['nullable', 'date_format:Y-m-d'],
            'date_fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_debut'],
            'type_achat' => ['nullable', Rule::in(['normal', 'facture'])],
        ]);
        $query = GestionStock::with(['produit.categorie', 'fournisseur', 'historique.client'])
            ->orderBy('date_mouvement', 'desc');

        if ($request->filled('produit_id')) {
            $query->where('id_produit', $request->produit_id);
        }

        if ($request->filled('fournisseur_id')) {
            $request->fournisseur_id === 'none'
                ? $query->whereNull('id_fournisseur')
                : $query->where('id_fournisseur', $request->fournisseur_id);
        }

        if ($request->filled('type')) {
            $query->where('type_mouvement', $request->type);
        }
        if ($request->filled('type_achat')) {
            $query->where('type_achat', $request->type_achat);
        }

        $query->when($request->filled('date_debut'), fn ($q) => $q->whereDate('date_mouvement', '>=', $request->date_debut))
            ->when($request->filled('date_fin'), fn ($q) => $q->whereDate('date_mouvement', '<=', $request->date_fin));

        $mouvements = $query->paginate(20)->withQueryString();
        $produits = Produit::with(['fournisseur', 'categorie'])->orderBy('nom_produit')->orderBy('id_produit')->get();
        $fournisseurs = Fournisseur::orderBy('nom_ste')->get();
        $produitId = old('id_produit', $request->integer('id_produit'));
        $produitPreselectionne = $produitId
            ? Produit::with(['fournisseur', 'categorie'])->find($produitId)
            : null;
        $idFournisseurPreselectionne = old('id_fournisseur', $request->query('fournisseur_id'));
        $cleSoumission = old('cle_soumission', (string) Str::uuid());

        $totaux = [
            'entrees' => GestionStock::entrees()->sum('quantite'),
            'sorties' => GestionStock::sorties()->sum('quantite'),
        ];

        return view('stock.index', compact('mouvements', 'produits', 'fournisseurs', 'totaux', 'produitPreselectionne', 'idFournisseurPreselectionne', 'cleSoumission'));
    }

    public function etatStock(Request $request)
    {
        $query = Produit::with(['categorie', 'fournisseur']);

        if ($request->filled('categorie')) {
            $query->where('id_categorie', $request->categorie);
        }

        $produits = $query->orderBy('nom_produit')->get();

        $stats = [
            'total_produits' => $produits->count(),
            'stock_normal' => $produits->where('statut_stock', 'normal')->count(),
            'stock_faible' => $produits->where('statut_stock', 'faible')->count(),
            'stock_rupture' => $produits->where('statut_stock', 'rupture')->count(),
            'valeur_totale' => $produits->sum(fn ($p) => $p->prix_vente * $p->quantite_stock),
        ];

        return view('stock.etat', compact('produits', 'stats'));
    }

    public function entreeStock(Request $request)
    {
        $validated = $request->validate([
            'id_produit' => 'required|exists:produits,id_produit',
            'quantite' => 'required|integer|min:1',
            'description' => 'nullable|string|max:255',
            'prix_achat_unitaire' => 'nullable|numeric|min:0',
        ]);

        $produit = Produit::findOrFail($validated['id_produit']);
        app(ApprovisionnementService::class)->enregistrer([
            'id_produit' => $produit->id_produit,
            'id_fournisseur' => $produit->id_fournisseur,
            'quantite' => $validated['quantite'],
            'prix_achat_unitaire' => $validated['prix_achat_unitaire'] ?? $produit->prix_unitaire,
            'prix_vente_unitaire' => $produit->prix_vente,
            'description' => $validated['description'] ?? 'Entrée de stock manuelle',
        ]);

        return redirect()->back()
            ->with('success', "Stock mis à jour : +{$validated['quantite']} {$produit->nom_produit}");
    }

    public function searchSupplyProducts(Request $request)
    {
        $filtres = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'fournisseur_id' => ['nullable', 'string', Rule::when($request->query('fournisseur_id') !== 'none', ['integer', Rule::exists('fournisseurs', 'id_fournisseur')])],
            'type_achat' => ['nullable', Rule::in(['normal', 'facture'])],
        ]);
        $term = trim($filtres['q'] ?? '');

        if ($term === '') {
            return response()->json(['data' => []]);
        }

        $query = Produit::with(['fournisseur', 'categorie'])
            ->where(function ($query) use ($term) {
                $query->where('nom_produit', 'like', "%{$term}%")
                    ->orWhereHas('categorie', fn ($categorie) => $categorie->where('nom_categorie', 'like', "%{$term}%"));
                if (ctype_digit($term)) {
                    $query->orWhere('id_produit', (int) $term);
                }
            });

        if (($filtres['fournisseur_id'] ?? null) === 'none') {
            $query->whereNull('id_fournisseur');
        } elseif (! empty($filtres['fournisseur_id'])) {
            $query->where('id_fournisseur', $filtres['fournisseur_id']);
        }
        if (! empty($filtres['type_achat'])) {
            $query->where('type_achat', $filtres['type_achat']);
        }

        $produits = $query->orderBy('nom_produit')->orderBy('id_produit')->limit(25)->get();

        return response()->json(['data' => $produits->map(fn (Produit $produit) => [
            'id_produit' => $produit->id_produit,
            'nom_produit' => $produit->nom_produit,
            'reference' => null,
            'id_fournisseur' => $produit->id_fournisseur,
            'type_achat' => $produit->type_achat,
            'id_categorie' => $produit->id_categorie,
            'fournisseur' => $produit->fournisseur?->nom_ste,
            'categorie' => $produit->categorie?->nom_categorie,
            'description' => $produit->description,
            'prix_unitaire' => $produit->prix_unitaire,
            'prix_vente' => $produit->prix_vente,
            'quantite_stock' => $produit->quantite_stock,
        ])]);
    }

    public function quickCreateProduct(Request $request)
    {
        $validated = $request->validate([
            'nom_produit' => ['required', 'string', 'max:150'],
            'id_categorie' => ['nullable', Rule::exists('categories', 'id_categorie')->whereNull('deleted_at')],
            'id_fournisseur' => ['nullable', 'integer', Rule::exists('fournisseurs', 'id_fournisseur')],
            'type_achat' => ['required', Rule::in(['normal', 'facture'])],
            'prix_unitaire' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'prix_vente' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'description' => ['nullable', 'string'],
        ]);

        $produit = Produit::create([
            ...$validated,
            'quantite_stock' => 0,
            'seuil_alerte' => 5,
        ])->load(['fournisseur', 'categorie']);

        return response()->json([
            'id_produit' => $produit->id_produit,
            'nom_produit' => $produit->nom_produit,
            'reference' => null,
            'id_fournisseur' => $produit->id_fournisseur,
            'type_achat' => $produit->type_achat,
            'id_categorie' => $produit->id_categorie,
            'fournisseur' => $produit->fournisseur?->nom_ste,
            'categorie' => $produit->categorie?->nom_categorie,
            'description' => $produit->description,
            'prix_unitaire' => $produit->prix_unitaire,
            'prix_vente' => $produit->prix_vente,
            'quantite_stock' => $produit->quantite_stock,
        ], 201);
    }

    public function storeApprovisionnement(Request $request, ApprovisionnementService $approvisionnements)
    {
        if ($request->input('id_fournisseur') === 'none') {
            $request->merge(['id_fournisseur' => null]);
        }
        $validated = $request->validate([
            'id_produit' => ['required', 'integer', 'exists:produits,id_produit'],
            'id_fournisseur' => ['nullable', 'integer', 'exists:fournisseurs,id_fournisseur'],
            'type_achat' => ['required', Rule::in(['normal', 'facture'])],
            'quantite' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'prix_achat_unitaire' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'prix_vente_unitaire' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'description' => ['nullable', 'string', 'max:255'],
            'cle_soumission' => ['required', 'uuid'],
        ], [
            'id_produit.required' => 'Sélectionnez un produit précis dans les résultats.',
            'prix_vente_unitaire.gte' => 'Le prix de vente doit respecter la règle actuelle et rester au moins égal au prix d’achat.',
        ]);

        $cacheKey = 'approvisionnement:'.$request->user()->getAuthIdentifier().':'.$validated['cle_soumission'];
        if (! Cache::add($cacheKey, true, now()->addMinutes(30))) {
            return back()->withInput()->with('error', 'Cet approvisionnement a déjà été enregistré.');
        }

        try {
            $approvisionnements->enregistrer($validated);
        } catch (\Throwable $exception) {
            Cache::forget($cacheKey);
            throw $exception;
        }

        return redirect()->route('stock.index')->with('success', 'Approvisionnement enregistré avec succès.');
    }
}
