<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // The timestamp was moved after sales to create its FK in this table.
        // Existing installations already created this table under the former migration name.
        if (Schema::hasTable('gestion_stocks')) {
            return;
        }

        Schema::create('gestion_stocks', function (Blueprint $table) {
            $table->id('id_stock');
            $table->foreignId('id_produit')->nullable()
                ->constrained('produits', 'id_produit')->nullOnDelete();
            $table->string('nom_produit', 255)->nullable();
            $table->foreignId('id_fournisseur')->nullable()
                ->constrained('fournisseurs', 'id_fournisseur')->restrictOnDelete();
            $table->string('nom_fournisseur', 255)->nullable();
            $table->enum('type_mouvement', ['ENTREE', 'SORTIE']);
            $table->integer('quantite');
            $table->decimal('prix_achat_unitaire', 12, 2)->nullable();
            $table->decimal('prix_vente_unitaire', 12, 2)->nullable();
            $table->timestamp('date_mouvement')->useCurrent();
            $table->text('description')->nullable();
            $table->foreignId('id_historique')->nullable()->constrained('historiques', 'id_historique')->onDelete('set null');
            $table->foreignId('id_vente')->nullable()->constrained('ventes', 'id_vente')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('migrations')
            && DB::table('migrations')->where('migration', '2026_04_27_124207_create_gestion_stocks_table')->exists()) {
            return;
        }

        Schema::dropIfExists('gestion_stocks');
    }
};
