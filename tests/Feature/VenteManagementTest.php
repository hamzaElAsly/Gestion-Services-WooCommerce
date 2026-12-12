<?php

namespace Tests\Feature;

use App\Models\GestionStock;
use App\Models\Produit;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VenteManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_stock_sale_defaults_to_zero_tax_and_ignores_browser_totals(): void
    {
        $product = $this->product(10, 20);
        $sale = $this->createSale([['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'quantite' => 2, 'prix_unitaire' => 18]], [
            'montant_ht' => 1, 'montant_tva' => 99, 'montant_ttc' => 100, 'montant_total' => 100,
        ]);

        $this->assertSame('36.00', $sale->montant_ht);
        $this->assertSame('0.00', $sale->taux_tva);
        $this->assertSame('0.00', $sale->montant_tva);
        $this->assertSame('36.00', $sale->montant_ttc);
        $this->assertSame('36.00', $sale->montant_total);
        $this->assertSame(8, $product->fresh()->quantite_stock);
        $this->assertSame('20.00', $product->fresh()->prix_vente);
        $this->assertSame(1, GestionStock::where('id_vente', $sale->id_vente)->where('type_mouvement', 'SORTIE')->count());
    }

    public function test_guest_cannot_access_sales_and_sale_lines_keep_product_foreign_key(): void
    {
        auth()->logout();
        $this->get(route('vente.index'))->assertRedirect(route('login'));

        $foreignKeys = collect(Schema::getForeignKeys('detail_ventes'));
        $this->assertTrue($foreignKeys->contains(fn (array $key) => ($key['columns'] ?? []) === ['id_produit']));
    }

    public function test_sale_form_has_responsive_mixed_line_controls_and_zero_tax_default(): void
    {
        $this->get(route('vente.create'))
            ->assertOk()
            ->assertSee('Ajouter une ligne')
            ->assertSee('Rechercher ou saisir un produit...')
            ->assertDontSee('Ajouter un produit du stock')
            ->assertDontSee('Ajouter un produit libre')
            ->assertSee('sale-lines-wrap')
            ->assertSee('sale-summary-grid')
            ->assertSee('sale-line-heading')
            ->assertSee('sale-field-label')
            ->assertSee('saleProductsActions')
            ->assertSee('767.98px')
            ->assertSee('position:fixed')
            ->assertDontSee('col-lg-8')
            ->assertDontSee('col-lg-4')
            ->assertDontSee('position-sticky')
            ->assertSee('name="taux_tva"', false)
            ->assertSee('value="0.00"', false);
    }

    public function test_product_search_is_case_insensitive_and_returns_price_and_available_stock(): void
    {
        $product = Produit::create([
            'nom_produit' => 'Clavier mécanique', 'prix_unitaire' => 100, 'prix_vente' => 175,
            'quantite_stock' => 6, 'seuil_alerte' => 1,
        ]);

        $this->getJson(route('api.vente.produits', ['q' => 'MÉCANIQUE']))
            ->assertOk()
            ->assertJsonPath('data.0.id_produit', $product->id_produit)
            ->assertJsonPath('data.0.nom_produit', 'Clavier mécanique')
            ->assertJsonPath('data.0.prix_vente', '175.00')
            ->assertJsonPath('data.0.quantite_stock', 6);
    }

    public function test_free_product_sale_with_twenty_percent_vat_does_not_touch_catalogue_or_stock(): void
    {
        $product = $this->product(7, 20);
        $sale = $this->createSale([['type_ligne' => 'libre', 'nom_produit_libre' => 'Service externe', 'quantite' => 3, 'prix_unitaire' => 10]], ['taux_tva' => 20]);

        $line = $sale->details->first();
        $this->assertNull($line->id_produit);
        $this->assertSame('libre', $line->type_ligne);
        $this->assertSame('Service externe', $line->nom_produit_libre);
        $this->assertSame(7, $product->fresh()->quantite_stock);
        $this->assertSame(0, GestionStock::count());
        $this->assertSame('30.00', $sale->montant_ht);
        $this->assertSame('6.00', $sale->montant_tva);
        $this->assertSame('36.00', $sale->montant_ttc);
    }

    public function test_mixed_sale_supports_custom_tax_and_keeps_line_amounts_to_two_decimals(): void
    {
        $product = $this->product(5, 24);
        $sale = $this->createSale([
            ['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'quantite' => 1, 'prix_unitaire' => 24],
            ['type_ligne' => 'libre', 'nom_produit_libre' => 'Accessoire', 'quantite' => 2, 'prix_unitaire' => 12.50],
        ], ['charges' => 1.25, 'taux_tva' => 7.5]);

        $this->assertSame(2, $sale->details->count());
        $this->assertSame('50.25', $sale->montant_ht);
        $this->assertSame('3.77', $sale->montant_tva);
        $this->assertSame('54.02', $sale->montant_ttc);
        $this->assertSame('54.02', $sale->montant_total);
        $this->assertSame(4, $product->fresh()->quantite_stock);
    }

    public function test_repeated_product_lines_are_grouped_for_stock_validation(): void
    {
        $product = $this->product(3, 10);
        $lines = [
            ['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'quantite' => 2, 'prix_unitaire' => 10],
            ['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'quantite' => 2, 'prix_unitaire' => 10],
        ];

        $this->from(route('vente.create'))->post(route('vente.store'), ['produits' => $lines, 'taux_tva' => 0])
            ->assertRedirect(route('vente.create'))
            ->assertSessionHas('error');
        $this->assertSame(3, $product->fresh()->quantite_stock);
        $this->assertSame(0, Vente::count());
        $this->assertSame(0, GestionStock::count());

        $lines[1]['quantite'] = 1;
        $sale = $this->createSale($lines);
        $this->assertSame(0, $product->fresh()->quantite_stock);
        $this->assertSame(2, $sale->details->count());
        $this->assertSame(1, GestionStock::where('id_vente', $sale->id_vente)->count());
    }

    public function test_edit_reconciles_stock_for_quantity_and_line_type_changes(): void
    {
        $product = $this->product(10, 10);
        $sale = $this->createSale([['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'quantite' => 3, 'prix_unitaire' => 10]]);

        $this->put(route('vente.update', $sale), [
            'nom_client' => 'Client modifié',
            'charges' => 0,
            'taux_tva' => 20,
            'produits' => [
                ['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'quantite' => 2, 'prix_unitaire' => 9],
                ['type_ligne' => 'libre', 'nom_produit_libre' => 'Pose', 'quantite' => 1, 'prix_unitaire' => 5],
            ],
        ])->assertRedirect(route('vente.show', $sale));

        $sale->refresh();
        $this->assertSame(8, $product->fresh()->quantite_stock);
        $this->assertSame('23.00', $sale->montant_ht);
        $this->assertSame('4.60', $sale->montant_tva);
        $this->assertSame('27.60', $sale->montant_ttc);
        $this->assertSame(2, $sale->details()->count());
        $this->assertSame(2, GestionStock::where('id_vente', $sale->id_vente)->count());
    }

    public function test_edit_can_remove_a_stock_line_and_leave_a_free_line(): void
    {
        $product = $this->product(6, 10);
        $sale = $this->createSale([['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'quantite' => 2, 'prix_unitaire' => 10]]);

        $this->put(route('vente.update', $sale), [
            'taux_tva' => 0,
            'produits' => [['type_ligne' => 'libre', 'nom_produit_libre' => 'Frais de livraison', 'quantite' => 1, 'prix_unitaire' => 4]],
        ])->assertRedirect(route('vente.show', $sale));

        $this->assertSame(6, $product->fresh()->quantite_stock);
        $this->assertSame('ENTREE', GestionStock::where('id_vente', $sale->id_vente)->latest('id_stock')->value('type_mouvement'));
        $this->assertSame(1, $sale->fresh()->details()->where('type_ligne', 'libre')->count());
    }

    public function test_deleting_sale_restores_stock_and_confirmation_is_rendered(): void
    {
        $product = $this->product(8, 15);
        $sale = $this->createSale([
            ['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'quantite' => 2, 'prix_unitaire' => 15],
            ['type_ligne' => 'libre', 'nom_produit_libre' => 'Livraison', 'quantite' => 1, 'prix_unitaire' => 3],
        ]);
        $this->get(route('vente.show', $sale))->assertOk()->assertSee('Produit libre')->assertSee('Stock');
        $this->assertSame(6, $product->fresh()->quantite_stock);
        $this->get(route('vente.index'))->assertOk()->assertSee('Supprimer cette vente ?')->assertSee('Annuler');

        $this->delete(route('vente.destroy', $sale))->assertRedirect(route('vente.index'));
        $this->assertSoftDeleted('ventes', ['id_vente' => $sale->id_vente]);
        $this->assertSame(8, $product->fresh()->quantite_stock);
        $this->assertSame(2, GestionStock::where('id_vente', $sale->id_vente)->count());
        $this->assertSame(1, GestionStock::where('id_vente', $sale->id_vente)->where('type_mouvement', 'ENTREE')->count());
    }

    public function test_failed_stock_movement_rolls_back_sale_lines_and_stock(): void
    {
        $product = $this->product(4, 12);
        GestionStock::creating(function () { throw new \RuntimeException('forced stock movement failure'); });

        $this->from(route('vente.create'))->post(route('vente.store'), [
            'taux_tva' => 0,
            'produits' => [['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'quantite' => 2, 'prix_unitaire' => 12]],
        ])->assertRedirect(route('vente.create'))->assertSessionHas('error');

        $this->assertSame(0, Vente::count());
        $this->assertSame(4, $product->fresh()->quantite_stock);
        $this->assertSame(0, GestionStock::count());
    }

    public function test_vat_over_one_hundred_is_rejected(): void
    {
        $product = $this->product(4, 12);
        $this->post(route('vente.store'), [
            'taux_tva' => 100.01,
            'produits' => [['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'quantite' => 1, 'prix_unitaire' => 12]],
        ])->assertSessionHasErrors('taux_tva');
        $this->assertSame(4, $product->fresh()->quantite_stock);
    }

    public function test_pdf_invoice_includes_free_line_and_tax_totals(): void
    {
        $sale = $this->createSale([
            ['type_ligne' => 'libre', 'nom_produit_libre' => 'Service PDF', 'quantite' => 2, 'prix_unitaire' => 15],
        ], ['taux_tva' => 20]);

        $this->get(route('vente.imprimer', $sale->id_vente))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $invoiceHtml = view('PDF.vente', ['vente' => $sale, 'entreprise' => config('entreprise')])->render();
        $this->assertStringContainsString('Service PDF', $invoiceHtml);
        $this->assertStringContainsString('TVA (20.00 %)', $invoiceHtml);
        $this->assertStringContainsString('36.00 MAD', $invoiceHtml);
    }

    public function test_sale_pdf_paginates_many_lines_and_repeats_the_table_header(): void
    {
        $lines = [];
        for ($index = 1; $index <= 55; $index++) {
            $lines[] = ['type_ligne' => 'libre', 'nom_produit_libre' => "Service vendu {$index} — désignation longue pour test de pagination", 'quantite' => 1, 'prix_unitaire' => 18.50];
        }
        $sale = $this->createSale($lines, ['taux_tva' => 20]);
        $response = $this->get(route('vente.imprimer', $sale->id_vente))->assertOk()->assertHeader('content-type', 'application/pdf');
        preg_match_all('~/Type\\s*/Page\\b~', $response->getContent(), $pages);
        $this->assertGreaterThanOrEqual(2, count($pages[0]));

        $html = view('PDF.vente', ['vente' => $sale->load('details'), 'entreprise' => config('entreprise')])->render();
        $this->assertStringContainsString('table-header-group', $html);
        $this->assertStringContainsString('Service vendu 55', $html);
    }

    public function test_migration_fills_missing_sale_amounts_and_preserves_existing_values(): void
    {
        $legacySale = Vente::create(['nom_client' => 'Client historique', 'charges' => 10, 'montant_total' => 123.45]);
        $this->assertTrue(Schema::hasColumns('ventes', ['montant_ht', 'taux_tva', 'montant_tva', 'montant_ttc']));

        Schema::table('ventes', function (Blueprint $table) {
            $table->decimal('montant_ht', 12, 2)->nullable()->change();
            $table->decimal('montant_ttc', 12, 2)->nullable()->change();
        });
        DB::table('ventes')->where('id_vente', $legacySale->id_vente)->update(['montant_ht' => null, 'montant_ttc' => null]);

        $migration = require database_path('migrations/2026_11_30_230000_add_tax_and_line_types_to_ventes.php');
        $migration->up();

        $legacySale->refresh();
        $this->assertSame('123.45', $legacySale->montant_ht);
        $this->assertSame('0.00', $legacySale->taux_tva);
        $this->assertSame('0.00', $legacySale->montant_tva);
        $this->assertSame('123.45', $legacySale->montant_ttc);
        $this->assertSame('123.45', $legacySale->montant_total);

        $existingValues = Vente::create(['nom_client' => 'Client avec montant nul', 'charges' => 0, 'montant_total' => 0]);
        $migration->up();
        $this->assertSame('0.00', $existingValues->fresh()->montant_ht);
        $this->assertSame('0.00', $existingValues->fresh()->montant_ttc);
    }

    private function product(int $stock, float $price): Produit
    {
        return Produit::create([
            'nom_produit' => 'Produit test', 'prix_unitaire' => $price / 2, 'prix_vente' => $price,
            'quantite_stock' => $stock, 'seuil_alerte' => 1,
        ]);
    }

    private function createSale(array $lines, array $extra = []): Vente
    {
        $this->post(route('vente.store'), array_merge([
            'nom_client' => 'Client test', 'charges' => 0, 'taux_tva' => 0, 'produits' => $lines,
        ], $extra))->assertSessionHasNoErrors();

        return Vente::with('details')->latest('id_vente')->firstOrFail();
    }
}
