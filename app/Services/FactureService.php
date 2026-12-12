<?php

namespace App\Services;

use App\Models\DetailFacture;
use App\Models\Facture;
use App\Models\GestionStock;
use App\Models\Produit;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FactureService
{
    private const MAX_AMOUNT_CENTS = 999999999999;
    private const MAX_STOCK = 2147483647;

    public function create(array $data): Facture
    {
        return DB::transaction(function () use ($data) {
            $lines = $this->prepareLines($data['produits']);
            $products = $this->lockProducts($lines);
            $newQuantities = $this->stockQuantitiesFromLines($lines);
            $this->assertStockAvailability($lines, $products, [], null);
            $amounts = $this->calculateAmounts($lines, $data['charges'] ?? 0, $data['taux_tva'] ?? 0);

            $invoice = Facture::create([
                'num_facture' => trim($data['num_facture']),
                'nom_client' => $this->nullableTrim($data['nom_client'] ?? null),
                'ice' => $this->nullableTrim($data['ice'] ?? null),
                'date_facture' => $data['date_facture'],
                'charges' => $this->money($data['charges'] ?? 0),
                'impact_stock' => true,
                ...$amounts,
            ]);

            $this->saveLines($invoice, $lines, $products);
            $this->applyStockChanges([], $newQuantities, $products, $invoice, 'Facture');

            return $invoice->load('details');
        }, 3);
    }

    public function update(Facture $invoice, array $data): Facture
    {
        return DB::transaction(function () use ($invoice, $data) {
            $invoice = Facture::whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();
            $oldDetails = $invoice->details()->get()->keyBy('id_detail');
            $lines = $this->prepareLines($data['produits']);
            $products = $this->lockProducts($lines, $oldDetails);
            $oldQuantities = $this->stockQuantitiesFromDetails($oldDetails->values());
            $newQuantities = $this->stockQuantitiesFromLines($lines);

            if ($invoice->impact_stock) {
                $this->assertStockAvailability($lines, $products, $oldQuantities, $oldDetails);
            }

            $amounts = $this->calculateAmounts($lines, $data['charges'] ?? 0, $data['taux_tva'] ?? 0);
            $invoice->update([
                'num_facture' => trim($data['num_facture']),
                'nom_client' => $this->nullableTrim($data['nom_client'] ?? null),
                'ice' => $this->nullableTrim($data['ice'] ?? null),
                'date_facture' => $data['date_facture'],
                'charges' => $this->money($data['charges'] ?? 0),
                ...$amounts,
            ]);

            $invoice->details()->delete();
            $this->saveLines($invoice, $lines, $products, $oldDetails);

            if ($invoice->impact_stock) {
                $this->applyStockChanges($oldQuantities, $newQuantities, $products, $invoice, 'Modification facture');
            }

            return $invoice->load('details');
        }, 3);
    }

    public function delete(Facture $invoice): bool
    {
        return DB::transaction(function () use ($invoice) {
            $invoice = Facture::whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();
            $details = $invoice->details()->get();
            $stockNotFullyRestorable = $invoice->impact_stock && $details->contains(fn (DetailFacture $detail) =>
                $detail->type_ligne === 'stock' && $detail->id_produit === null
            );

            if ($invoice->impact_stock) {
                $oldQuantities = $this->stockQuantitiesFromDetails($details);
                $products = $this->lockProducts([], $details->keyBy('id_detail'));
                $this->applyStockChanges($oldQuantities, [], $products, $invoice, 'Annulation facture');
            }

            $invoice->delete();

            return $stockNotFullyRestorable;
        }, 3);
    }

    private function prepareLines(array $lines): array
    {
        return array_values(array_map(function (array $line) {
            return [
                'id_detail' => isset($line['id_detail']) ? (int) $line['id_detail'] : null,
                'type_ligne' => $line['type_ligne'],
                'id_produit' => $line['type_ligne'] === 'stock' && ! empty($line['id_produit']) ? (int) $line['id_produit'] : null,
                'nom_produit_libre' => $line['type_ligne'] === 'libre' ? trim((string) ($line['nom_produit_libre'] ?? '')) : null,
                'quantite' => (int) $line['quantite'],
                'prix_vente' => $this->money($line['prix_unitaire']),
            ];
        }, $lines));
    }

    private function lockProducts(array $lines, ?Collection $oldDetails = null): Collection
    {
        $ids = collect($lines)->pluck('id_produit')->filter()
            ->merge($oldDetails ? $oldDetails->pluck('id_produit')->filter() : collect())
            ->unique()->sort()->values();

        return $ids->isEmpty()
            ? collect()
            : Produit::withTrashed()->whereIn('id_produit', $ids)->orderBy('id_produit')->lockForUpdate()->get()->keyBy('id_produit');
    }

    private function assertStockAvailability(array $lines, Collection $products, array $oldQuantities, ?Collection $oldDetails): void
    {
        $requested = [];
        foreach ($lines as $line) {
            if ($line['type_ligne'] !== 'stock') continue;

            if ($line['id_produit'] === null) {
                $previous = $oldDetails?->get($line['id_detail']);
                if ($previous && $previous->type_ligne === 'stock' && $previous->id_produit === null) {
                    if ($line['quantite'] > $previous->quantite) {
                        throw new DomainException('La quantité ne peut pas être augmentée : le produit historique a été supprimé du catalogue.');
                    }
                    continue;
                }
                throw new DomainException('Sélectionnez un produit précis du catalogue pour cette ligne.');
            }

            $product = $products->get($line['id_produit']);
            $previous = $oldDetails?->get($line['id_detail']);
            $sameHistorical = $previous && $previous->type_ligne === 'stock'
                && (int) $previous->id_produit === (int) $line['id_produit'];
            if (! $product || ($product->trashed() && ! $sameHistorical)) {
                throw new DomainException('Un produit sélectionné n’est plus disponible dans le catalogue.');
            }

            $requested[$line['id_produit']] = ($requested[$line['id_produit']] ?? 0) + $line['quantite'];
        }

        foreach ($requested as $productId => $quantity) {
            $product = $products->get($productId);
            $available = (int) $product->quantite_stock + (int) ($oldQuantities[$productId] ?? 0);
            if ($quantity > $available) {
                throw new DomainException("Stock insuffisant pour {$product->nom_produit} #{$product->id_produit} : {$available} unité(s) disponible(s).");
            }
        }
    }

    private function stockQuantitiesFromLines(array $lines): array
    {
        $quantities = [];
        foreach ($lines as $line) {
            if ($line['type_ligne'] === 'stock' && $line['id_produit'] !== null) {
                $id = $line['id_produit'];
                $quantities[$id] = ($quantities[$id] ?? 0) + $line['quantite'];
            }
        }
        return $quantities;
    }

    private function stockQuantitiesFromDetails(iterable $details): array
    {
        $quantities = [];
        foreach ($details as $detail) {
            if ($detail->type_ligne === 'stock' && $detail->id_produit !== null) {
                $id = (int) $detail->id_produit;
                $quantities[$id] = ($quantities[$id] ?? 0) + (int) $detail->quantite;
            }
        }
        return $quantities;
    }

    private function applyStockChanges(array $old, array $new, Collection $products, Facture $invoice, string $reason): void
    {
        foreach (array_unique(array_merge(array_keys($old), array_keys($new))) as $productId) {
            $difference = (int) ($new[$productId] ?? 0) - (int) ($old[$productId] ?? 0);
            if ($difference === 0) continue;

            $product = $products->get($productId);
            if (! $product) continue; // The FK was set to NULL after a permanent catalogue deletion.

            if ($difference > 0) {
                if ($product->quantite_stock < $difference) {
                    throw new DomainException("Stock insuffisant pour {$product->nom_produit} #{$product->id_produit}.");
                }
                $product->quantite_stock -= $difference;
                $movementType = 'SORTIE';
            } else {
                $restore = abs($difference);
                if ($product->quantite_stock > self::MAX_STOCK - $restore) {
                    throw new DomainException('La restauration dépasserait la capacité maximale du stock.');
                }
                $product->quantite_stock += $restore;
                $movementType = 'ENTREE';
            }
            $product->save();

            GestionStock::create([
                'id_produit' => $product->id_produit,
                'nom_produit' => $product->nom_produit,
                'id_fournisseur' => $product->id_fournisseur,
                'nom_fournisseur' => $product->fournisseur?->nom_ste,
                'type_achat' => $product->type_achat,
                'id_facture' => $invoice->id_facture,
                'type_mouvement' => $movementType,
                'quantite' => abs($difference),
                'prix_achat_unitaire' => $product->prix_unitaire,
                'prix_vente_unitaire' => $product->prix_vente,
                'description' => $reason.' '.$invoice->num_facture,
            ]);
        }
    }

    private function calculateAmounts(array $lines, mixed $charges, mixed $rate): array
    {
        $linesCents = 0;
        foreach ($lines as $line) {
            $unitCents = $this->cents($line['prix_vente']);
            if ($unitCents > intdiv(self::MAX_AMOUNT_CENTS, $line['quantite'])) {
                throw new DomainException('Le montant d’une ligne dépasse la limite autorisée.');
            }
            $lineTotal = $unitCents * $line['quantite'];
            if ($linesCents > self::MAX_AMOUNT_CENTS - $lineTotal) {
                throw new DomainException('Le total de la facture dépasse la limite autorisée.');
            }
            $linesCents += $lineTotal;
        }

        $chargeCents = $this->cents($charges);
        if ($linesCents > self::MAX_AMOUNT_CENTS - $chargeCents) {
            throw new DomainException('Le montant HT dépasse la limite autorisée.');
        }
        $htCents = $linesCents + $chargeCents;
        $rateHundredths = (int) round(((float) $rate) * 100, 0, PHP_ROUND_HALF_UP);
        $vatCents = intdiv($htCents * $rateHundredths + 5000, 10000);
        if ($htCents > self::MAX_AMOUNT_CENTS - $vatCents) {
            throw new DomainException('Le montant TTC dépasse la limite autorisée.');
        }
        $ttcCents = $htCents + $vatCents;

        return [
            'montant_ht' => $this->fromCents($htCents),
            'taux_tva' => $this->money($rate),
            'montant_tva' => $this->fromCents($vatCents),
            'montant_ttc' => $this->fromCents($ttcCents),
            'montant_total' => $this->fromCents($ttcCents),
        ];
    }

    private function saveLines(Facture $invoice, array $lines, Collection $products, ?Collection $oldDetails = null): void
    {
        foreach ($lines as $line) {
            $previous = $oldDetails?->get($line['id_detail']);
            $sameHistorical = $previous && $line['type_ligne'] === 'stock'
                && $previous->type_ligne === 'stock'
                && (($previous->id_produit === null && $line['id_produit'] === null)
                    || ($previous->id_produit !== null && $line['id_produit'] !== null && (int) $previous->id_produit === $line['id_produit']));

            if ($line['type_ligne'] === 'stock') {
                if ($line['id_produit'] === null && $sameHistorical) {
                    $name = $previous->nom_produit;
                    $productType = $previous->type_achat;
                } else {
                    $product = $products->get($line['id_produit']);
                    if (! $product || ($product->trashed() && ! $sameHistorical)) {
                        throw new DomainException('Un produit sélectionné n’est plus disponible dans le catalogue.');
                    }
                    $name = $sameHistorical ? $previous->nom_produit : $product->nom_produit;
                    $productType = $sameHistorical && $previous->type_achat !== null ? $previous->type_achat : $product->type_achat;
                }
                $freeName = null;
            } else {
                $name = $line['nom_produit_libre'];
                $freeName = $line['nom_produit_libre'];
                $productType = null;
            }

            DetailFacture::create([
                'id_facture' => $invoice->id_facture,
                'id_produit' => $line['id_produit'],
                'nom_produit' => $name,
                'nom_produit_libre' => $freeName,
                'type_ligne' => $line['type_ligne'],
                'type_achat' => $productType,
                'quantite' => $line['quantite'],
                'prix_vente' => $line['prix_vente'],
                'prix_total' => $this->fromCents($this->cents($line['prix_vente']) * $line['quantite']),
            ]);
        }
    }

    private function nullableTrim(?string $value): ?string
    {
        $value = trim((string) $value);
        return $value === '' ? null : $value;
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
