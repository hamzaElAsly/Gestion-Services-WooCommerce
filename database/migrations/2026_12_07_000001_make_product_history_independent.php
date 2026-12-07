<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->backfillProductNames('detail_historiques', 'id_detail');
        $this->backfillProductNames('detail_ventes', 'id_detail');
        $this->backfillProductNames('detail_factures', 'id_detail');
        $this->backfillStockSnapshots();
    }

    private function backfillProductNames(string $tableName, string $primaryKey): void
    {
        DB::table($tableName)
            ->whereNotNull('id_produit')
            ->where(function ($query) {
                $query->whereNull('nom_produit')->orWhere('nom_produit', '');
            })
            ->orderBy($primaryKey)
            ->chunkById(500, function ($rows) use ($tableName, $primaryKey) {
                $ids = $rows->pluck($primaryKey)->all();
                $names = DB::table($tableName.' as details')
                    ->join('produits', 'produits.id_produit', '=', 'details.id_produit')
                    ->whereIn('details.'.$primaryKey, $ids)
                    ->pluck('produits.nom_produit', 'details.'.$primaryKey);

                foreach ($names as $id => $name) {
                    DB::table($tableName)->where($primaryKey, $id)
                        ->where(function ($query) {
                            $query->whereNull('nom_produit')->orWhere('nom_produit', '');
                        })
                        ->update(['nom_produit' => $name]);
                }
            }, $primaryKey);
    }

    private function backfillStockSnapshots(): void
    {
        DB::table('gestion_stocks')
            ->whereNotNull('id_produit')
            ->where(function ($query) {
                $query->whereNull('nom_produit')->orWhere('nom_produit', '');
            })
            ->orderBy('id_stock')
            ->chunkById(500, function ($rows) {
                $ids = $rows->pluck('id_stock')->all();
                $snapshots = DB::table('gestion_stocks as movements')
                    ->join('produits', 'produits.id_produit', '=', 'movements.id_produit')
                    ->leftJoin('fournisseurs', 'fournisseurs.id_fournisseur', '=', 'movements.id_fournisseur')
                    ->whereIn('movements.id_stock', $ids)
                    ->get([
                        'movements.id_stock',
                        'produits.nom_produit',
                        'fournisseurs.nom_ste as nom_fournisseur',
                    ]);

                foreach ($snapshots as $snapshot) {
                    $values = [];
                    if ($snapshot->nom_produit !== null) $values['nom_produit'] = $snapshot->nom_produit;
                    if ($snapshot->nom_fournisseur !== null) $values['nom_fournisseur'] = $snapshot->nom_fournisseur;
                    if ($values !== []) DB::table('gestion_stocks')->where('id_stock', $snapshot->id_stock)->update($values);
                }
            }, 'id_stock');

        DB::table('gestion_stocks')
            ->whereNotNull('id_fournisseur')
            ->whereNull('nom_fournisseur')
            ->orderBy('id_stock')
            ->chunkById(500, function ($rows) {
                $ids = $rows->pluck('id_stock')->all();
                $names = DB::table('gestion_stocks as movements')
                    ->join('fournisseurs', 'fournisseurs.id_fournisseur', '=', 'movements.id_fournisseur')
                    ->whereIn('movements.id_stock', $ids)
                    ->pluck('fournisseurs.nom_ste', 'movements.id_stock');

                foreach ($names as $id => $name) {
                    DB::table('gestion_stocks')->where('id_stock', $id)
                        ->whereNull('nom_fournisseur')->update(['nom_fournisseur' => $name]);
                }
            }, 'id_stock');
    }

    public function down(): void
    {
        // The snapshot backfill is intentionally irreversible to preserve history.
    }
};
