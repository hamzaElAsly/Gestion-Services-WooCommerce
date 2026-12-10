<?php

namespace Tests\Feature;

use App\Models\Fournisseur;
use App\Models\GestionStock;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockApprovisionnementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_approvisionnement_updates_only_the_selected_duplicate_and_keeps_snapshot_prices(): void
    {
        $supplierA = Fournisseur::create(['nom_ste' => 'Fournisseur A']);
        $supplierB = Fournisseur::create(['nom_ste' => 'Fournisseur B']);
        $a = $this->product($supplierA, 10, 20, 30);
        $b = $this->product($supplierB, 15, 18, 28);
        $ancien = GestionStock::create([
            'id_produit' => $a->id_produit, 'id_fournisseur' => $supplierA->id_fournisseur,
            'type_mouvement' => 'ENTREE', 'quantite' => 2,
            'prix_achat_unitaire' => 17, 'prix_vente_unitaire' => 26,
        ]);
        $this->supply($a, $supplierA, 5, 25, 35)->assertRedirect(route('stock.index'));

        $this->assertSame(15, $a->fresh()->quantite_stock);
        $this->assertSame('25.00', $a->fresh()->prix_unitaire);
        $this->assertSame('35.00', $a->fresh()->prix_vente);
        $this->assertSame(15, $b->fresh()->quantite_stock);
        $movement = GestionStock::where('id_produit', $a->id_produit)->latest('id_stock')->firstOrFail();
        $this->assertSame('25.00', $movement->prix_achat_unitaire);
        $this->assertSame('35.00', $movement->prix_vente_unitaire);
        $this->assertSame($supplierA->id_fournisseur, $movement->id_fournisseur);
        $this->assertSame('normal', $movement->type_achat);
        $this->assertSame('17.00', $ancien->fresh()->prix_achat_unitaire);
        $this->assertSame('26.00', $ancien->fresh()->prix_vente_unitaire);
    }

    public function test_approvisionnement_rejects_supplier_mismatch_and_invalid_quantities_or_prices(): void
    {
        $supplierA = Fournisseur::create(['nom_ste' => 'Fournisseur A']);
        $supplierB = Fournisseur::create(['nom_ste' => 'Fournisseur B']);
        $product = $this->product($supplierA, 4, 10, 15);

        $this->supply($product, $supplierB, 2, 10, 15)->assertSessionHasErrors('id_fournisseur');
        $this->supply($product, $supplierA, 0, 10, 15)->assertSessionHasErrors('quantite');
        $this->supply($product, $supplierA, 1, -1, 15)->assertSessionHasErrors('prix_achat_unitaire');
        $this->assertSame(4, $product->fresh()->quantite_stock);
        $this->assertDatabaseCount('gestion_stocks', 0);
    }

    public function test_quick_product_starts_at_zero_and_unassigned_products_can_be_supplied(): void
    {
        $response = $this->postJson(route('stock.produits.quick-store'), [
            'nom_produit' => 'Produit sans fournisseur', 'prix_unitaire' => 5,
            'prix_vente' => 8, 'id_fournisseur' => '', 'type_achat' => 'normal',
        ])->assertCreated()->assertJsonPath('quantite_stock', 0);
        $product = Produit::findOrFail($response->json('id_produit'));
        $this->assertDatabaseCount('gestion_stocks', 0);
        $this->supply($product, null, 3, 6, 9)->assertRedirect(route('stock.index'));
        $this->assertSame(3, $product->fresh()->quantite_stock);
        $this->assertNull(GestionStock::firstOrFail()->id_fournisseur);
    }

    public function test_duplicate_submission_token_cannot_increment_stock_twice(): void
    {
        $supplier = Fournisseur::create(['nom_ste' => 'Fournisseur unique']);
        $product = $this->product($supplier, 1, 2, 4);
        $token = (string) \Illuminate\Support\Str::uuid();
        $payload = [
            'id_produit' => $product->id_produit, 'id_fournisseur' => $supplier->id_fournisseur,
            'type_achat' => 'normal',
            'quantite' => 4, 'prix_achat_unitaire' => 2, 'prix_vente_unitaire' => 4,
            'cle_soumission' => $token,
        ];
        $this->post(route('stock.approvisionnements.store'), $payload)->assertRedirect(route('stock.index'));
        $this->post(route('stock.approvisionnements.store'), $payload)->assertSessionHas('error');
        $this->assertSame(5, $product->fresh()->quantite_stock);
        $this->assertDatabaseCount('gestion_stocks', 1);
    }

    public function test_same_name_products_are_returned_separately_in_sale_search(): void
    {
        $a = Fournisseur::create(['nom_ste' => 'A']);
        $b = Fournisseur::create(['nom_ste' => 'B']);
        $first = $this->product($a, 10, 10, 15);
        $second = $this->product($b, 20, 12, 18);

        $this->getJson(route('api.vente.produits', ['q' => 'Disjoncteur']))
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id_produit', $first->id_produit)
            ->assertJsonPath('data.0.fournisseur', 'A')
            ->assertJsonPath('data.1.id_produit', $second->id_produit)
            ->assertJsonPath('data.1.fournisseur', 'B');
    }

    public function test_supply_product_search_can_filter_explicitly_unassigned_products(): void
    {
        $vendor = Fournisseur::create(['nom_ste' => 'Vendor']);
        $assigned = $this->product($vendor, 1, 2, 3);
        $unassigned = $this->product(null, 2, 2, 3);
        $this->getJson(route('api.stock.produits', ['q' => 'Disjoncteur', 'fournisseur_id' => 'none']))
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_produit', $unassigned->id_produit);
        $this->assertNotSame($assigned->id_produit, $unassigned->id_produit);
    }

    public function test_same_supplier_can_keep_separate_normal_and_billed_product_stocks(): void
    {
        $supplier = Fournisseur::create(['nom_ste' => 'Fournisseur commun']);
        $normal = $this->product($supplier, 4, 10, 15);
        $billed = Produit::create([
            'nom_produit' => $normal->nom_produit, 'id_fournisseur' => $supplier->id_fournisseur,
            'type_achat' => 'facture', 'prix_unitaire' => 12, 'prix_vente' => 18,
            'quantite_stock' => 7, 'seuil_alerte' => 2,
        ]);

        $this->supply($normal, $supplier, 2, 11, 16)->assertRedirect(route('stock.index'));
        $this->supply($billed, $supplier, 3, 13, 19)->assertRedirect(route('stock.index'));

        $this->assertSame(6, $normal->fresh()->quantite_stock);
        $this->assertSame(10, $billed->fresh()->quantite_stock);
        $this->assertSame('normal', GestionStock::where('id_produit', $normal->id_produit)->latest('id_stock')->value('type_achat'));
        $this->assertSame('facture', GestionStock::where('id_produit', $billed->id_produit)->latest('id_stock')->value('type_achat'));
        $this->getJson(route('api.stock.produits', ['q' => 'Disjoncteur', 'type_achat' => 'facture']))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id_produit', $billed->id_produit);
    }

    public function test_stock_page_exposes_supplier_filter_historical_prices_and_supply_dialog(): void
    {
        $supplier = Fournisseur::create(['nom_ste' => 'Fournisseur stock']);
        $this->product($supplier, 6, 10, 15);

        $this->get(route('stock.index'))
            ->assertOk()->assertSee('Nouvel approvisionnement')
            ->assertSee('Fournisseur stock')->assertSee('Prix achat U.')
            ->assertSee('supplyForm')->assertSee('quickProductModal')
            ->assertSee('quickSupplierModal');
    }

    private function supply(Produit $product, ?Fournisseur $supplier, int $quantity, float $buy, float $sell)
    {
        return $this->post(route('stock.approvisionnements.store'), [
            'id_produit' => $product->id_produit,
            'id_fournisseur' => $supplier?->id_fournisseur ?? 'none',
            'quantite' => $quantity,
            'prix_achat_unitaire' => $buy,
            'prix_vente_unitaire' => $sell,
            'type_achat' => $product->type_achat ?: 'normal',
            'cle_soumission' => (string) \Illuminate\Support\Str::uuid(),
        ]);
    }

    private function product(?Fournisseur $supplier, int $stock, float $buy, float $sell): Produit
    {
        return Produit::create([
            'nom_produit' => 'Disjoncteur C10', 'id_fournisseur' => $supplier?->id_fournisseur,
            'prix_unitaire' => $buy, 'prix_vente' => $sell, 'quantite_stock' => $stock, 'seuil_alerte' => 2,
        ]);
    }
}
