<?php

namespace App\Services;

use App\Models\DetailFacture;
use App\Models\Facture;
use App\Models\Produit;
use DomainException;
use Illuminate\Support\Facades\DB;

class FactureService
{
    private const MAX_AMOUNT_CENTS = 999999999999;

    public function create(array $data): Facture
    {
        return DB::transaction(function () use ($data) {
            $lines = $this->prepareLines($data['produits']);
            $products = $this->lockProducts($lines);
            $amounts = $this->calculateAmounts($lines, $data['charges'] ?? 0, $data['taux_tva'] ?? 0);

            $invoice = Facture::create([
                'num_facture' => trim($data['num_facture']),
                'nom_client' => $this->nullableTrim($data['nom_client'] ?? null),
                'ice' => $this->nullableTrim($data['ice'] ?? null),
                'date_facture' => $data['date_facture'],
                'charges' => $this->money($data['charges'] ?? 0),
                ...$amounts,
            ]);

            $this->saveLines($invoice, $lines, $products);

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

            return $invoice->load('details');
        }, 3);
    }

    private function prepareLines(array $lines): array
    {
        return array_values(array_map(function (array $line) {
            $type = $line['type_ligne'];
            $name = trim((string) ($line['nom_produit_libre'] ?? ''));

            return [
                'id_detail' => isset($line['id_detail']) ? (int) $line['id_detail'] : null,
                'type_ligne' => $type,
                'id_produit' => $type === 'stock' && ! empty($line['id_produit']) ? (int) $line['id_produit'] : null,
                'nom_produit_libre' => $type === 'libre' ? $name : null,
                'quantite' => (int) $line['quantite'],
                'prix_vente' => $this->money($line['prix_unitaire']),
            ];
        }, $lines));
    }

    private function lockProducts(array $lines, $oldDetails = null)
    {
        $ids = collect($lines)->pluck('id_produit')->filter()->merge(
            $oldDetails ? $oldDetails->pluck('id_produit')->filter() : collect()
        )->unique()->sort()->values();

        return $ids->isEmpty()
            ? collect()
            : Produit::withTrashed()->whereIn('id_produit', $ids)->orderBy('id_produit')->lockForUpdate()->get()->keyBy('id_produit');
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

    private function saveLines(Facture $invoice, array $lines, $products, $oldDetails = null): void
    {
        foreach ($lines as $line) {
            $previous = $oldDetails?->get($line['id_detail']);
            $sameProductId = $previous && (
                ($previous->id_produit === null && $line['id_produit'] === null)
                || ($previous->id_produit !== null && $line['id_produit'] !== null && (int) $previous->id_produit === (int) $line['id_produit'])
            );
            $sameHistoricalProduct = $previous
                && $line['type_ligne'] === 'stock'
                && $previous->type_ligne === 'stock'
                && $sameProductId;

            if ($line['type_ligne'] === 'stock') {
                $product = $products->get($line['id_produit']);
                if ($line['id_produit'] === null && $sameHistoricalProduct) {
                    $name = $previous->nom_produit;
                    $freeName = null;
                    $product = null;
                } else {
                    if (! $product || ($product->trashed() && ! $sameHistoricalProduct)) {
                        throw new DomainException('Un produit sélectionné n’est plus disponible dans le catalogue.');
                    }
                    $name = $sameHistoricalProduct ? $previous->nom_produit : $product->nom_produit;
                    $freeName = null;
                }
            } else {
                $name = $line['nom_produit_libre'];
                $freeName = $line['nom_produit_libre'];
            }

            DetailFacture::create([
                'id_facture' => $invoice->id_facture,
                'id_produit' => $line['id_produit'],
                'nom_produit' => $name,
                'nom_produit_libre' => $freeName,
                'type_ligne' => $line['type_ligne'],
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
