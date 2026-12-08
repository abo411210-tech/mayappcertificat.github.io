<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PieceJointe extends Model
{
    public const STATUT_EN_ATTENTE = 'en_attente';

    public const STATUT_CONFORME = 'conforme';

    public const STATUT_NON_CONFORME = 'non_conforme';

    protected $table = 'pieces_jointes';

    protected $fillable = [
        'demande_id', 'type_piece_id', 'nom_original', 'chemin', 'mime', 'taille',
        'hash_sha256', 'statut_verification', 'motif_non_conformite', 'verifie_par', 'verifie_at',
    ];

    /** Le chemin de stockage et l'empreinte ne doivent jamais être exposés au client. */
    protected $hidden = ['chemin', 'hash_sha256'];

    protected $casts = [
        'taille' => 'integer',
        'verifie_at' => 'datetime',
    ];

    /* ---------- Relations ---------- */

    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class);
    }

    public function typePiece(): BelongsTo
    {
        return $this->belongsTo(TypePiece::class);
    }

    public function verificateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifie_par');
    }

    /* ---------- Scopes ---------- */

    public function scopeConformes(Builder $query): Builder
    {
        return $query->where('statut_verification', self::STATUT_CONFORME);
    }

    public function scopeNonConformes(Builder $query): Builder
    {
        return $query->where('statut_verification', self::STATUT_NON_CONFORME);
    }

    public function scopeEnAttente(Builder $query): Builder
    {
        return $query->where('statut_verification', self::STATUT_EN_ATTENTE);
    }

    /* ---------- État ---------- */

    public function estConforme(): bool
    {
        return $this->statut_verification === self::STATUT_CONFORME;
    }

    public function estNonConforme(): bool
    {
        return $this->statut_verification === self::STATUT_NON_CONFORME;
    }

    public function estEnAttente(): bool
    {
        return $this->statut_verification === self::STATUT_EN_ATTENTE;
    }

    /* ---------- Affichage ---------- */

    public function getExtensionAttribute(): string
    {
        return strtolower(pathinfo((string) $this->nom_original, PATHINFO_EXTENSION));
    }
}
