<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Facture extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id_facture';

    protected $fillable = [
        'num_facture', 'nom_client', 'ice', 'date_facture', 'charges',
        'montant_ht', 'taux_tva', 'montant_tva', 'montant_ttc', 'montant_total', 'impact_stock',
    ];

    protected $casts = [
        'date_facture' => 'date',
        'charges' => 'decimal:2',
        'montant_ht' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        'montant_tva' => 'decimal:2',
        'montant_ttc' => 'decimal:2',
        'montant_total' => 'decimal:2',
        'impact_stock' => 'boolean',
    ];

    public function details()
    {
        return $this->hasMany(DetailFacture::class, 'id_facture', 'id_facture');
    }

    public function mouvementsStock()
    {
        return $this->hasMany(GestionStock::class, 'id_facture', 'id_facture');
    }
}
