<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('factures')) return;

        Schema::create('factures', function (Blueprint $table) {
            $table->id('id_facture');
            $table->string('num_facture', 50)->unique();
            $table->string('nom_client', 150)->nullable();
            $table->string('ice', 15)->nullable();
            $table->date('date_facture');
            $table->decimal('charges', 10, 2)->default(0);
            $table->decimal('montant_ht', 12, 2)->default(0);
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->decimal('montant_tva', 12, 2)->default(0);
            $table->decimal('montant_ttc', 12, 2)->default(0);
            $table->decimal('montant_total', 12, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factures');
    }
};
