<?php

namespace App\Http\Controllers;

use App\Models\Fournisseur;
use App\Models\GestionStock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FournisseurController extends Controller
{
    public function index(Request $request)
    {
        $query = Fournisseur::query()
            ->withCount(['produits' => fn (Builder $query) => $query->withTrashed()])
            ->withCount(['approvisionnements' => fn (Builder $query) => $query->where('type_mouvement', 'ENTREE')]);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where(fn (Builder $q) => $q->where('nom_ste', 'like', "%{$search}%")
                ->orWhere('telephone', 'like', "%{$search}%"));
        }

        $fournisseurs = $query->orderBy('nom_ste')->paginate(15)->withQueryString();
        $stats = [
            'total' => Fournisseur::count(),
            'associes' => Fournisseur::whereHas('produits', fn (Builder $q) => $q->withTrashed())->count(),
            'produits' => DB::table('produits')->whereNotNull('id_fournisseur')->count(),
            'approvisionnements' => GestionStock::whereNotNull('id_fournisseur')->where('type_mouvement', 'ENTREE')->count(),
        ];

        return view('Fournisseurs.Index', compact('fournisseurs', 'stats'));
    }

    public function store(Request $request)
    {
        $validated = $this->validerFournisseur($request);
        Fournisseur::create($validated);

        return redirect()->route('fournisseurs.index')->with('success', 'Fournisseur ajouté avec succès.');
    }

    public function quickStore(Request $request)
    {
        $fournisseur = Fournisseur::create($this->validerFournisseur($request));

        return response()->json([
            'id' => $fournisseur->id_fournisseur,
            'nom_ste' => $fournisseur->nom_ste,
            'message' => 'Fournisseur ajouté avec succès.',
        ], 201);
    }

    public function show(Request $request, Fournisseur $fournisseur)
    {
        $produitQuery = $fournisseur->produits()->with('categorie');
        if ($request->filled('product_search')) {
            $produitQuery->where('nom_produit', 'like', '%'.trim($request->string('product_search')->toString()).'%');
        }
        $produits = $produitQuery->orderBy('nom_produit')->paginate(10, ['*'], 'product_page')->withQueryString();

        $approQuery = $fournisseur->approvisionnements()
            ->with('produit.categorie')
            ->where('type_mouvement', 'ENTREE')
            ->where(function (Builder $query) {
                $query->whereNull('description')->orWhere('description', 'not like', 'Ajustement manuel du stock%');
            });
        $filtres = $request->validate([
            'date_debut' => ['nullable', 'date_format:Y-m-d'],
            'date_fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_debut'],
            'supply_search' => ['nullable', 'string', 'max:150'],
        ]);
        $approQuery
            ->when($filtres['date_debut'] ?? null, fn (Builder $q, string $date) => $q->whereDate('date_mouvement', '>=', $date))
            ->when($filtres['date_fin'] ?? null, fn (Builder $q, string $date) => $q->whereDate('date_mouvement', '<=', $date))
            ->when($filtres['supply_search'] ?? null, fn (Builder $q, string $name) => $q->where(function (Builder $search) use ($name) {
                $search->where('nom_produit', 'like', "%{$name}%")
                    ->orWhereHas('produit', fn (Builder $p) => $p->where('nom_produit', 'like', "%{$name}%"));
            }));
        $approvisionnements = $approQuery->orderByDesc('date_mouvement')->paginate(10, ['*'], 'supply_page')->withQueryString();

        $tousApprovisionnements = $fournisseur->approvisionnements()->where('type_mouvement', 'ENTREE')
            ->where(function (Builder $query) {
                $query->whereNull('description')->orWhere('description', 'not like', 'Ajustement manuel du stock%');
            });
        $stats = [
            'produits' => $fournisseur->produits()->count(),
            'stock' => (int) $fournisseur->produits()->sum('quantite_stock'),
            'approvisionnements' => (clone $tousApprovisionnements)->count(),
            'achats' => (float) (clone $tousApprovisionnements)->whereNotNull('prix_achat_unitaire')
                ->sum(DB::raw('quantite * prix_achat_unitaire')),
            'sans_prix' => (clone $tousApprovisionnements)->whereNull('prix_achat_unitaire')->count(),
        ];

        return view('Fournisseurs.Show', compact('fournisseur', 'produits', 'approvisionnements', 'stats'));
    }

    public function update(Request $request, Fournisseur $fournisseur)
    {
        $fournisseur->update($this->validerFournisseur($request, $fournisseur));

        return redirect()->back()->with('success', 'Fournisseur modifié avec succès.');
    }

    public function destroy(Fournisseur $fournisseur)
    {
        $hasProducts = $fournisseur->produits()->withTrashed()->exists();
        $hasMovements = $fournisseur->approvisionnements()->exists();

        if ($hasProducts || $hasMovements) {
            return redirect()->route('fournisseurs.index')->with('error',
                'Suppression impossible : ce fournisseur possède des produits ou des mouvements de stock associés.');
        }

        $fournisseur->delete();

        return redirect()->route('fournisseurs.index')->with('success', 'Fournisseur supprimé avec succès.');
    }

    private function validerFournisseur(Request $request, ?Fournisseur $fournisseur = null): array
    {
        $request->merge([
            'nom_ste' => preg_replace('/\s+/u', ' ', trim((string) $request->input('nom_ste'))),
            'telephone' => trim((string) $request->input('telephone')) ?: null,
        ]);

        return $request->validate([
            'nom_ste' => ['required', 'string', 'max:255', Rule::unique('fournisseurs', 'nom_ste')->ignore($fournisseur?->id_fournisseur, 'id_fournisseur')],
            'telephone' => ['nullable', 'string', 'max:20'],
        ], [
            'nom_ste.required' => 'Le nom de la société est obligatoire.',
            'nom_ste.unique' => 'Un fournisseur portant ce nom existe déjà.',
        ]);
    }
}
