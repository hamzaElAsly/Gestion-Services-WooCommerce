<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CategorieController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\HistoriqueController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\DevisController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\VenteController;
use App\Http\Controllers\FournisseurController;
use App\Http\Controllers\FactureController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard-v2', function (DashboardController $dashboard) {
        $currentDashboard = $dashboard->index();
        return view('dashboard.Index2', $currentDashboard->getData());
    })->name('dashboard.v2');

    // Clients
    Route::resource('clients', ClientController::class);
    
    // Notes
    Route::resource('note', NoteController::class);

    // Catégories
    Route::resource('categories', CategorieController::class)
        ->parameters(['categories' => 'categorie'])
        ->only(['index', 'store', 'update', 'destroy']);

    // Produits
    Route::delete('/produits/catalogue/vider', [ProduitController::class, 'viderCatalogue'])->name('produits.vider-catalogue');
    Route::resource('produits', ProduitController::class);
    Route::post('/produits/{produit}/ajouter-stock', [ProduitController::class, 'ajouterStock'])
        ->name('produits.ajouter-stock');

    // Fournisseurs
    Route::post('/fournisseurs/creation-rapide', [FournisseurController::class, 'quickStore'])
        ->name('fournisseurs.quick-store');
    Route::resource('fournisseurs', FournisseurController::class)
        ->only(['index', 'store', 'show', 'update', 'destroy']);

    // Historique des services
    Route::resource('historique', HistoriqueController::class);
    Route::get('/historique-mensuel', [HistoriqueController::class, 'imprimerMensuel'])
        ->name('historique.mensuel');
    Route::get('/historique/{historique}/facture', [HistoriqueController::class, 'imprimerFacture'])
        ->name('historique.facture');
    Route::get('/api/produits/{produit}/info', [HistoriqueController::class, 'getProduitInfo'])
        ->name('api.produit.info');

    // Devis
    Route::resource('devis', DevisController::class);
    Route::get('devis/{id}/print', [DevisController::class, 'print'])->name('devis.print');

    // Factures autonomes (sans effet sur les ventes ni le stock)
    Route::get('/factures/{facture}/pdf', [FactureController::class, 'pdf'])->name('factures.pdf');
    Route::resource('factures', FactureController::class);

    // Ventes
    Route::resource('vente', VenteController::class);
    Route::get('vente/{id}/imprimer', [VenteController::class, 'imprimerTicket'])->name('vente.imprimer');
    Route::get('/api/vente/produits', [VenteController::class, 'searchProducts'])->name('api.vente.produits');
    Route::get('/api/vente/produit/{produit}', [VenteController::class, 'getProduitInfo'])->name('api.vente.produit');
    
    // Gestion du stock
    Route::get('/stock', [StockController::class, 'index'])->name('stock.index');
    Route::get('/stock/etat', [StockController::class, 'etatStock'])->name('stock.etat');
    Route::get('/api/stock/produits', [StockController::class, 'searchSupplyProducts'])->name('api.stock.produits');
    Route::post('/stock/produits/creation-rapide', [StockController::class, 'quickCreateProduct'])->name('stock.produits.quick-store');
    Route::post('/stock/approvisionnements', [StockController::class, 'storeApprovisionnement'])->name('stock.approvisionnements.store');
    Route::post('/stock/entree', [StockController::class, 'entreeStock'])->name('stock.entree');

});

require __DIR__.'/auth.php';
