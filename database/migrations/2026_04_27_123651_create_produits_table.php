<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('produits')) return;

        Schema::create('produits', function (Blueprint $table) {
            $table->id('id_produit');
            $table->string('nom_produit', 150);
            $table->foreignId('id_categorie')->nullable()
                ->constrained('categories', 'id_categorie')->restrictOnDelete();
            $table->foreignId('id_fournisseur')->nullable()
                ->constrained('fournisseurs', 'id_fournisseur')->restrictOnDelete();
            $table->decimal('prix_unitaire', 10, 2)->default(0);
            $table->decimal('prix_vente', 10, 2)->default(0);
            $table->integer('quantite_stock')->default(0);
            $table->integer('seuil_alerte')->default(5);
            $table->timestamp('date_ajout')->useCurrent();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('produits');
    }
};
