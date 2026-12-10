<?php

namespace App\Services;

use App\Models\DetailVente;
use App\Models\GestionStock;
use App\Models\Produit;
use App\Models\Vente;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VenteService
{
    public function create(array $data): Vente
    {
        return DB::transaction(function () use ($data) {
            $lines = $this->normalizeLines($data['produits']);
            $products = $this->lockProducts($lines);
            $this->assertAvailableStock($lines, $products);
            $amounts = $this->calculateAmounts($lines, $data['charges'] ?? 0, $data['taux_tva'] ?? 0);

            $sale = Vente::create([
                'nom_client' => $data['nom_client'] ?? '',
                'charges' => $this->money($data['charges'] ?? 0),
                ...$amounts,
            ]);

            $this->saveLines($sale, $lines, $products, collect());
            $this->adjustStock($sale, [], $this->stockQuantities($lines), $products, 'Vente');

            return $sale->load('details');
        }, 3);
    }

    public function update(Vente $sale, array $data): Vente
    {
        return DB::transaction(function () use ($sale, $data) {
            $sale = Vente::whereKey($sale->getKey())->lockForUpdate()->firstOrFail();
            $oldLines = $sale->details()->get()->keyBy('id_detail');
            $lines = $this->normalizeLines($data['produits']);
            $products = $this->lockProducts($lines, $oldLines);
            $oldStock = $this->stockQuantitiesFromDetails($oldLines);
            $newStock = $this->stockQuantities($lines);
            $this->assertRemovedProductLines($lines, $oldLines);
            $this->assertAvailableStock($lines, $products, $oldStock);
            $amounts = $this->calculateAmounts($lines, $data['charges'] ?? 0, $data['taux_tva'] ?? 0);

            $sale->details()->delete();
            $sale->update([
                'nom_client' => $data['nom_client'] ?? '',
                'charges' => $this->money($data['charges'] ?? 0),
                ...$amounts,
            ]);
            $this->saveLines($sale, $lines, $products, $oldLines);
            $this->adjustStock($sale, $oldStock, $newStock, $products, 'Modification vente');

            return $sale->load('details');
        }, 3);
    }

    public function delete(Vente $sale): void
    {
        DB::transaction(function () use ($sale) {
            $sale = Vente::whereKey($sale->getKey())->lockForUpdate()->firstOrFail();
            $details = $sale->details()->get();
            $products = $this->lockProducts([], $details);
            $oldStock = $this->stockQuantitiesFromDetails($details);

            $this->adjustStock($sale, $oldStock, [], $products, 'Annulation vente');
            $sale->delete();
        }, 3);
    }

    /** @return array<int, array<string, mixed>> */
    private function normalizeLines(array $lines): array
    {
        return array_values(array_map(function (array $line) {
            $type = $line['type_ligne'];
            $productId = $type === 'stock' && ! empty($line['id_produit']) ? (int) $line['id_produit'] : null;
            $name = $type === 'libre' ? trim($line['nom_produit_libre']) : null;

            return [
                'id_detail' => isset($line['id_detail']) ? (int) $line['id_detail'] : null,
                'type_ligne' => $type,
                'id_produit' => $productId,
                'nom_produit_libre' => $name,
                'nom_produit' => $name,
                'quantite' => (int) $line['quantite'],
                'prix_vente' => $this->money($line['prix_unitaire']),
            ];
        }, $lines));
    }

    private function lockProducts(array $newLines, Collection $oldLines = new Collection()): Collection
    {
        $ids = collect($newLines)->pluck('id_produit')->filter()->merge($oldLines->pluck('id_produit')->filter())->unique()->sort()->values();

        if ($ids->isEmpty()) return collect();

        return Produit::withTrashed()->whereIn('id_produit', $ids)->orderBy('id_produit')->lockForUpdate()->get()->keyBy('id_produit');
    }

    private function assertAvailableStock(array $lines, Collection $products, array $oldStock = []): void
    {
        foreach ($this->stockQuantities($lines) as $productId => $required) {
            $product = $products->get($productId);
            if (! $product) throw new DomainException('Un produit sélectionné n’existe plus.');
            if ($product->trashed() && $required > ($oldStock[$productId] ?? 0)) {
                throw new DomainException("Le produit « {$product->nom_produit} » n’est plus actif dans le catalogue.");
            }

            $available = $product->quantite_stock + ($oldStock[$productId] ?? 0);
            if ($required > $available) {
                throw new DomainException("Stock insuffisant pour « {$product->nom_produit} ». Disponible : {$available} — Demandé : {$required}.");
            }
        }
    }

    private function assertRemovedProductLines(array $lines, Collection $oldLines): void
    {
        foreach ($lines as $line) {
            if ($line['type_ligne'] !== 'stock' || $line['id_produit'] !== null) continue;

            $previous = $oldLines->get($line['id_detail']);
            if (! $previous || $previous->type_ligne !== 'stock' || $previous->id_produit !== null) {
                throw new DomainException('Sélectionnez un produit actif du catalogue pour cette ligne.');
            }
            if ($line['quantite'] > $previous->quantite) {
                throw new DomainException('La quantité ne peut pas être augmentée : le produit historique a été supprimé du catalogue.');
            }
        }
    }

    private function calculateAmounts(array $lines, mixed $charges, mixed $rate): array
    {
        $lineCents = 0;
        foreach ($lines as $line) {
            $lineCents += $this->cents($line['prix_vente']) * $line['quantite'];
        }

        $htCents = $lineCents + $this->cents($charges);
        $rateHundredths = (int) round(((float) $rate) * 100, 0, PHP_ROUND_HALF_UP);
        $vatCents = intdiv($htCents * $rateHundredths + 5000, 10000);
        $ttcCents = $htCents + $vatCents;

        return [
            'montant_ht' => $this->fromCents($htCents),
            'taux_tva' => $this->money($rate),
            'montant_tva' => $this->fromCents($vatCents),
            'montant_ttc' => $this->fromCents($ttcCents),
            'montant_total' => $this->fromCents($ttcCents),
        ];
    }

    private function saveLines(Vente $sale, array $lines, Collection $products, Collection $oldLines): void
    {
        foreach ($lines as $line) {
            $previous = $line['id_detail'] ? $oldLines->get($line['id_detail']) : null;
            if ($line['type_ligne'] === 'stock' && $line['id_produit'] === null) {
                if (! $previous || $previous->type_ligne !== 'stock' || $previous->id_produit !== null) {
                    throw new DomainException('Cette ligne ne correspond pas à un produit historique supprimé.');
                }
                $name = $previous->nom_produit;
                $line['nom_produit_libre'] = null;
            } else {
                $name = $line['type_ligne'] === 'stock'
                    ? $products->get($line['id_produit'])?->nom_produit
                    : $line['nom_produit_libre'];
            }

            DetailVente::create([
                'id_vente' => $sale->id_vente,
                'id_produit' => $line['id_produit'],
                'nom_produit' => $name,
                'nom_produit_libre' => $line['nom_produit_libre'],
                'type_ligne' => $line['type_ligne'],
                'quantite' => $line['quantite'],
                'prix_vente' => $line['prix_vente'],
                'prix_total' => $this->fromCents($this->cents($line['prix_vente']) * $line['quantite']),
            ]);
        }
    }

    private function adjustStock(Vente $sale, array $old, array $new, Collection $products, string $reason): void
    {
        foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $productId) {
            $difference = ($new[$productId] ?? 0) - ($old[$productId] ?? 0);
            if ($difference === 0) continue;

            $product = $products->get($productId);
            if (! $product) throw new DomainException('Un produit lié à cette vente est introuvable.');

            if ($difference > 0) $product->decrement('quantite_stock', $difference);
            else $product->increment('quantite_stock', abs($difference));

            GestionStock::create([
                'id_produit' => $productId,
                'nom_produit' => $product->nom_produit,
                'nom_fournisseur' => $product->fournisseur?->nom_ste,
                'type_achat' => $product->type_achat,
                'id_vente' => $sale->id_vente,
                'type_mouvement' => $difference > 0 ? 'SORTIE' : 'ENTREE',
                'quantite' => abs($difference),
                'description' => "{$reason} #{$sale->id_vente} — {$sale->nom_client}",
            ]);
        }
    }

    private function stockQuantities(array $lines): array
    {
        $quantities = [];
        foreach ($lines as $line) {
            if ($line['type_ligne'] === 'stock' && $line['id_produit'] !== null) {
                $quantities[$line['id_produit']] = ($quantities[$line['id_produit']] ?? 0) + $line['quantite'];
            }
        }
        return $quantities;
    }

    private function stockQuantitiesFromDetails(Collection $details): array
    {
        $quantities = [];
        foreach ($details->where('type_ligne', 'stock') as $detail) {
            if ($detail->id_produit) $quantities[$detail->id_produit] = ($quantities[$detail->id_produit] ?? 0) + $detail->quantite;
        }
        return $quantities;
    }

    private function money(mixed $amount): string
    {
        return $this->fromCents($this->cents($amount));
    }

    private function cents(mixed $amount): int
    {
        return (int) round(((float) $amount) * 100, 0, PHP_ROUND_HALF_UP);
    }

    private function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
