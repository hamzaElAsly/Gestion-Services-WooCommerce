<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Backfill values for records created before the sales form changes. */
    public function up(): void
    {
        foreach (['ventes', 'detail_ventes'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new \RuntimeException("Required sales table [{$table}] is missing.");
            }
        }

        if (! Schema::hasColumn('ventes', 'montant_total')) {
            throw new \RuntimeException('The legacy sales table has no montant_total column; historical totals cannot be reconstructed safely.');
        }

        $this->ensureColumn('ventes', 'charges', fn (Blueprint $table) => $table->decimal('charges', 10, 2)->default(0));
        $this->ensureColumn('ventes', 'montant_ht', fn (Blueprint $table) => $table->decimal('montant_ht', 12, 2)->nullable());
        $this->ensureColumn('ventes', 'taux_tva', fn (Blueprint $table) => $table->decimal('taux_tva', 5, 2)->default(0));
        $this->ensureColumn('ventes', 'montant_tva', fn (Blueprint $table) => $table->decimal('montant_tva', 12, 2)->default(0));
        $this->ensureColumn('ventes', 'montant_ttc', fn (Blueprint $table) => $table->decimal('montant_ttc', 12, 2)->nullable());

        $this->ensureColumn('detail_ventes', 'nom_produit_libre', fn (Blueprint $table) => $table->string('nom_produit_libre', 255)->nullable());
        $this->ensureColumn('detail_ventes', 'type_ligne', fn (Blueprint $table) => $table->enum('type_ligne', ['stock', 'libre'])->default('stock'));

        // Only fill absent values. Existing zero amounts and line classifications are valid historical data.
        DB::table('ventes')->whereNull('montant_ht')->update(['montant_ht' => DB::raw('montant_total')]);
        DB::table('ventes')->whereNull('montant_ttc')->update(['montant_ttc' => DB::raw('montant_total')]);

        Schema::table('ventes', function (Blueprint $table) {
            $table->decimal('montant_ht', 12, 2)->default(0)->nullable(false)->change();
            $table->decimal('montant_ttc', 12, 2)->default(0)->nullable(false)->change();
        });
    }

    private function ensureColumn(string $tableName, string $columnName, callable $definition): void
    {
        if (! Schema::hasColumn($tableName, $columnName)) {
            Schema::table($tableName, $definition);
        }
    }

    public function down(): void
    {
        // The migration backfills legacy rows; rolling it back would discard sale data.
        // Keep it intentionally irreversible to protect existing installations.
    }
};
