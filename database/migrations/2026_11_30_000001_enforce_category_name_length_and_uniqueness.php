<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories') || ! Schema::hasColumn('categories', 'nom_categorie')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->string('nom_categorie', 255)->change();
        });

        $hasDuplicateNames = DB::table('categories')
            ->select('nom_categorie')
            ->groupBy('nom_categorie')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if (! $hasDuplicateNames && ! Schema::hasIndex('categories', 'categories_nom_categorie_unique')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->unique('nom_categorie');
            });
        }
    }

    public function down(): void
    {
        // Keep the wider column and unique index to avoid truncation or duplicate names on rollback.
    }
};
