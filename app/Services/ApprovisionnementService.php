<?php

namespace App\Services;

use App\Models\GestionStock;
use App\Models\Produit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApprovisionnementService
{
    public function enregistrer(array $data): GestionStock
    {
        return DB::transaction(function () use ($data) {
            $produit = Produit::query()->whereKey($data['id_produit'])->lockForUpdate()->firstOrFail();
            $idFournisseur = isset($data['id_fournisseur']) ? (int) $data['id_fournisseur'] : null;

            if ($produit->id_fournisseur !== $idFournisseur) {
                throw ValidationException::withMessages([
                    'id_fournisseur' => 'Ce produit n’est pas associé au fournisseur sélectionné. Choisissez un produit correspondant ou créez un produit distinct.',
                ]);
            }

            $quantite = (int) $data['quantite'];
            if ($produit->quantite_stock > 2147483647 - $quantite) {
                throw ValidationException::withMessages([
                    'quantite' => 'Cette quantité dépasse la capacité de stock autorisée.',
                ]);
            }

            $produit->quantite_stock += $quantite;
            $produit->prix_unitaire = $data['prix_achat_unitaire'];
            $produit->prix_vente = $data['prix_vente_unitaire'];
            $produit->save();

            return GestionStock::create([
                'id_produit' => $produit->id_produit,
                'nom_produit' => $produit->nom_produit,
                'nom_fournisseur' => $produit->fournisseur?->nom_ste,
                'id_fournisseur' => $idFournisseur,
                'type_mouvement' => 'ENTREE',
                'quantite' => $quantite,
                'prix_achat_unitaire' => $data['prix_achat_unitaire'],
                'prix_vente_unitaire' => $data['prix_vente_unitaire'],
                'description' => $data['description'] ?? 'Approvisionnement fournisseur',
            ]);
        }, 3);
    }
}
