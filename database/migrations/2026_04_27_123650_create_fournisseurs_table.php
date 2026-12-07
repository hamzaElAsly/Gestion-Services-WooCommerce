<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // This migration was moved ahead of products so their initial FK is valid.
        // Keep this guard for installations where the former migration already ran.
        if (Schema::hasTable('fournisseurs')) {
            return;
        }

        Schema::create('fournisseurs', function (Blueprint $table) {
            $table->id('id_fournisseur');
            $table->string('nom_ste', 255)->unique();
            $table->string('telephone', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('produits')) {
            $isReferenced = collect(Schema::getForeignKeys('produits'))
                ->contains(fn (array $foreignKey) =>
                    ($foreignKey['foreign_table'] ?? null) === 'fournisseurs'
                    && ($foreignKey['columns'] ?? []) === ['id_fournisseur']
                );

            if ($isReferenced) {
                return;
            }
        }

        Schema::dropIfExists('fournisseurs');
    }
};
