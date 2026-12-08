<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Hebergeur extends Model
{
    protected $fillable = [
        'demande_id', 'nom', 'prenom', 'date_naissance', 'lieu_naissance', 'nin',
        'num_piece_identite', 'date_delivrance_piece', 'autorite_delivrance',
        'adresse', 'telephone', 'lien_parente',
    ];

    protected $casts = ['date_naissance' => 'date', 'date_delivrance_piece' => 'date'];

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function nomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    public function getNomCompletAttribute(): string
    {
        return $this->nomComplet();
    }
}
