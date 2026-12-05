<?php

namespace Tests\Feature;

use App\Models\Fournisseur;
use App\Models\GestionStock;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FournisseurManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_fournisseur_peut_etre_cree_sans_telephone_et_les_champs_sont_normalises(): void
    {
        $this->actingAs($this->user)->post(route('fournisseurs.store'), ['nom_ste' => '  Société   Atlas  '])
            ->assertRedirect(route('fournisseurs.index'))
            ->assertSessionHas('success', 'Fournisseur ajouté avec succès.');

        $this->assertDatabaseHas('fournisseurs', ['nom_ste' => 'Société Atlas', 'telephone' => null]);
    }

    public function test_nom_vide_et_nom_duplique_sont_rejetes(): void
    {
        $this->actingAs($this->user)->post(route('fournisseurs.store'), ['nom_ste' => ''])->assertSessionHasErrors('nom_ste');
        Fournisseur::create(['nom_ste' => 'Atlas']);
        $this->actingAs($this->user)->post(route('fournisseurs.store'), ['nom_ste' => ' Atlas '])->assertSessionHasErrors('nom_ste');
    }

    public function test_fournisseur_peut_etre_modifie_et_affiche_dans_une_fiche_detaillee(): void
    {
        $fournisseur = Fournisseur::create(['nom_ste' => 'Atlas']);
        $this->actingAs($this->user)->put(route('fournisseurs.update', $fournisseur), [
            'nom_ste' => 'Atlas Électricité', 'telephone' => '  0600000000  ',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('fournisseurs', ['id_fournisseur' => $fournisseur->id_fournisseur, 'nom_ste' => 'Atlas Électricité', 'telephone' => '0600000000']);

        $this->actingAs($this->user)->get(route('fournisseurs.show', $fournisseur))
            ->assertOk()->assertSee('Informations générales')->assertSee('Historique des approvisionnements')
            ->assertSee('table-responsive', false)->assertSee('col-12 col-md-3', false)
            ->assertSee('modal-dialog modal-dialog-centered', false);
    }

    public function test_suppression_est_bloquee_par_produits_actifs_supprimes_ou_mouvements(): void
    {
        $fournisseur = Fournisseur::create(['nom_ste' => 'Atlas']);
        $produit = $this->creerProduit($fournisseur, 3);
        $produit->delete();

        $this->actingAs($this->user)->delete(route('fournisseurs.destroy', $fournisseur))
            ->assertRedirect(route('fournisseurs.index'))->assertSessionHas('error');
        $this->assertDatabaseHas('fournisseurs', ['id_fournisseur' => $fournisseur->id_fournisseur]);
    }

    public function test_suppression_est_bloquee_par_un_mouvement_meme_sans_produit_associe(): void
    {
        $fournisseur = Fournisseur::create(['nom_ste' => 'Atlas']);
        $produit = $this->creerProduit(null, 0);
        GestionStock::create([
            'id_produit' => $produit->id_produit,
            'id_fournisseur' => $fournisseur->id_fournisseur,
            'type_mouvement' => 'ENTREE',
            'quantite' => 2,
        ]);

        $this->actingAs($this->user)->delete(route('fournisseurs.destroy', $fournisseur))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('fournisseurs', ['id_fournisseur' => $fournisseur->id_fournisseur]);
    }

    public function test_fournisseur_inutilise_peut_etre_supprime(): void
    {
        $fournisseur = Fournisseur::create(['nom_ste' => 'Atlas']);
        $this->actingAs($this->user)->delete(route('fournisseurs.destroy', $fournisseur))
            ->assertRedirect(route('fournisseurs.index'))->assertSessionHas('success');
        $this->assertDatabaseMissing('fournisseurs', ['id_fournisseur' => $fournisseur->id_fournisseur]);
    }

    public function test_creation_rapide_retourne_un_fournisseur_json(): void
    {
        $this->actingAs($this->user)->postJson(route('fournisseurs.quick-store'), ['nom_ste' => 'Atlas Express'])
            ->assertCreated()->assertJsonPath('nom_ste', 'Atlas Express');
    }

    public function test_recherche_et_pagination_de_l_annuaire_fournisseurs(): void
    {
        for ($i = 1; $i <= 17; $i++) {
            Fournisseur::create(['nom_ste' => "Société {$i}", 'telephone' => $i === 17 ? '0612345678' : null]);
        }

        $this->actingAs($this->user)->get(route('fournisseurs.index', ['search' => '0612345678']))
            ->assertOk()->assertViewHas('fournisseurs', fn ($items) => $items->total() === 1)
            ->assertSee('0612345678');
        $this->actingAs($this->user)->get(route('fournisseurs.index'))
            ->assertOk()->assertViewHas('fournisseurs', fn ($items) => $items->total() === 17 && $items->perPage() === 15)
            ->assertSee('Nombre total de fournisseurs');
    }

    public function test_produits_de_meme_nom_sont_distincts_et_stocke_leurs_fournisseurs(): void
    {
        $a = Fournisseur::create(['nom_ste' => 'Fournisseur A']);
        $b = Fournisseur::create(['nom_ste' => 'Fournisseur B']);
        $first = $this->creerProduit($a, 5);
        $second = $this->creerProduit($b, 7);

        $this->assertNotSame($first->id_produit, $second->id_produit);
        $this->assertSame('Fournisseur A', $first->fresh()->fournisseur->nom_ste);
        $this->assertSame('Fournisseur B', $second->fresh()->fournisseur->nom_ste);
        $this->assertSame(5, $first->mouvementsStock()->first()->quantite);
        $this->assertSame('12.50', $first->mouvementsStock()->first()->prix_achat_unitaire);
    }

    public function test_produit_peut_etre_cree_sans_fournisseur_et_les_filtres_produits_fonctionnent(): void
    {
        $fournisseur = Fournisseur::create(['nom_ste' => 'Atlas']);
        $linked = $this->creerProduit($fournisseur, 0);
        $unlinked = $this->creerProduit(null, 0);

        $this->actingAs($this->user)->get(route('produits.index', ['id_fournisseur' => $fournisseur->id_fournisseur]))
            ->assertOk()->assertViewHas('produits', fn ($items) => $items->total() === 1 && $items->first()->id_produit === $linked->id_produit);
        $this->actingAs($this->user)->get(route('produits.index', ['id_fournisseur' => 'none']))
            ->assertOk()->assertViewHas('produits', fn ($items) => $items->total() === 1 && $items->first()->id_produit === $unlinked->id_produit);
    }

    public function test_formulaires_produit_affichent_l_association_et_la_creation_rapide(): void
    {
        $fournisseur = Fournisseur::create(['nom_ste' => 'Atlas']);
        $produit = $this->creerProduit($fournisseur, 0);

        $this->actingAs($this->user)->get(route('produits.create'))
            ->assertOk()->assertSee('Fournisseur (facultatif)')->assertSee('Aucun fournisseur')->assertSee('quickFournisseurModal');
        $this->actingAs($this->user)->get(route('produits.edit', $produit))
            ->assertOk()->assertSee('Atlas')->assertSee('quickFournisseurModal');
    }

    public function test_routes_fournisseurs_sont_protegees_par_authentification(): void
    {
        $this->get(route('fournisseurs.index'))->assertRedirect(route('login'));
    }

    public function test_fournisseur_ne_peut_pas_etre_reaffecte_apres_stock_ou_mouvement(): void
    {
        $a = Fournisseur::create(['nom_ste' => 'A']);
        $b = Fournisseur::create(['nom_ste' => 'B']);
        $produit = $this->creerProduit($a, 4);

        $this->actingAs($this->user)->put(route('produits.update', $produit), $this->payload($b->id_fournisseur, 4))
            ->assertSessionHasErrors('id_fournisseur');
        $this->assertSame($a->id_fournisseur, $produit->fresh()->id_fournisseur);
    }

    public function test_fournisseur_detaille_utilise_le_prix_historique_et_garde_les_filtres_en_pagination(): void
    {
        $fournisseur = Fournisseur::create(['nom_ste' => 'Atlas']);
        $produit = $this->creerProduit($fournisseur, 1);
        GestionStock::create([
            'id_produit' => $produit->id_produit,
            'id_fournisseur' => $fournisseur->id_fournisseur,
            'type_mouvement' => 'ENTREE',
            'quantite' => 3,
            'date_mouvement' => '2026-11-10 18:30:00',
            'prix_achat_unitaire' => 7.25,
            'prix_vente_unitaire' => 10,
        ]);
        GestionStock::create([
            'id_produit' => $produit->id_produit,
            'id_fournisseur' => $fournisseur->id_fournisseur,
            'type_mouvement' => 'ENTREE',
            'quantite' => 2,
            'date_mouvement' => '2026-11-09 10:00:00',
        ]);

        $this->actingAs($this->user)->get(route('fournisseurs.show', [
            'fournisseur' => $fournisseur->id_fournisseur,
            'date_debut' => '2026-11-10', 'date_fin' => '2026-11-10', 'supply_search' => 'Disjoncteur',
        ]))->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['achats'] === 34.25)
            ->assertViewHas('stats', fn ($stats) => $stats['sans_prix'] === 1)
            ->assertViewHas('approvisionnements', fn ($items) => $items->total() === 1 && str_contains($items->url(2), 'supply_search=Disjoncteur'))
            ->assertSee('34.25 MAD')->assertSee('n’ont pas de prix d’achat historique');
    }

    public function test_entree_stock_enregistre_le_prix_saisi_et_le_fournisseur_associe(): void
    {
        $fournisseur = Fournisseur::create(['nom_ste' => 'Atlas']);
        $produit = $this->creerProduit($fournisseur, 0);

        $this->actingAs($this->user)->post(route('produits.ajouter-stock', $produit), [
            'quantite' => 4,
            'prix_achat_unitaire' => '9.75',
        ])->assertRedirect();

        $this->assertDatabaseHas('gestion_stocks', [
            'id_produit' => $produit->id_produit,
            'id_fournisseur' => $fournisseur->id_fournisseur,
            'quantite' => 4,
            'prix_achat_unitaire' => '9.75',
            'prix_vente_unitaire' => '18.00',
        ]);
    }

    public function test_mouvement_historique_sans_donnees_fournisseur_reste_non_attribue(): void
    {
        $produit = $this->creerProduit(null, 0);
        $mouvement = GestionStock::create([
            'id_produit' => $produit->id_produit,
            'type_mouvement' => 'ENTREE',
            'quantite' => 6,
        ]);

        $mouvement = $mouvement->fresh();
        $this->assertNull($mouvement->id_fournisseur);
        $this->assertNull($mouvement->prix_achat_unitaire);
        $this->assertNull($mouvement->prix_vente_unitaire);
    }

    private function creerProduit(?Fournisseur $fournisseur, int $stock): Produit
    {
        $payload = $this->payload($fournisseur?->id_fournisseur, $stock);
        $this->actingAs($this->user)->post(route('produits.store'), $payload)->assertRedirect(route('produits.index'));

        return Produit::withTrashed()->latest('id_produit')->firstOrFail();
    }

    private function payload(?int $fournisseurId, int $stock): array
    {
        return [
            'nom_produit' => 'Disjoncteur C10',
            'id_fournisseur' => $fournisseurId,
            'prix_unitaire' => 12.5,
            'prix_vente' => 18,
            'quantite_stock' => $stock,
            'seuil_alerte' => 2,
        ];
    }
}
