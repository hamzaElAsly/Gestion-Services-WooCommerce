<?php

namespace Tests\Feature;

use App\Models\Devis;
use App\Models\DetailDevis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DevisTvaTest extends TestCase
{
    use RefreshDatabase;

    public function test_devis_sans_tva_enregistre_le_total_ht_comme_ttc(): void
    {
        $devis = $this->creerDevis(null);

        $this->assertSame('0.00', $devis->tva);
        $this->assertSame('1500.00', $devis->montant_total);
    }

    public function test_devis_avec_tva_de_20_pourcent_calcule_le_ttc_cote_serveur(): void
    {
        $devis = $this->creerDevis(20);

        $this->assertSame('1800.00', $devis->montant_total);
    }

    public function test_devis_accepte_une_tva_decimale(): void
    {
        $devis = $this->creerDevis(20.5);

        $this->assertSame('20.50', $devis->tva);
        $this->assertSame('1807.50', $devis->montant_total);
    }

    public function test_modification_du_taux_recalcule_le_total_ttc(): void
    {
        $devis = $this->creerDevis(20);

        $this->actingAs(User::factory()->create())->put(route('devis.update', $devis), [
            'titre' => 'Installation mise à jour',
            'nom_client' => 'Client Test',
            'tva' => 10,
            'produits' => [
                ['nom_produit' => 'Panneau solaire', 'prix' => 750, 'quantite' => 2],
            ],
        ])->assertRedirect(route('devis.show', $devis));

        $devis->refresh();
        $this->assertSame('10.00', $devis->tva);
        $this->assertSame('1650.00', $devis->montant_total);
    }

    public function test_devis_pdf_est_a4_et_pagine_les_tableaux_longs(): void
    {
        $this->actingAs(User::factory()->create());
        $devis = Devis::create(['titre' => 'Fourniture et installation', 'nom_client' => 'Client devis PDF', 'tva' => 20, 'montant_total' => 1221.00]);
        for ($index = 1; $index <= 55; $index++) {
            DetailDevis::create([
                'id_devis' => $devis->id_devis,
                'nom_produit' => "Équipement numéro {$index} — désignation longue de vérification PDF",
                'quantite' => 1,
                'prix_vente' => 18.50,
                'prix_total' => 18.50,
            ]);
        }

        $response = $this->get(route('devis.print', $devis->id_devis))->assertOk()->assertHeader('content-type', 'application/pdf');
        preg_match_all('~/Type\\s*/Page\\b~', $response->getContent(), $pages);
        $this->assertGreaterThanOrEqual(2, count($pages[0]));
        $html = view('PDF.devis', ['devis' => $devis->load('details')])->render();
        $this->assertStringContainsString('table-header-group', $html);
        $this->assertStringContainsString('Équipement numéro 55', $html);
    }

    private function creerDevis(float|int|null $tva): Devis
    {
        $payload = [
            'titre' => 'Installation solaire',
            'nom_client' => 'Client Test',
            'produits' => [
                ['nom_produit' => 'Panneau solaire', 'prix' => 750, 'quantite' => 2],
            ],
        ];
        if ($tva !== null) {
            $payload['tva'] = $tva;
        }

        $this->actingAs(User::factory()->create())
            ->post(route('devis.store'), $payload)
            ->assertSessionHasNoErrors();

        return Devis::latest('id_devis')->firstOrFail();
    }
}
