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
        if (Schema::hasTable('devis')) return;

        Schema::create('devis', function (Blueprint $table) {
            $table->id('id_devis');
            $table->string('titre', 100);
            $table->string('nom_client', 100);
            $table->decimal('tva', 5, 2)->default(0);
            $table->decimal('montant_total', 10, 2)->default(0);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devis');
    }
};
