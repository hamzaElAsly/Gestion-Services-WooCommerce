<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Bring databases created before the sales form changes up to the current schema. */
    public function up(): void
    {
        if (! Schema::hasColumns('ventes', ['montant_ht', 'taux_tva', 'montant_tva', 'montant_ttc'])) {
            Schema::table('ventes', function (Blueprint $table) {
                if (! Schema::hasColumn('ventes', 'montant_ht')) $table->decimal('montant_ht', 12, 2)->default(0);
                if (! Schema::hasColumn('ventes', 'taux_tva')) $table->decimal('taux_tva', 5, 2)->default(0);
                if (! Schema::hasColumn('ventes', 'montant_tva')) $table->decimal('montant_tva', 12, 2)->default(0);
                if (! Schema::hasColumn('ventes', 'montant_ttc')) $table->decimal('montant_ttc', 12, 2)->default(0);
            });
            DB::table('ventes')->where('montant_ht', 0)->update(['montant_ht' => DB::raw('montant_total')]);
            DB::table('ventes')->where('montant_ttc', 0)->update(['montant_ttc' => DB::raw('montant_total')]);
        }

        if (Schema::hasTable('detail_ventes')) {
            Schema::table('detail_ventes', function (Blueprint $table) {
                if (! Schema::hasColumn('detail_ventes', 'nom_produit_libre')) $table->string('nom_produit_libre', 255)->nullable();
                if (! Schema::hasColumn('detail_ventes', 'type_ligne')) $table->enum('type_ligne', ['stock', 'libre'])->default('stock');
            });

            if (Schema::hasColumn('detail_ventes', 'id_produit')) {
                DB::table('detail_ventes')->whereNull('id_produit')->update(['type_ligne' => 'libre', 'nom_produit_libre' => DB::raw('nom_produit')]);
                $foreignKeys = collect(Schema::getForeignKeys('detail_ventes'));
                $productForeignKey = $foreignKeys->first(fn (array $key) => ($key['columns'] ?? []) === ['id_produit']);
                if ($productForeignKey && strtolower((string) ($productForeignKey['on_delete'] ?? '')) !== 'set null') {
                    Schema::table('detail_ventes', fn (Blueprint $table) => $table->dropForeign($productForeignKey['name']));
                    Schema::table('detail_ventes', function (Blueprint $table) {
                        $table->unsignedBigInteger('id_produit')->nullable()->change();
                        $table->foreign('id_produit')->references('id_produit')->on('produits')->nullOnDelete();
                    });
                }
            }
        }

        if (Schema::hasTable('gestion_stocks') && ! Schema::hasColumn('gestion_stocks', 'id_vente')) {
            Schema::table('gestion_stocks', function (Blueprint $table) {
                $table->foreignId('id_vente')->nullable()->constrained('ventes', 'id_vente')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // The migration backfills legacy rows; rolling it back would discard sale data.
        // Keep it intentionally irreversible to protect existing installations.
    }
};
