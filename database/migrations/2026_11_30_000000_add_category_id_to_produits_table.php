<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('produits', 'id_categorie')) {
            Schema::table('produits', function (Blueprint $table) {
                $table->unsignedBigInteger('id_categorie')->nullable()->index();
                $table->foreign('id_categorie')->references('id_categorie')->on('categories')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Keep category assignments intact on rollback; this migration is intentionally non-destructive.
    }
};
