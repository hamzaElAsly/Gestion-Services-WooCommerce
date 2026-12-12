<?php

namespace Tests\Feature;

use App\Models\DetailFacture;
use App\Models\Facture;
use App\Models\GestionStock;
use App\Models\Produit;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FactureManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    public function test_facture_supporte_client_facultatif_produits_catalogue_et_libres_et_decremente_uniquement_le_catalogue(): void
    {
        $product = $this->product(5, 'Disjoncteur C10');
        $this->post(route('factures.store'), [
            'num_facture' => ' FAC-2026-001 ', 'date_facture' => '2026-12-06', 'ice' => '003778507000061',
            'charges' => '2.00', 'taux_tva' => '20.00', 'produits' => [
                ['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'nom_produit_libre' => 'Disjoncteur C10', 'quantite' => 3, 'prix_unitaire' => '12.00'],
                ['type_ligne' => 'libre', 'id_produit' => '', 'nom_produit_libre' => 'Pose', 'quantite' => 2, 'prix_unitaire' => '5.50'],
            ],
        ])->assertRedirect();

        $invoice = Facture::with('details')->firstOrFail();
        $this->assertSame('FAC-2026-001', $invoice->num_facture);
        $this->assertNull($invoice->nom_client);
        $this->assertSame('003778507000061', $invoice->ice);
        $this->assertSame('49.00', $invoice->montant_ht);
        $this->assertSame('9.80', $invoice->montant_tva);
        $this->assertSame('58.80', $invoice->montant_ttc);
        $this->assertSame('58.80', $invoice->montant_total);
        $this->assertSame(2, $invoice->details->count());
        $this->assertSame($product->id_produit, $invoice->details[0]->id_produit);
        $this->assertSame('stock', $invoice->details[0]->type_ligne);
        $this->assertSame('normal', $invoice->details[0]->type_achat);
        $this->assertNull($invoice->details[0]->nom_produit_libre);
        $this->assertNull($invoice->details[1]->id_produit);
        $this->assertSame('Pose', $invoice->details[1]->nom_produit_libre);
        $this->assertTrue($invoice->impact_stock);
        $this->assertSame(2, $product->fresh()->quantite_stock);
        $this->assertSame('5.00', $product->fresh()->prix_unitaire);
        $this->assertSame('10.00', $product->fresh()->prix_vente);
        $this->assertSame(1, GestionStock::count());
        $this->assertSame($invoice->id_facture, GestionStock::firstOrFail()->id_facture);
        $this->assertSame(0, Vente::count());
    }

    public function test_ice_and_duplicate_invoice_number_are_validated_even_after_soft_delete(): void
    {
        $payload = $this->payload();
        $payload['ice'] = '12345678901234';
        $this->from(route('factures.create'))->post(route('factures.store'), $payload)->assertRedirect(route('factures.create'))->assertSessionHasErrors('ice');

        $invoice = $this->createInvoice();
        $invoice->delete();
        $this->post(route('factures.store'), $this->payload(['num_facture' => $invoice->num_facture]))
            ->assertSessionHasErrors('num_facture');
    }

    public function test_invoice_rejects_quantity_above_available_stock_and_rolls_back(): void
    {
        $product = $this->product(0);
        $this->post(route('factures.store'), $this->payload([['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'nom_produit_libre' => $product->nom_produit, 'quantite' => 1, 'prix_unitaire' => '3.25']]))
            ->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseCount('factures', 0);
        $this->assertSame(0, $product->fresh()->quantite_stock);
        $this->assertSame(0, GestionStock::count());
    }

    public function test_negative_quantity_price_and_invalid_product_type_are_rejected(): void
    {
        $product = $this->product(2);
        $payload = $this->payload([['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'quantite' => 0, 'prix_unitaire' => '-1']]);
        $this->post(route('factures.store'), $payload)->assertSessionHasErrors(['produits.0.quantite', 'produits.0.prix_unitaire']);
        $payload['produits'][0] = ['type_ligne' => 'stock', 'id_produit' => 999999, 'quantite' => 1, 'prix_unitaire' => 1];
        $this->post(route('factures.store'), $payload)->assertSessionHasErrors('produits.0.id_produit');
        $this->assertSame(2, $product->fresh()->quantite_stock);
    }

    public function test_update_preserves_product_snapshot_and_does_not_change_catalogue_prices_or_unchanged_stock(): void
    {
        $product = $this->product(4, 'Désignation historique');
        $invoice = $this->createInvoice([['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'nom_produit_libre' => 'Désignation historique', 'quantite' => 2, 'prix_unitaire' => '15.00']]);
        $detail = $invoice->details()->firstOrFail();
        $product->update(['nom_produit' => 'Nom catalogue modifié', 'prix_vente' => 99]);

        $this->put(route('factures.update', $invoice), $this->payload([[
            'id_detail' => $detail->id_detail, 'type_ligne' => 'stock', 'id_produit' => $product->id_produit,
            'nom_produit_libre' => 'Désignation historique', 'quantite' => 2, 'prix_unitaire' => '15.00',
        ]], ['num_facture' => $invoice->num_facture, 'taux_tva' => '0.00']))->assertRedirect(route('factures.show', $invoice));

        $fresh = $invoice->fresh('details');
        $this->assertSame('Désignation historique', $fresh->details->first()->nom_produit);
        $this->assertSame('15.00', $fresh->details->first()->prix_vente);
        $this->assertSame(2, $product->fresh()->quantite_stock);
        $this->assertSame(1, GestionStock::count());
    }

    public function test_invoice_list_filters_by_number_client_ice_and_dates_and_paginates(): void
    {
        $this->createInvoice([], ['num_facture' => 'JAN-001', 'nom_client' => 'Amina', 'ice' => '012345678901234', 'date_facture' => '2026-01-12']);
        $this->createInvoice([], ['num_facture' => 'FEB-001', 'nom_client' => 'Youssef', 'ice' => '123456789012345', 'date_facture' => '2026-02-12']);

        $this->get(route('factures.index', ['search' => 'Amina', 'date_debut' => '2026-01-01', 'date_fin' => '2026-01-31']))
            ->assertOk()->assertSee('JAN-001')->assertDontSee('FEB-001')->assertSee('date_debut');
        $this->get(route('factures.index', ['search' => '123456789012345']))
            ->assertOk()->assertSee('FEB-001')->assertDontSee('JAN-001');
        $this->get(route('factures.index', ['date_fin' => '2026-01-31']))->assertOk()->assertSee('JAN-001')->assertDontSee('FEB-001');
        $this->get(route('factures.index', ['date_debut' => '2026-02-01', 'date_fin' => '2026-01-31']))
            ->assertSessionHasErrors('date_fin');
    }

    public function test_soft_deleting_invoice_keeps_its_number_reserved_and_restores_exact_stock_once(): void
    {
        $product = $this->product(8);
        $invoice = $this->createInvoice([['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'nom_produit_libre' => $product->nom_produit, 'quantite' => 4, 'prix_unitaire' => '8.00']]);
        $this->delete(route('factures.destroy', $invoice))->assertRedirect(route('factures.index'));
        $this->assertSoftDeleted('factures', ['id_facture' => $invoice->id_facture]);
        $this->assertSame(8, $product->fresh()->quantite_stock);
        $this->assertSame(2, GestionStock::count());
        $this->assertSame(1, GestionStock::where('type_mouvement', 'ENTREE')->count());
    }

    public function test_deleted_catalogue_product_cannot_be_increased_or_restored_to_a_same_name_product(): void
    {
        $product = $this->product(4, 'Produit historique supprimé');
        $invoice = $this->createInvoice([[
            'type_ligne' => 'stock', 'id_produit' => $product->id_produit,
            'nom_produit_libre' => $product->nom_produit, 'quantite' => 2, 'prix_unitaire' => '10.00',
        ]]);
        $line = $invoice->details()->firstOrFail();
        $product->forceDelete();
        $sameNameProduct = $this->product(10, 'Produit historique supprimé');

        $this->put(route('factures.update', $invoice), $this->payload([[
            'id_detail' => $line->id_detail, 'type_ligne' => 'stock', 'id_produit' => '',
            'nom_produit_libre' => 'Produit historique supprimé', 'quantite' => 3, 'prix_unitaire' => '10.00',
        ]], ['num_facture' => $invoice->num_facture]))
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame(2, $line->fresh()->quantite);

        $this->delete(route('factures.destroy', $invoice))
            ->assertRedirect(route('factures.index'))
            ->assertSessionHas('success', 'Facture supprimée. Le stock des produits encore présents a été restauré ; celui du produit supprimé du catalogue ne pouvait pas l’être.');
        $this->assertSame(10, $sameNameProduct->fresh()->quantite_stock);
        $this->assertSame(1, GestionStock::count());
    }

    public function test_invoice_pdf_is_a4_pdf_and_contains_invoice_snapshots(): void
    {
        $invoice = $this->createInvoice([['type_ligne' => 'libre', 'id_produit' => '', 'nom_produit_libre' => 'Prestation spéciale', 'quantite' => 1, 'prix_unitaire' => '100.00']], ['nom_client' => 'Client PDF', 'ice' => '001234567890123', 'taux_tva' => 20]);
        $this->get(route('factures.pdf', $invoice))->assertOk()->assertHeader('content-type', 'application/pdf');
        $html = view('PDF.facture-commerciale', ['facture' => $invoice->load('details')])->render();
        $this->assertStringContainsString('FACTURE', $html);
        $this->assertStringContainsString('Prestation spéciale', $html);
        $this->assertStringContainsString('ICE : 001234567890123', $html);
        $this->assertStringNotContainsString('Produit libre', $html);
    }

    public function test_invoice_pdf_keeps_table_rows_readable_across_multiple_pages(): void
    {
        $lines = [];
        for ($index = 1; $index <= 55; $index++) {
            $lines[] = ['type_ligne' => 'libre', 'id_produit' => '', 'nom_produit_libre' => "Article facturé numéro {$index} — désignation longue de test", 'quantite' => 1, 'prix_unitaire' => '18.50'];
        }
        $invoice = $this->createInvoice($lines, ['num_facture' => 'FAC-MULTI-001']);
        $response = $this->get(route('factures.pdf', $invoice))->assertOk()->assertHeader('content-type', 'application/pdf');

        preg_match_all('~/Type\\s*/Page\\b~', $response->getContent(), $pages);
        $this->assertGreaterThanOrEqual(2, count($pages[0]), 'A long invoice should paginate across at least two A4 pages.');
    }

    public function test_commercial_invoice_pdf_uses_shared_branding_and_paginates_long_invoices(): void
    {
        $lines = [];
        for ($index = 1; $index <= 55; $index++) {
            $lines[] = ['type_ligne' => 'libre', 'id_produit' => '', 'nom_produit_libre' => "Ligne commerciale {$index} — fourniture et prestation", 'quantite' => 1, 'prix_unitaire' => '18.50'];
        }
        $invoice = $this->createInvoice($lines, ['num_facture' => 'FAC-BRAND-001', 'nom_client' => 'Client PDF', 'ice' => '001234567890123']);
        $response = $this->get(route('factures.pdf', $invoice))->assertOk()->assertHeader('content-type', 'application/pdf');
        preg_match_all('~/Type\\s*/Page\\b~', $response->getContent(), $pages);
        $this->assertGreaterThanOrEqual(2, count($pages[0]));
        $html = view('PDF.facture-commerciale', ['facture' => $invoice->load('details')])->render();
        $this->assertStringContainsString('FACTURE', $html);
        $this->assertStringContainsString('Ste. CHARRAK TECHNOLOGY', $html);
        $this->assertStringContainsString('table-header-group', $html);
        $this->assertStringContainsString('ICE : 001234567890123', $html);
        $this->assertStringNotContainsString('Fournisseur', $html);
    }

    public function test_guest_cannot_access_invoice_module(): void
    {
        auth()->logout();
        $this->get(route('factures.index'))->assertRedirect(route('login'));
    }

    public function test_create_form_has_invoice_fields_one_line_action_and_stock_independent_autocomplete(): void
    {
        $this->get(route('factures.create'))
            ->assertOk()
            ->assertSee('name="num_facture"', false)
            ->assertSee('name="date_facture"', false)
            ->assertSee('name="ice"', false)
            ->assertSee('placeholder="Rechercher ou saisir un produit..."', false)
            ->assertSee('Ajouter une ligne')
            ->assertSee('invoice-summary')
            ->assertSee('const searchUrl =', false)
            ->assertSee('invoice-suggestions')
            ->assertSee('value="'.now()->format('Y-m-d').'"', false)
            ->assertSee('invoice_type_filter', false)
            ->assertSee('stock sera automatiquement mis', false);
    }

    public function test_invoice_edit_reconciles_only_stock_difference_and_old_invoice_stays_stock_independent(): void
    {
        $product = $this->product(10);
        $invoice = $this->createInvoice([['type_ligne' => 'stock', 'id_produit' => $product->id_produit, 'nom_produit_libre' => $product->nom_produit, 'quantite' => 3, 'prix_unitaire' => '10.00']]);
        $this->assertSame(7, $product->fresh()->quantite_stock);
        $detail = $invoice->details()->firstOrFail();
        $this->put(route('factures.update', $invoice), $this->payload([[
            'id_detail' => $detail->id_detail, 'type_ligne' => 'stock', 'id_produit' => $product->id_produit,
            'nom_produit_libre' => $product->nom_produit, 'quantite' => 5, 'prix_unitaire' => '10.00',
        ]], ['num_facture' => $invoice->num_facture]))->assertRedirect(route('factures.show', $invoice));
        $this->assertSame(5, $product->fresh()->quantite_stock);
        $this->assertSame(5, GestionStock::where('id_facture', $invoice->id_facture)->where('type_mouvement', 'SORTIE')->sum('quantite'));

        $legacy = Facture::create([
            'num_facture' => 'LEGACY-001', 'date_facture' => '2026-01-01', 'impact_stock' => false,
            'montant_ht' => 10, 'montant_tva' => 0, 'montant_ttc' => 10, 'montant_total' => 10,
        ]);
        DetailFacture::create([
            'id_facture' => $legacy->id_facture, 'id_produit' => $product->id_produit,
            'nom_produit' => $product->nom_produit, 'type_ligne' => 'stock', 'type_achat' => 'normal',
            'quantite' => 2, 'prix_vente' => 5, 'prix_total' => 10,
        ]);
        $this->put(route('factures.update', $legacy), $this->payload([[
            'id_detail' => $legacy->details()->first()->id_detail, 'type_ligne' => 'stock', 'id_produit' => $product->id_produit,
            'nom_produit_libre' => $product->nom_produit, 'quantite' => 2, 'prix_unitaire' => '5.00',
        ]], ['num_facture' => 'LEGACY-001']))->assertRedirect(route('factures.show', $legacy));
        $this->assertFalse($legacy->fresh()->impact_stock);
        $this->assertSame(5, $product->fresh()->quantite_stock);
        $this->delete(route('factures.destroy', $legacy))->assertRedirect(route('factures.index'));
        $this->assertSame(5, $product->fresh()->quantite_stock);
    }

    private function product(int $stock = 5, string $name = 'Produit test'): Produit
    {
        return Produit::create(['nom_produit' => $name, 'prix_unitaire' => 5, 'prix_vente' => 10, 'quantite_stock' => $stock, 'seuil_alerte' => 1]);
    }

    private function payload(array $lines = [], array $extra = []): array
    {
        return array_merge([
            'num_facture' => 'FAC-TEST-001', 'nom_client' => null, 'ice' => null,
            'date_facture' => '2026-12-06', 'charges' => '0.00', 'taux_tva' => '0.00',
            'produits' => $lines ?: [['type_ligne' => 'libre', 'id_produit' => '', 'nom_produit_libre' => 'Article test', 'quantite' => 1, 'prix_unitaire' => '10.00']],
        ], $extra);
    }

    private function createInvoice(array $lines = [], array $extra = []): Facture
    {
        $this->post(route('factures.store'), $this->payload($lines, $extra))->assertSessionHasNoErrors();
        return Facture::with('details')->latest('id_facture')->firstOrFail();
    }
}
