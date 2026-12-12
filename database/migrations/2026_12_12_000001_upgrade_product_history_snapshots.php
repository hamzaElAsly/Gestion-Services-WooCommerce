<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PRODUCT_HISTORY_TABLES = [
        'detail_historiques',
        'detail_ventes',
        'detail_devis',
        'detail_factures',
        'gestion_stocks',
    ];

    public function up(): void
    {
        $this->ensureSnapshotColumns();
        $this->backfillHistoricalNames();

        foreach (self::PRODUCT_HISTORY_TABLES as $tableName) {
            $this->ensureNullableProductReference($tableName);
        }
    }

    private function ensureSnapshotColumns(): void
    {
        foreach (['detail_historiques', 'gestion_stocks'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                throw new \RuntimeException("Required history table [{$tableName}] does not exist.");
            }
        }

        if (! Schema::hasColumn('detail_historiques', 'nom_produit')) {
            Schema::table('detail_historiques', fn (Blueprint $table) => $table->string('nom_produit', 255)->nullable());
        }

        if (! Schema::hasColumn('detail_devis', 'id_produit')) {
            Schema::table('detail_devis', fn (Blueprint $table) => $table->foreignId('id_produit')->nullable());
        }

        foreach (['nom_produit', 'nom_fournisseur'] as $column) {
            if (! Schema::hasColumn('gestion_stocks', $column)) {
                Schema::table('gestion_stocks', fn (Blueprint $table) => $table->string($column, 255)->nullable());
            }
        }
    }

    private function backfillHistoricalNames(): void
    {
        foreach ([
            ['detail_historiques', 'id_detail'],
            ['detail_ventes', 'id_detail'],
            ['detail_devis', 'id'],
            ['detail_factures', 'id_detail'],
        ] as [$tableName, $primaryKey]) {
            $this->backfillProductName($tableName, $primaryKey);
        }

        $this->backfillStockSnapshots();
    }

    private function backfillProductName(string $tableName, string $primaryKey): void
    {
        if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'nom_produit')) {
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

                    if ($values !== []) {
                        DB::table('gestion_stocks')->where('id_stock', $snapshot->id_stock)->update($values);
                    }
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

    private function ensureNullableProductReference(string $tableName): void
    {
        if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'id_produit')) {
            throw new \RuntimeException("Product history reference [{$tableName}.id_produit] is missing.");
        }

        $foreignKeys = collect(Schema::getForeignKeys($tableName))
            ->filter(fn (array $key) => ($key['columns'] ?? []) === ['id_produit']);
        $alreadySetNull = $foreignKeys->contains(fn (array $key) =>
            ($key['foreign_table'] ?? null) === 'produits'
            && strtolower((string) ($key['on_delete'] ?? '')) === 'set null'
        );

        $column = collect(Schema::getColumns($tableName))->firstWhere('name', 'id_produit');
        if ($alreadySetNull && ($column['nullable'] ?? false)) {
            return;
        }

        foreach ($foreignKeys as $foreignKey) {
            $constraint = DB::connection()->getDriverName() === 'sqlite'
                ? ['id_produit']
                : $foreignKey['name'];
            Schema::table($tableName, fn (Blueprint $table) => $table->dropForeign($constraint));
        }

        if (! ($column['nullable'] ?? false)) {
            Schema::table($tableName, fn (Blueprint $table) => $table->unsignedBigInteger('id_produit')->nullable()->change());
        }

        Schema::table($tableName, function (Blueprint $table) use ($tableName) {
            $table->foreign('id_produit', $tableName.'_id_produit_foreign')
                ->references('id_produit')->on('produits')->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Keep nullable references and snapshots on rollback; reverting them can destroy history.
    }
};
