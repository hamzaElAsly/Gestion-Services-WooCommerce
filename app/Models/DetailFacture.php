<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailFacture extends Model
{
    use HasFactory;

    protected $primaryKey = 'id_detail';

    protected $fillable = [
        'id_facture', 'id_produit', 'nom_produit', 'nom_produit_libre',
        'type_ligne', 'type_achat', 'quantite', 'prix_vente', 'prix_total',
    ];

    protected $casts = [
        'quantite' => 'integer',
        'prix_vente' => 'decimal:2',
        'prix_total' => 'decimal:2',
    ];

    public function facture()
    {
        return $this->belongsTo(Facture::class, 'id_facture', 'id_facture');
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class, 'id_produit', 'id_produit')->withTrashed();
    }
}
