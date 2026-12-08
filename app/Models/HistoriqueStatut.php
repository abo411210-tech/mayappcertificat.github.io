<?php

namespace App\Models;

use App\Enums\StatutDemande;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoriqueStatut extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'historique_statuts';

    protected $fillable = ['demande_id', 'user_id', 'ancien_statut', 'nouveau_statut', 'commentaire'];

    protected $casts = [
        'ancien_statut' => StatutDemande::class,
        'nouveau_statut' => StatutDemande::class,
    ];

    /* ---------- Relations ---------- */

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /* ---------- Scopes ---------- */

    public function scopeChronologique(Builder $query): Builder
    {
        return $query->oldest('created_at');
    }

    /* ---------- Affichage ---------- */

    public function libelle(): string
    {
        return $this->nouveau_statut instanceof StatutDemande
            ? $this->nouveau_statut->libelle()
            : (string) $this->nouveau_statut;
    }
}
