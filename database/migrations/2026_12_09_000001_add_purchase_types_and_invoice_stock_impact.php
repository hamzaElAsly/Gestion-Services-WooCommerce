<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('produits', 'type_achat')) {
            Schema::table('produits', function (Blueprint $table) {
                $table->enum('type_achat', ['normal', 'facture'])->default('normal');
            });
        }

        if (! Schema::hasColumn('factures', 'impact_stock')) {
            Schema::table('factures', function (Blueprint $table) {
                $table->boolean('impact_stock')->default(false);
            });
        }

        if (! Schema::hasColumn('detail_factures', 'type_achat')) {
            Schema::table('detail_factures', function (Blueprint $table) {
                $table->enum('type_achat', ['normal', 'facture'])->nullable();
            });
        }

        Schema::table('gestion_stocks', function (Blueprint $table) {
            if (! Schema::hasColumn('gestion_stocks', 'type_achat')) {
                $table->enum('type_achat', ['normal', 'facture'])->nullable();
            }
            if (! Schema::hasColumn('gestion_stocks', 'id_facture')) {
                $table->foreignId('id_facture')
                    ->nullable()
                    ->constrained('factures', 'id_facture')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('gestion_stocks', 'id_facture')) {
            Schema::table('gestion_stocks', function (Blueprint $table) {
                $table->dropForeign(['id_facture']);
                $table->dropColumn('id_facture');
            });
        }

        if (Schema::hasColumn('gestion_stocks', 'type_achat')) {
            Schema::table('gestion_stocks', fn (Blueprint $table) => $table->dropColumn('type_achat'));
        }

        foreach ([
            'detail_factures' => 'type_achat',
            'factures' => 'impact_stock',
            'produits' => 'type_achat',
        ] as $tableName => $column) {
            if (Schema::hasColumn($tableName, $column)) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
