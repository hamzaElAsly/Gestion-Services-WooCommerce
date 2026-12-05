<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Fournisseur extends Model
{
    protected $primaryKey = 'id_fournisseur';

    protected $fillable = ['nom_ste', 'telephone'];

    public function produits()
    {
        return $this->hasMany(Produit::class, 'id_fournisseur', 'id_fournisseur');
    }

    public function approvisionnements()
    {
        return $this->hasMany(GestionStock::class, 'id_fournisseur', 'id_fournisseur');
    }
}
