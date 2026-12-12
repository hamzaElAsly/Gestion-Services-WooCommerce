<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Devis;
use App\Models\DetailDevis;
use App\Models\DetailFacture;
use App\Models\DetailHistorique;
use App\Models\DetailVente;
use App\Models\Facture;
use App\Models\Fournisseur;
use App\Models\GestionStock;
use App\Models\Historique;
use App\Models\Produit;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductCatalogHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_can_be_emptied_without_losing_historical_snapshots(): void
    {
        $admin = User::factory()->create();
        config(['catalog.clear_admin_emails' => [strtolower($admin->email)]]);
        $this->actingAs($admin);
        $fournisseur = Fournisseur::create(['nom_ste' => 'Fournisseur historique']);
        $produit = Produit::create([
            'nom_produit' => 'Disjoncteur C10 historique',
            'id_fournisseur' => $fournisseur->id_fournisseur,
            'prix_unitaire' => 20,
            'prix_vente' => 30,
            'quantite_stock' => 12,
            'seuil_alerte' => 2,
        ]);
        $archive = Produit::create([
            'nom_produit' => 'Produit archivé', 'prix_unitaire' => 1, 'prix_vente' => 2,
            'quantite_stock' => 0, 'seuil_alerte' => 1,
        ]);
        $archive->delete();

        $client = Client::create(['nom' => 'Client historique']);
        $historique = Historique::create([
            'id_client' => $client->id_client, 'date_service' => '2026-11-05 12:00:00',
            'statut' => 'termine', 'charges' => 0, 'montant_total' => 60,
        ]);
        $serviceLine = DetailHistorique::create([
            'id_historique' => $historique->id_historique, 'id_produit' => $produit->id_produit,
            'nom_produit' => $produit->nom_produit, 'quantite_utilisee' => 2,
            'prix_vente' => 30, 'prix_total' => 60,
        ]);

        $vente = Vente::create(['nom_client' => 'Client historique', 'montant_ht' => 60, 'montant_ttc' => 60, 'montant_total' => 60]);
        $saleLine = DetailVente::create([
            'id_vente' => $vente->id_vente, 'id_produit' => $produit->id_produit,
            'nom_produit' => $produit->nom_produit, 'type_ligne' => 'stock',
            'quantite' => 2, 'prix_vente' => 30, 'prix_total' => 60,
        ]);

        $devis = Devis::create(['titre' => 'Devis historique', 'nom_client' => 'Client historique', 'montant_total' => 60]);
        $quoteLine = DetailDevis::create([
            'id_devis' => $devis->id_devis, 'id_produit' => $produit->id_produit,
            'nom_produit' => $produit->nom_produit, 'quantite' => 2,
            'prix_vente' => 30, 'prix_total' => 60,
        ]);

        $facture = Facture::create([
            'num_facture' => 'HIST-2026-001', 'date_facture' => '2026-11-05',
            'montant_ht' => 60, 'montant_ttc' => 60, 'montant_total' => 60,
        ]);
        $invoiceLine = DetailFacture::create([
            'id_facture' => $facture->id_facture, 'id_produit' => $produit->id_produit,
            'nom_produit' => $produit->nom_produit, 'type_ligne' => 'stock',
            'quantite' => 2, 'prix_vente' => 30, 'prix_total' => 60,
        ]);

        $movement = GestionStock::create([
            'id_produit' => $produit->id_produit, 'nom_produit' => $produit->nom_produit,
            'id_fournisseur' => $fournisseur->id_fournisseur, 'nom_fournisseur' => $fournisseur->nom_ste,
            'type_mouvement' => 'ENTREE', 'quantite' => 12,
            'prix_achat_unitaire' => 20, 'prix_vente_unitaire' => 30,
        ]);

        $this->get(route('produits.index'))->assertOk()->assertSeeText('2 produit(s) seront supprimés');
        $this->delete(route('produits.vider-catalogue'), ['confirmation' => 'supprimer'])
            ->assertSessionHasErrors('confirmation');
        $this->assertSame(2, Produit::withTrashed()->count());

        $this->delete(route('produits.vider-catalogue'), ['confirmation' => 'SUPPRIMER'])
            ->assertRedirect(route('produits.index'))
            ->assertSessionHas('success', 'Le catalogue a été vidé avec succès. Toutes les données historiques ont été conservées.');

        $this->assertSame(0, Produit::withTrashed()->count());
        $this->assertSame(1, Historique::count());
        $this->assertSame(1, Vente::count());
        $this->assertSame(1, Devis::count());
        $this->assertSame(1, Facture::count());
        $this->assertSame(1, GestionStock::count());

        foreach ([$serviceLine, $saleLine, $quoteLine, $invoiceLine, $movement] as $line) {
            $line->refresh();
            $this->assertNull($line->id_produit);
            $this->assertSame('Disjoncteur C10 historique', $line->nom_produit);
        }
        $this->assertSame('60.00', $serviceLine->fresh()->prix_total);
        $this->assertSame('60.00', $saleLine->fresh()->prix_total);
        $this->assertSame('60.00', $quoteLine->fresh()->prix_total);
        $this->assertSame('60.00', $invoiceLine->fresh()->prix_total);
        $this->assertSame('20.00', $movement->fresh()->prix_achat_unitaire);
        $this->assertSame('Fournisseur historique', $movement->fresh()->nom_fournisseur);

        $this->get(route('historique.show', $historique))->assertOk()->assertSee('Disjoncteur C10 historique')->assertSee('Produit supprimé');
        $this->get(route('historique.edit', $historique))->assertOk()->assertSee('ligne historique conservée');
        $this->get(route('vente.show', $vente))->assertOk()->assertSee('Disjoncteur C10 historique')->assertSee('Produit supprimé');
        $this->get(route('vente.edit', $vente))->assertOk()->assertSee('Produit supprimé — stock non modifiable');
        $this->get(route('devis.show', $devis))->assertOk()->assertSee('Disjoncteur C10 historique');
        $this->get(route('factures.show', $facture))->assertOk()->assertSee('Disjoncteur C10 historique');
        $this->get(route('factures.edit', $facture))->assertOk()->assertSee('Produit supprimé du catalogue');
        $this->get(route('stock.index'))->assertOk()->assertSee('Disjoncteur C10 historique')->assertSee('Produit supprimé');
        $this->get(route('clients.show', $client))->assertOk()->assertSee('Disjoncteur C10 historique');
        $this->get(route('fournisseurs.show', $fournisseur))->assertOk()->assertSee('Disjoncteur C10 historique');
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('historique.mensuel', ['annee' => 2026, 'mois' => 11]))
            ->assertOk()->assertSee('Disjoncteur C10 historique')->assertSee('Coût historique indisponible');
        $this->get(route('historique.facture', $historique))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('vente.imprimer', $vente))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('devis.print', $devis))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('factures.pdf', $facture))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('historique.mensuel', ['annee' => 2026, 'mois' => 11, 'export_pdf' => 1]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->put(route('historique.update', $historique), [
            'statut' => 'termine', 'charges' => 0, 'tva' => 0, 'produits' => [],
        ])->assertRedirect(route('historique.show', $historique));
        $this->assertSame('Disjoncteur C10 historique', $historique->fresh('details')->details->first()->nom_produit);

        $this->put(route('vente.update', $vente), [
            'charges' => 0, 'taux_tva' => 0,
            'produits' => [[
                'id_detail' => $saleLine->fresh()->id_detail, 'type_ligne' => 'stock',
                'id_produit' => null, 'nom_produit_libre' => 'Disjoncteur C10 historique',
                'quantite' => 2, 'prix_unitaire' => 30,
            ]],
        ])->assertRedirect(route('vente.show', $vente));
        $saleLineAfterEdit = $vente->fresh('details')->details->first();
        $this->assertNull($saleLineAfterEdit->id_produit);
        $this->assertSame('stock', $saleLineAfterEdit->type_ligne);
        $this->assertSame('Disjoncteur C10 historique', $saleLineAfterEdit->nom_produit);

        $this->put(route('factures.update', $facture), [
            'num_facture' => $facture->num_facture, 'date_facture' => '2026-11-05',
            'charges' => 0, 'taux_tva' => 0,
            'produits' => [[
                'id_detail' => $invoiceLine->id_detail, 'type_ligne' => 'stock', 'id_produit' => null,
                'nom_produit_libre' => 'Disjoncteur C10 historique', 'quantite' => 2, 'prix_unitaire' => 30,
            ]],
        ])->assertRedirect(route('factures.show', $facture));
        $this->assertNull($facture->fresh('details')->details->first()->id_produit);

        $this->put(route('vente.update', $vente), [
            'charges' => 0, 'taux_tva' => 0,
            'produits' => [[
                'id_detail' => $saleLineAfterEdit->id_detail, 'type_ligne' => 'stock',
                'id_produit' => null, 'quantite' => 3, 'prix_unitaire' => 30,
            ]],
        ])->assertSessionHas('error');

        $newProduct = Produit::create([
            'nom_produit' => 'Nouveau départ', 'prix_unitaire' => 1, 'prix_vente' => 2,
            'quantite_stock' => 5, 'seuil_alerte' => 1,
        ]);
        $this->assertGreaterThan($archive->id_produit, $newProduct->id_produit);
        $this->delete(route('vente.destroy', $vente))->assertRedirect(route('vente.index'));
        $this->assertSame(5, $newProduct->fresh()->quantite_stock);
    }

    public function test_catalogue_clear_is_forbidden_for_authenticated_users_outside_admin_allowlist(): void
    {
        $user = User::factory()->create();
        config(['catalog.clear_admin_emails' => ['admin@example.test']]);
        $this->actingAs($user);
        $product = Produit::create([
            'nom_produit' => 'Produit protégé', 'prix_unitaire' => 1, 'prix_vente' => 2,
            'quantite_stock' => 4, 'seuil_alerte' => 1,
        ]);

        $this->get(route('produits.index'))->assertOk()->assertDontSee('Vider le catalogue');
        $this->delete(route('produits.vider-catalogue'), ['confirmation' => 'SUPPRIMER'])->assertForbidden();
        $this->assertDatabaseHas('produits', ['id_produit' => $product->id_produit]);
    }

    public function test_history_tables_use_nullable_foreign_keys_to_products(): void
    {
        foreach (['detail_historiques', 'detail_ventes', 'detail_devis', 'detail_factures', 'gestion_stocks'] as $table) {
            $column = collect(Schema::getColumns($table))->firstWhere('name', 'id_produit');
            $this->assertNotNull($column, "Missing id_produit in {$table}");
            $this->assertTrue($column['nullable'], "id_produit must be nullable in {$table}");
            $this->assertTrue(collect(Schema::getForeignKeys($table))->contains(fn (array $foreignKey) =>
                ($foreignKey['columns'] ?? []) === ['id_produit'] && strtolower((string) ($foreignKey['on_delete'] ?? '')) === 'set null'
            ), "id_produit must use ON DELETE SET NULL in {$table}");
        }

        $this->assertTrue(Schema::hasColumn('detail_historiques', 'nom_produit'));
        $this->assertTrue(Schema::hasColumn('gestion_stocks', 'nom_produit'));
        $this->assertTrue(Schema::hasColumn('gestion_stocks', 'nom_fournisseur'));
    }

    public function test_consolidated_create_migrations_define_final_columns_and_constraints(): void
    {
        $this->assertStringContainsString(
            "string('nom_categorie', 255)",
            file_get_contents(database_path('migrations/2026_04_27_123650_create_categories_table.php')),
        );
        $this->assertTrue(collect(Schema::getIndexes('categories'))->contains(fn (array $index) =>
            ($index['columns'] ?? []) === ['nom_categorie'] && ($index['unique'] ?? false)
        ));

        foreach ([
            ['produits', 'id_categorie', 'categories', 'id_categorie', 'restrict'],
            ['produits', 'id_fournisseur', 'fournisseurs', 'id_fournisseur', 'restrict'],
            ['gestion_stocks', 'id_fournisseur', 'fournisseurs', 'id_fournisseur', 'restrict'],
            ['gestion_stocks', 'id_vente', 'ventes', 'id_vente', 'set null'],
            ['detail_devis', 'id_produit', 'produits', 'id_produit', 'set null'],
        ] as [$table, $column, $referencedTable, $referencedColumn, $deleteAction]) {
            $this->assertTrue(Schema::hasColumn($table, $column), "Missing {$table}.{$column}");
            $this->assertTrue(collect(Schema::getForeignKeys($table))->contains(fn (array $foreignKey) =>
                ($foreignKey['columns'] ?? []) === [$column]
                && ($foreignKey['foreign_table'] ?? null) === $referencedTable
                && ($foreignKey['foreign_columns'] ?? []) === [$referencedColumn]
                && strtolower((string) ($foreignKey['on_delete'] ?? '')) === $deleteAction
            ), "Unexpected {$table}.{$column} foreign key.");
        }

        $this->assertTrue(Schema::hasColumns('gestion_stocks', [
            'nom_produit', 'nom_fournisseur', 'prix_achat_unitaire', 'prix_vente_unitaire',
            'id_historique', 'id_vente',
        ]));
    }

    public function test_migration_backfills_only_missing_historical_names(): void
    {
        $fournisseur = Fournisseur::create(['nom_ste' => 'Fournisseur snapshot']);
        $produit = Produit::create([
            'nom_produit' => 'Nom catalogue actuel', 'id_fournisseur' => $fournisseur->id_fournisseur,
            'prix_unitaire' => 10, 'prix_vente' => 15, 'quantite_stock' => 3, 'seuil_alerte' => 1,
        ]);
        $client = Client::create(['nom' => 'Client migration']);
        $historique = Historique::create(['id_client' => $client->id_client, 'date_service' => '2026-11-01', 'statut' => 'termine']);
        $serviceLine = DetailHistorique::create([
            'id_historique' => $historique->id_historique, 'id_produit' => $produit->id_produit,
            'nom_produit' => 'Nom catalogue actuel', 'quantite_utilisee' => 1, 'prix_vente' => 15, 'prix_total' => 15,
        ]);
        DB::table('detail_historiques')->where('id_detail', $serviceLine->id_detail)->update(['nom_produit' => null]);

        $vente = Vente::create(['nom_client' => 'Client migration']);
        $saleLine = DetailVente::create([
            'id_vente' => $vente->id_vente, 'id_produit' => $produit->id_produit,
            'nom_produit' => 'Désignation historique conservée', 'type_ligne' => 'stock',
            'quantite' => 1, 'prix_vente' => 15, 'prix_total' => 15,
        ]);

        $facture = Facture::create(['num_facture' => 'MIG-001', 'date_facture' => '2026-11-01']);
        $factureLine = DetailFacture::create([
            'id_facture' => $facture->id_facture, 'id_produit' => $produit->id_produit,
            'nom_produit' => 'Nom catalogue actuel', 'type_ligne' => 'stock',
            'quantite' => 1, 'prix_vente' => 15, 'prix_total' => 15,
        ]);
        DB::table('detail_factures')->where('id_detail', $factureLine->id_detail)->update(['nom_produit' => '']);

        $movement = GestionStock::create([
            'id_produit' => $produit->id_produit, 'id_fournisseur' => $fournisseur->id_fournisseur,
            'type_mouvement' => 'ENTREE', 'quantite' => 3,
        ]);

        $migration = require database_path('migrations/2026_12_07_000001_make_product_history_independent.php');
        $migration->up();

        $this->assertSame('Nom catalogue actuel', $serviceLine->fresh()->nom_produit);
        $this->assertSame('Désignation historique conservée', $saleLine->fresh()->nom_produit);
        $this->assertSame('Nom catalogue actuel', $factureLine->fresh()->nom_produit);
        $this->assertSame('Nom catalogue actuel', $movement->fresh()->nom_produit);
        $this->assertSame('Fournisseur snapshot', $movement->fresh()->nom_fournisseur);
        $this->assertSame('15.00', $factureLine->fresh()->prix_vente);
        $this->assertSame(1, $serviceLine->fresh()->quantite_utilisee);
    }

    public function test_upgrade_migration_backfills_quote_names_and_is_safe_on_the_consolidated_schema(): void
    {
        $product = Produit::create([
            'nom_produit' => 'Produit pour devis historique', 'prix_unitaire' => 10,
            'prix_vente' => 15, 'quantite_stock' => 0, 'seuil_alerte' => 1,
        ]);
        $quote = Devis::create(['titre' => 'Devis à compléter', 'nom_client' => 'Client test', 'montant_total' => 15]);
        $quoteLine = DetailDevis::create([
            'id_devis' => $quote->id_devis, 'id_produit' => $product->id_produit,
            'nom_produit' => $product->nom_produit, 'quantite' => 1, 'prix_vente' => 15, 'prix_total' => 15,
        ]);
        DB::table('detail_devis')->where('id', $quoteLine->id)->update(['nom_produit' => '']);

        $migration = require database_path('migrations/2026_12_12_000001_upgrade_product_history_snapshots.php');
        $migration->up();
        $migration->up();

        $this->assertSame('Produit pour devis historique', $quoteLine->fresh()->nom_produit);
        $this->assertTrue(collect(Schema::getForeignKeys('detail_devis'))->contains(fn (array $foreignKey) =>
            ($foreignKey['columns'] ?? []) === ['id_produit']
            && ($foreignKey['foreign_table'] ?? null) === 'produits'
            && strtolower((string) ($foreignKey['on_delete'] ?? '')) === 'set null'
        ));
        $productForeignKeys = collect(Schema::getForeignKeys('detail_devis'))
            ->filter(fn (array $foreignKey) => ($foreignKey['columns'] ?? []) === ['id_produit']);
        $this->assertCount(1, $productForeignKeys);
        $this->assertSame('15.00', $quoteLine->fresh()->prix_vente);
    }

    public function test_upgrade_migration_preserves_rows_from_the_pre_snapshot_schema(): void
    {
        $defaultConnection = DB::getDefaultConnection();
        config(['database.connections.product_history_legacy' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        DB::purge('product_history_legacy');
        DB::setDefaultConnection('product_history_legacy');

        try {
            Schema::create('fournisseurs', function (Blueprint $table) {
                $table->id('id_fournisseur');
                $table->string('nom_ste');
            });
            Schema::create('produits', function (Blueprint $table) {
                $table->id('id_produit');
                $table->string('nom_produit');
                $table->foreignId('id_fournisseur')->nullable();
            });
            Schema::create('detail_historiques', function (Blueprint $table) {
                $table->id('id_detail');
                $table->foreignId('id_produit')->constrained('produits', 'id_produit')->restrictOnDelete();
            });
            Schema::create('detail_ventes', function (Blueprint $table) {
                $table->id('id_detail');
                $table->foreignId('id_produit')->nullable()->constrained('produits', 'id_produit')->nullOnDelete();
                $table->string('nom_produit', 255);
            });
            Schema::create('detail_devis', function (Blueprint $table) {
                $table->id();
                $table->string('nom_produit');
            });
            Schema::create('detail_factures', function (Blueprint $table) {
                $table->id('id_detail');
                $table->foreignId('id_produit')->constrained('produits', 'id_produit')->restrictOnDelete();
                $table->string('nom_produit', 255);
            });
            Schema::create('gestion_stocks', function (Blueprint $table) {
                $table->id('id_stock');
                $table->foreignId('id_produit')->constrained('produits', 'id_produit')->cascadeOnDelete();
                $table->unsignedBigInteger('id_fournisseur')->nullable();
            });

            DB::table('fournisseurs')->insert(['id_fournisseur' => 1, 'nom_ste' => 'Fournisseur historique']);
            DB::table('produits')->insert(['id_produit' => 1, 'nom_produit' => 'Nom produit historique', 'id_fournisseur' => 1]);
            DB::table('detail_historiques')->insert(['id_detail' => 1, 'id_produit' => 1]);
            DB::table('detail_ventes')->insert(['id_detail' => 1, 'id_produit' => 1, 'nom_produit' => 'Nom vente déjà conservé']);
            DB::table('detail_devis')->insert(['id' => 1, 'nom_produit' => 'Devis sans lien récupérable']);
            DB::table('detail_factures')->insert(['id_detail' => 1, 'id_produit' => 1, 'nom_produit' => '']);
            DB::table('gestion_stocks')->insert(['id_stock' => 1, 'id_produit' => 1, 'id_fournisseur' => 1]);

            $migration = require database_path('migrations/2026_12_12_000001_upgrade_product_history_snapshots.php');
            $migration->up();

            foreach (['detail_historiques', 'detail_ventes', 'detail_devis', 'detail_factures', 'gestion_stocks'] as $table) {
                $column = collect(Schema::getColumns($table))->firstWhere('name', 'id_produit');
                $this->assertNotNull($column, "Missing {$table}.id_produit after upgrade.");
                $this->assertTrue($column['nullable'], "{$table}.id_produit must be nullable after upgrade.");
                $this->assertTrue(collect(Schema::getForeignKeys($table))->contains(fn (array $key) =>
                    ($key['columns'] ?? []) === ['id_produit']
                    && ($key['foreign_table'] ?? null) === 'produits'
                    && strtolower((string) ($key['on_delete'] ?? '')) === 'set null'
                ), "{$table}.id_produit must preserve its row and set null on product deletion.");
            }

            $this->assertSame('Nom vente déjà conservé', DB::table('detail_ventes')->value('nom_produit'));
            $this->assertSame('Nom produit historique', DB::table('detail_historiques')->value('nom_produit'));
            $this->assertSame('Nom produit historique', DB::table('detail_factures')->value('nom_produit'));
            $this->assertSame('Nom produit historique', DB::table('gestion_stocks')->value('nom_produit'));
            $this->assertSame('Fournisseur historique', DB::table('gestion_stocks')->value('nom_fournisseur'));
            $this->assertSame('Devis sans lien récupérable', DB::table('detail_devis')->value('nom_produit'));

            DB::table('produits')->where('id_produit', 1)->delete();

            foreach (['detail_historiques', 'detail_ventes', 'detail_devis', 'detail_factures', 'gestion_stocks'] as $table) {
                $this->assertSame(1, DB::table($table)->count(), "A product deletion must not remove rows in {$table}.");
            }
            $this->assertNull(DB::table('detail_historiques')->value('id_produit'));
            $this->assertNull(DB::table('detail_ventes')->value('id_produit'));
            $this->assertNull(DB::table('detail_devis')->value('id_produit'));
            $this->assertNull(DB::table('detail_factures')->value('id_produit'));
            $this->assertNull(DB::table('gestion_stocks')->value('id_produit'));
        } finally {
            DB::setDefaultConnection($defaultConnection);
            DB::purge('product_history_legacy');
        }
    }
}
