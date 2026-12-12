<?php

namespace App\Http\Controllers;

use App\Models\Facture;
use App\Models\Produit;
use App\Services\FactureService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class FactureController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date_debut' => ['nullable', 'date_format:Y-m-d'],
            'date_fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_debut'],
        ], [
            'date_debut.date_format' => 'La date de début est invalide.',
            'date_fin.date_format' => 'La date de fin est invalide.',
            'date_fin.after_or_equal' => 'La date de fin doit être postérieure ou égale à la date de début.',
        ]);

        $query = Facture::query()->withCount('details')->latest('date_facture')->latest('id_facture');
        if (! empty($filters['search'])) {
            $term = trim($filters['search']);
            $query->where(function ($builder) use ($term) {
                $builder->where('num_facture', 'like', "%{$term}%")
                    ->orWhere('nom_client', 'like', "%{$term}%")
                    ->orWhere('ice', 'like', "%{$term}%");
            });
        }
        if (! empty($filters['date_debut'])) $query->whereDate('date_facture', '>=', $filters['date_debut']);
        if (! empty($filters['date_fin'])) $query->whereDate('date_facture', '<=', $filters['date_fin']);

        $factures = $query->paginate(15)->withQueryString();
        $stats = Facture::query()->selectRaw('COUNT(*) as nombre, COALESCE(SUM(montant_ht), 0) as total_ht, COALESCE(SUM(montant_tva), 0) as total_tva, COALESCE(SUM(montant_ttc), 0) as total_ttc')->first();

        return view('factures.index', compact('factures', 'stats', 'filters'));
    }

    public function create(Request $request)
    {
        $lignesInitiales = old('produits', []);
        $source = $request->query('source') === 'stock' ? 'stock' : null;
        return view('factures.create', compact('lignesInitiales', 'source'));
    }

    public function store(Request $request, FactureService $factures)
    {
        $data = $this->validatedInvoice($request);
        $fromStock = $request->input('source') === 'stock';

        try {
            $invoice = $factures->create($data);
            if ($fromStock) {
                return redirect()->route('factures.show', $invoice)
                    ->with('success', 'Facture enregistrée avec succès.')
                    ->with('from_stock', true);
            }
            return redirect()->route('factures.show', $invoice)->with('success', 'Facture enregistrée avec succès.');
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        } catch (QueryException $exception) {
            report($exception);
            return back()->withInput()->with('error', 'Ce numéro de facture existe déjà ou les données n’ont pas pu être enregistrées.');
        } catch (Throwable $exception) {
            report($exception);
            return back()->withInput()->with('error', 'La facture n’a pas pu être enregistrée. Aucune vente ni aucun mouvement de stock n’a été créé.');
        }
    }

    public function show(Facture $facture)
    {
        $facture->load('details');
        return view('factures.show', compact('facture'));
    }

    public function edit(Facture $facture)
    {
        $facture->load('details');
        $lignesInitiales = old('produits', $facture->details->map(fn ($detail) => [
            'id_detail' => $detail->id_detail,
            'type_ligne' => $detail->type_ligne,
            'id_produit' => $detail->id_produit,
            'type_achat' => $detail->type_achat,
            'nom_produit' => $detail->nom_produit,
            'nom_produit_libre' => $detail->nom_produit_libre,
            'quantite' => $detail->quantite,
            'prix_unitaire' => $detail->prix_vente,
        ])->all());

        return view('factures.edit', compact('facture', 'lignesInitiales'));
    }

    public function update(Request $request, Facture $facture, FactureService $factures)
    {
        $data = $this->validatedInvoice($request, $facture);
        try {
            $factures->update($facture, $data);
            return redirect()->route('factures.show', $facture)->with('success', 'Facture mise à jour avec succès.');
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        } catch (QueryException $exception) {
            report($exception);
            return back()->withInput()->with('error', 'Ce numéro de facture existe déjà ou les données n’ont pas pu être enregistrées.');
        } catch (Throwable $exception) {
            report($exception);
            return back()->withInput()->with('error', 'La facture n’a pas pu être modifiée. Aucun changement n’a été conservé.');
        }
    }

    public function destroy(Facture $facture, FactureService $factures)
    {
        $stockNotFullyRestorable = $factures->delete($facture);

        return redirect()->route('factures.index')->with('success', $stockNotFullyRestorable
            ? 'Facture supprimée. Le stock des produits encore présents a été restauré ; celui du produit supprimé du catalogue ne pouvait pas l’être.'
            : 'Facture supprimée.');
    }

    public function pdf(Facture $facture, Request $request)
    {
        $facture->load('details');
        $pdf = Pdf::loadView('PDF.facture-commerciale', compact('facture'))->setPaper('a4', 'portrait');
        $filename = 'facture-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $facture->num_facture) . '.pdf';

        return $request->boolean('inline') ? $pdf->stream($filename) : $pdf->download($filename);
    }

    private function validatedInvoice(Request $request, ?Facture $facture = null): array
    {
        $request->merge([
            'num_facture' => $this->trimScalar($request->input('num_facture', '')),
            'nom_client' => $this->trimScalar($request->input('nom_client')),
            'ice' => $this->trimScalar($request->input('ice')),
            'charges' => $request->input('charges', 0),
            'taux_tva' => $request->input('taux_tva', 0),
        ]);

        return $request->validate([
            'num_facture' => ['required', 'string', 'max:50', Rule::unique('factures', 'num_facture')->ignore($facture?->id_facture, 'id_facture')],
            'nom_client' => ['nullable', 'string', 'max:150'],
            'ice' => ['nullable', 'string', 'regex:/^\d{15}$/'],
            'date_facture' => ['required', 'date_format:Y-m-d'],
            'charges' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'taux_tva' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'produits' => ['required', 'array', 'min:1'],
            'produits.*.id_detail' => ['nullable', 'integer', 'exists:detail_factures,id_detail'],
            'produits.*.type_ligne' => ['required', Rule::in(['stock', 'libre'])],
            'produits.*.id_produit' => ['nullable', 'integer', 'exists:produits,id_produit'],
            'produits.*.nom_produit_libre' => ['required_if:produits.*.type_ligne,libre', 'nullable', 'string', 'max:255'],
            'produits.*.quantite' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'produits.*.prix_unitaire' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
        ], [
            'num_facture.required' => 'Le numéro de facture est obligatoire.',
            'num_facture.unique' => 'Ce numéro de facture est déjà utilisé.',
            'ice.regex' => 'L’ICE doit contenir exactement 15 chiffres.',
            'produits.required' => 'Ajoutez au moins une ligne à la facture.',
            'produits.min' => 'Ajoutez au moins une ligne à la facture.',
            'produits.*.id_produit.required_if' => 'Sélectionnez un produit du catalogue.',
            'produits.*.nom_produit_libre.required_if' => 'Saisissez une désignation pour le produit libre.',
            'produits.*.quantite.min' => 'La quantité doit être supérieure à zéro.',
            'produits.*.prix_unitaire.min' => 'Le prix unitaire ne peut pas être négatif.',
        ]);
    }

    private function trimScalar(mixed $value): mixed
    {
        if (! is_scalar($value) && $value !== null) return $value;
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }
}
