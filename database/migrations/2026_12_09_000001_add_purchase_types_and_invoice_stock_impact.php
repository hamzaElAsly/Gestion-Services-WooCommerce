<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['produits', 'factures', 'detail_factures', 'gestion_stocks'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new \RuntimeException("Required purchase/invoice table [{$table}] is missing.");
            }
        }

        $this->ensureColumn('produits', 'type_achat', fn (Blueprint $table) => $table->enum('type_achat', ['normal', 'facture'])->default('normal'));
        $this->ensureColumn('factures', 'impact_stock', fn (Blueprint $table) => $table->boolean('impact_stock')->default(false));
        $this->ensureColumn('detail_factures', 'type_achat', fn (Blueprint $table) => $table->enum('type_achat', ['normal', 'facture'])->nullable());
        $this->ensureColumn('gestion_stocks', 'type_achat', fn (Blueprint $table) => $table->enum('type_achat', ['normal', 'facture'])->nullable());
        $this->ensureColumn('gestion_stocks', 'id_facture', fn (Blueprint $table) => $table->foreignId('id_facture')->nullable());
        $this->ensureNullableInvoiceReference();

        $this->ensureInvoiceForeignKey();
    }

    private function ensureColumn(string $table, string $column, callable $definition): void
    {
        if (! Schema::hasColumn($table, $column)) {
            Schema::table($table, $definition);
        }
    }

    private function ensureNullableInvoiceReference(): void
    {
        $column = collect(Schema::getColumns('gestion_stocks'))->firstWhere('name', 'id_facture');
        if ($column['nullable'] ?? false) {
            return;
        }

        foreach (collect(Schema::getForeignKeys('gestion_stocks'))
            ->filter(fn (array $key) => ($key['columns'] ?? []) === ['id_facture']) as $foreignKey) {
            $constraint = DB::connection()->getDriverName() === 'sqlite' ? ['id_facture'] : $foreignKey['name'];
            Schema::table('gestion_stocks', fn (Blueprint $table) => $table->dropForeign($constraint));
        }

        Schema::table('gestion_stocks', fn (Blueprint $table) => $table->unsignedBigInteger('id_facture')->nullable()->change());
    }

    private function ensureInvoiceForeignKey(): void
    {
        $foreignKeys = collect(Schema::getForeignKeys('gestion_stocks'))
            ->filter(fn (array $key) => ($key['columns'] ?? []) === ['id_facture']);
        $correct = $foreignKeys->contains(fn (array $key) =>
            ($key['foreign_table'] ?? null) === 'factures'
            && ($key['foreign_columns'] ?? []) === ['id_facture']
            && strtolower((string) ($key['on_delete'] ?? '')) === 'set null'
        );

        if ($correct && $foreignKeys->count() === 1) {
            return;
        }

        foreach ($foreignKeys as $foreignKey) {
            $constraint = DB::connection()->getDriverName() === 'sqlite' ? ['id_facture'] : $foreignKey['name'];
            Schema::table('gestion_stocks', fn (Blueprint $table) => $table->dropForeign($constraint));
        }

        Schema::table('gestion_stocks', fn (Blueprint $table) =>
            $table->foreign('id_facture', 'gestion_stocks_id_facture_foreign')
                ->references('id_facture')->on('factures')->nullOnDelete()
        );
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
