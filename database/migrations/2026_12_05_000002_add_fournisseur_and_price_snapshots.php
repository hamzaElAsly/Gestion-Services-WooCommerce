<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('produits', 'id_fournisseur')) {
            Schema::table('produits', function (Blueprint $table) {
                $table->foreignId('id_fournisseur')->nullable()->constrained('fournisseurs', 'id_fournisseur')->restrictOnDelete();
            });
        }

        Schema::table('gestion_stocks', function (Blueprint $table) {
            if (! Schema::hasColumn('gestion_stocks', 'id_fournisseur')) {
                $table->foreignId('id_fournisseur')->nullable()->constrained('fournisseurs', 'id_fournisseur')->restrictOnDelete();
            }
            if (! Schema::hasColumn('gestion_stocks', 'prix_achat_unitaire')) {
                $table->decimal('prix_achat_unitaire', 12, 2)->nullable();
            }
            if (! Schema::hasColumn('gestion_stocks', 'prix_vente_unitaire')) {
                $table->decimal('prix_vente_unitaire', 12, 2)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('gestion_stocks', 'id_fournisseur')) {
            Schema::table('gestion_stocks', fn (Blueprint $table) => $table->dropConstrainedForeignId('id_fournisseur'));
        }
        if (Schema::hasColumn('gestion_stocks', 'prix_achat_unitaire') || Schema::hasColumn('gestion_stocks', 'prix_vente_unitaire')) {
            Schema::table('gestion_stocks', function (Blueprint $table) {
                $columns = array_values(array_filter(['prix_achat_unitaire', 'prix_vente_unitaire'], fn (string $column) => Schema::hasColumn('gestion_stocks', $column)));
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
        if (Schema::hasColumn('produits', 'id_fournisseur')) {
            Schema::table('produits', fn (Blueprint $table) => $table->dropConstrainedForeignId('id_fournisseur'));
        }
    }
};
