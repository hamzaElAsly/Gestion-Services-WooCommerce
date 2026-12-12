<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'categories', 'produits', 'fournisseurs', 'gestion_stocks',
            'historiques', 'detail_historiques', 'devis', 'detail_devis',
        ] as $table) {
            if (! Schema::hasTable($table)) {
                throw new \RuntimeException("Required legacy table [{$table}] is missing after its create migration.");
            }
        }

        $this->ensureCategoryDefinition();
        $this->ensureNullableForeignId('produits', 'id_categorie');
        $this->ensureNullableForeignId('produits', 'id_fournisseur');
        $this->ensureForeignKey('produits', 'id_categorie', 'categories', 'id_categorie', 'restrict');
        $this->ensureForeignKey('produits', 'id_fournisseur', 'fournisseurs', 'id_fournisseur', 'restrict');

        $this->ensureColumn('historiques', 'tva', fn (Blueprint $table) => $table->decimal('tva', 5, 2)->default(0));
        $this->ensureColumn('detail_historiques', 'nom_produit', fn (Blueprint $table) => $table->string('nom_produit', 255)->nullable());
        $this->ensureNullableForeignId('detail_devis', 'id_produit');

        $this->ensureColumn('gestion_stocks', 'nom_produit', fn (Blueprint $table) => $table->string('nom_produit', 255)->nullable());
        $this->ensureNullableForeignId('gestion_stocks', 'id_fournisseur');
        $this->ensureColumn('gestion_stocks', 'nom_fournisseur', fn (Blueprint $table) => $table->string('nom_fournisseur', 255)->nullable());
        $this->ensureColumn('gestion_stocks', 'prix_achat_unitaire', fn (Blueprint $table) => $table->decimal('prix_achat_unitaire', 12, 2)->nullable());
        $this->ensureColumn('gestion_stocks', 'prix_vente_unitaire', fn (Blueprint $table) => $table->decimal('prix_vente_unitaire', 12, 2)->nullable());
        $this->ensureNullableForeignId('gestion_stocks', 'id_vente');
        $this->ensureForeignKey('gestion_stocks', 'id_fournisseur', 'fournisseurs', 'id_fournisseur', 'restrict');
        $this->ensureForeignKey('gestion_stocks', 'id_vente', 'ventes', 'id_vente', 'set null');
    }

    private function ensureCategoryDefinition(): void
    {
        $column = collect(Schema::getColumns('categories'))->firstWhere('name', 'nom_categorie');
        if (! $column) {
            throw new \RuntimeException('The categories table has no nom_categorie column; category names cannot be reconstructed safely.');
        } elseif (preg_match('/varchar\((\d+)\)/i', (string) ($column['type'] ?? ''), $matches)
            && (int) $matches[1] < 255) {
            Schema::table('categories', fn (Blueprint $table) => $table->string('nom_categorie', 255)->change());
        }

        $hasUniqueNameIndex = collect(Schema::getIndexes('categories'))->contains(fn (array $index) =>
            ($index['columns'] ?? []) === ['nom_categorie'] && ($index['unique'] ?? false)
        );

        if ($hasUniqueNameIndex) {
            return;
        }

        $duplicatesExist = DB::table('categories')
            ->select('nom_categorie')->groupBy('nom_categorie')->havingRaw('COUNT(*) > 1')->exists();

        if ($duplicatesExist) {
            throw new \RuntimeException('Duplicate category names prevent adding the unique index. No category rows were changed.');
        }

        Schema::table('categories', fn (Blueprint $table) => $table->unique('nom_categorie', 'categories_nom_categorie_unique'));
    }

    private function ensureColumn(string $table, string $column, callable $definition): bool
    {
        if (Schema::hasColumn($table, $column)) {
            return false;
        }

        Schema::table($table, $definition);

        return true;
    }

    private function ensureNullableForeignId(string $table, string $column): bool
    {
        $added = $this->ensureColumn($table, $column, fn (Blueprint $blueprint) => $blueprint->foreignId($column)->nullable());
        $definition = collect(Schema::getColumns($table))->firstWhere('name', $column);

        if ($added || ($definition['nullable'] ?? false)) {
            return $added;
        }

        foreach (collect(Schema::getForeignKeys($table))->filter(fn (array $key) => ($key['columns'] ?? []) === [$column]) as $foreignKey) {
            $constraint = DB::connection()->getDriverName() === 'sqlite' ? [$column] : $foreignKey['name'];
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropForeign($constraint));
        }

        Schema::table($table, fn (Blueprint $blueprint) => $blueprint->unsignedBigInteger($column)->nullable()->change());

        return true;
    }

    private function ensureForeignKey(string $table, string $column, string $referencedTable, string $referencedColumn, string $onDelete): void
    {
        $foreignKeys = collect(Schema::getForeignKeys($table))
            ->filter(fn (array $key) => ($key['columns'] ?? []) === [$column]);
        $isCorrect = $foreignKeys->contains(fn (array $key) =>
            ($key['foreign_table'] ?? null) === $referencedTable
            && ($key['foreign_columns'] ?? []) === [$referencedColumn]
            && strtolower((string) ($key['on_delete'] ?? '')) === $onDelete
        );

        if ($isCorrect && $foreignKeys->count() === 1) {
            return;
        }

        foreach ($foreignKeys as $foreignKey) {
            $constraint = DB::connection()->getDriverName() === 'sqlite' ? [$column] : $foreignKey['name'];
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropForeign($constraint));
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table, $column, $referencedTable, $referencedColumn, $onDelete) {
            $foreign = $blueprint->foreign($column, $table.'_'.$column.'_foreign')
                ->references($referencedColumn)->on($referencedTable);

            if ($onDelete === 'set null') {
                $foreign->nullOnDelete();
            } else {
                $foreign->restrictOnDelete();
            }
        });
    }

    public function down(): void
    {
        // Added snapshots and nullable fields are retained to avoid losing legacy history.
    }
};
