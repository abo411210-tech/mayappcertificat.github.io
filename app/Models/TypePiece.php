<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TypePiece extends Model
{
    public const CONCERNE_HEBERGE = 'heberge';

    public const CONCERNE_HEBERGEUR = 'hebergeur';

    public const CONCERNE_LOGEMENT = 'logement';

    public const CONCERNES = [
        self::CONCERNE_HEBERGE => 'Hébergé',
        self::CONCERNE_HEBERGEUR => 'Hébergeur',
        self::CONCERNE_LOGEMENT => 'Logement',
    ];

    protected $table = 'type_pieces';

    protected $fillable = ['code', 'libelle', 'concerne', 'obligatoire', 'est_actif'];

    protected $casts = ['obligatoire' => 'boolean', 'est_actif' => 'boolean'];

    /* ---------- Relations ---------- */

    public function piecesJointes(): HasMany
    {
        return $this->hasMany(PieceJointe::class);
    }

    /* ---------- Scopes ---------- */

    public function scopeActifs(Builder $query): Builder
    {
        return $query->where('est_actif', true);
    }

    public function scopeObligatoires(Builder $query): Builder
    {
        return $query->where('obligatoire', true);
    }

    public function scopePourConcerne(Builder $query, string $concerne): Builder
    {
        return $query->where('concerne', $concerne);
    }

    /* ---------- Affichage ---------- */

    public function libelleConcerne(): string
    {
        return self::CONCERNES[$this->concerne] ?? ucfirst((string) $this->concerne);
    }

    public function getConcerneLibelleAttribute(): string
    {
        return $this->libelleConcerne();
    }
}
