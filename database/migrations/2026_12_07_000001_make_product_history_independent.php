<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('detail_historiques', 'nom_produit')) {
            Schema::table('detail_historiques', fn (Blueprint $table) => $table->string('nom_produit', 255)->nullable());
        }

        if (! Schema::hasColumn('detail_devis', 'id_produit')) {
            Schema::table('detail_devis', fn (Blueprint $table) => $table->unsignedBigInteger('id_produit')->nullable());
        }

        foreach (['nom_produit', 'nom_fournisseur'] as $column) {
            if (! Schema::hasColumn('gestion_stocks', $column)) {
                Schema::table('gestion_stocks', fn (Blueprint $table) => $table->string($column, 255)->nullable());
            }
        }

        $this->backfillProductNames('detail_historiques', 'id_detail');
        $this->backfillProductNames('detail_ventes', 'id_detail');
        $this->backfillProductNames('detail_factures', 'id_detail');
        $this->backfillStockSnapshots();

        foreach (['detail_historiques', 'detail_ventes', 'detail_devis', 'detail_factures', 'gestion_stocks'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'id_produit')) {
                continue;
            }

            foreach (Schema::getForeignKeys($tableName) as $foreignKey) {
                if (in_array('id_produit', $foreignKey['columns'], true)) {
                    $constraint = DB::connection()->getDriverName() === 'sqlite'
                        ? ['id_produit']
                        : $foreignKey['name'];
                    Schema::table($tableName, fn (Blueprint $table) => $table->dropForeign($constraint));
                }
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->unsignedBigInteger('id_produit')->nullable()->change();
                $table->foreign('id_produit', $tableName.'_id_produit_foreign')
                    ->references('id_produit')->on('produits')->nullOnDelete();
            });
        }
    }

    private function backfillProductNames(string $tableName, string $primaryKey): void
    {
        if (! Schema::hasColumn($tableName, 'nom_produit')) {
            return;
        }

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
                    DB::table('gestion_stocks')->where('id_stock', $id)->whereNull('nom_fournisseur')->update(['nom_fournisseur' => $name]);
                }
            }, 'id_stock');
    }

    public function down(): void
    {
        // Snapshots and nullable product references are deliberately retained on rollback.
        // Dropping them would destroy the historical independence this migration establishes.
    }
};
