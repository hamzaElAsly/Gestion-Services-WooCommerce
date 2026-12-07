<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Backfill values for records created before the sales form changes. */
    public function up(): void
    {
        DB::table('ventes')->where('montant_ht', 0)
            ->update(['montant_ht' => DB::raw('montant_total')]);
        DB::table('ventes')->where('montant_ttc', 0)
            ->update(['montant_ttc' => DB::raw('montant_total')]);
        DB::table('detail_ventes')->whereNull('id_produit')
            ->where('type_ligne', 'stock')
            ->update(['type_ligne' => 'libre', 'nom_produit_libre' => DB::raw('nom_produit')]);
    }

    public function down(): void
    {
        // The migration backfills legacy rows; rolling it back would discard sale data.
        // Keep it intentionally irreversible to protect existing installations.
    }
};
