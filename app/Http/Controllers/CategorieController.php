<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use Illuminate\Http\Request;

class CategorieController extends Controller
{
    public function index(Request $request)
    {
        $query = Categorie::withCount(['produits' => fn ($products) => $products->withTrashed()]);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nom_categorie', 'LIKE', "%{$request->search}%")
                    ->orWhere('description', 'LIKE', "%{$request->search}%");
            });
        }

        $categories = $query->orderBy('nom_categorie')->paginate(10)->withQueryString();
        $totalCategories = Categorie::count();
        $categoriesWithProducts = Categorie::whereHas('produits', fn ($products) => $products->withTrashed())->count();
        $emptyCategories = $totalCategories - $categoriesWithProducts;

        return view('Categories.Index', compact('categories', 'totalCategories', 'categoriesWithProducts', 'emptyCategories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nom_categorie' => 'required|string|max:255|unique:categories,nom_categorie',
            'description' => 'nullable|string|max:10000',
        ], [
            'nom_categorie.required' => 'Le nom de la catégorie est obligatoire.',
            'nom_categorie.unique' => 'Cette catégorie existe déjà.',
        ]);

        Categorie::create($validated);

        return redirect()->route('categories.index')
            ->with('success', 'Catégorie ajoutée avec succès.');
    }

    public function update(Request $request, Categorie $categorie)
    {
        $validated = $request->validate([
            'nom_categorie' => 'required|string|max:255|unique:categories,nom_categorie,' . $categorie->id_categorie . ',id_categorie',
            'description' => 'nullable|string|max:10000',
        ]);

        $categorie->update($validated);

        return redirect()->route('categories.index')
            ->with('success', 'Catégorie modifiée avec succès.');
    }

    public function destroy(Categorie $categorie)
    {
        if ($categorie->produits()->withTrashed()->exists()) {
            return redirect()->route('categories.index')
                ->with('error', 'Impossible de supprimer cette catégorie, car elle contient des produits associés.');
        }

        $categorie->delete();

        return redirect()->route('categories.index')
            ->with('success', 'Catégorie supprimée avec succès.');
    }
}
