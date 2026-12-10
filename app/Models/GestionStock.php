<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GestionStock extends Model
{
    use HasFactory;

    protected $primaryKey = 'id_stock';

    protected $fillable = [
        'id_produit',
        'nom_produit',
        'nom_fournisseur',
        'type_mouvement',
        'quantite',
        'date_mouvement',
        'description',
        'id_historique',
        'id_vente',
        'id_fournisseur',
        'prix_achat_unitaire',
        'prix_vente_unitaire',
        'type_achat',
        'id_facture',
    ];

    protected $casts = [
        'date_mouvement' => 'datetime',
        'prix_achat_unitaire' => 'decimal:2',
        'prix_vente_unitaire' => 'decimal:2',
    ];

    public function produit()
    {
        return $this->belongsTo(Produit::class, 'id_produit', 'id_produit')->withTrashed();
    }

    public function historique()
    {
        return $this->belongsTo(Historique::class, 'id_historique', 'id_historique');
    }

    public function vente()
    {
        return $this->belongsTo(Vente::class, 'id_vente', 'id_vente');
    }

    public function facture()
    {
        return $this->belongsTo(Facture::class, 'id_facture', 'id_facture');
    }

    public function fournisseur()
    {
        return $this->belongsTo(Fournisseur::class, 'id_fournisseur', 'id_fournisseur');
    }

    public function getTypeBadgeAttribute(): string
    {
        return $this->type_mouvement === 'ENTREE' ? 'success' : 'danger';
    }

    public function getTypeIconAttribute(): string
    {
        return $this->type_mouvement === 'ENTREE' ? '↑' : '↓';
    }

    public function scopeEntrees($query)
    {
        return $query->where('type_mouvement', 'ENTREE');
    }

    public function scopeSorties($query)
    {
        return $query->where('type_mouvement', 'SORTIE');
    }
}
