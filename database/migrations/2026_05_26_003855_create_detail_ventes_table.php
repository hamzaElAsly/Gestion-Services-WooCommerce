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
        if (Schema::hasTable('detail_ventes')) return;

        Schema::create('detail_ventes', function (Blueprint $table) {
            $table->id('id_detail');

            $table->foreignId('id_vente')->constrained('ventes', 'id_vente')->cascadeOnDelete();

            $table->foreignId('id_produit')->nullable()
            ->constrained('produits', 'id_produit')->nullOnDelete();

            $table->string('nom_produit', 255);
            $table->string('nom_produit_libre', 255)->nullable();
            $table->enum('type_ligne', ['stock', 'libre'])->default('stock');

            $table->integer('quantite');
            $table->decimal('prix_vente', 12, 2);
            $table->decimal('prix_total', 12, 2);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detail_ventes');
    }
};
