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

    /**
     * Documents exigés pour constituer une demande de certificat de résidence.
     * L'attestation d'hébergement n'est pas scannée : elle est signée en ligne
     * par les deux parties puis générée en PDF.
     */
    public const DEFINITIONS = [
        'cni_heberge' => [
            'libelle' => "Carte nationale d'identité du demandeur (hébergé)",
            'concerne' => self::CONCERNE_HEBERGE,
            'obligatoire' => true,
        ],
        'cni_hebergeur' => [
            'libelle' => "Carte nationale d'identité de l'hébergeur",
            'concerne' => self::CONCERNE_HEBERGEUR,
            'obligatoire' => true,
        ],
        'acte_naissance' => [
            'libelle' => 'Extrait de naissance du demandeur',
            'concerne' => self::CONCERNE_HEBERGE,
            'obligatoire' => true,
        ],
        'justif_logement' => [
            'libelle' => 'Justificatif du logement (acte, bail, facture)',
            'concerne' => self::CONCERNE_LOGEMENT,
            'obligatoire' => true,
        ],
        'attestation_hebergement' => [
            'libelle' => "Attestation d'hébergement signée",
            'concerne' => self::CONCERNE_HEBERGEUR,
            'obligatoire' => true,
        ],
    ];

    /** Codes des documents à scanner lors de la création de la demande. */
    public const DOCUMENTS_A_SCANNER = ['cni_heberge', 'cni_hebergeur', 'acte_naissance', 'justif_logement'];

    protected $table = 'type_pieces';

    protected $fillable = ['code', 'libelle', 'concerne', 'obligatoire', 'est_actif'];

    protected $casts = ['obligatoire' => 'boolean', 'est_actif' => 'boolean'];

    /** Retrouve (ou crée) un type de pièce à partir de son code. */
    public static function pourCode(string $code): self
    {
        if (! isset(self::DEFINITIONS[$code])) {
            throw new \InvalidArgumentException("Type de pièce inconnu : {$code}");
        }

        return static::firstOrCreate(
            ['code' => $code],
            self::DEFINITIONS[$code] + ['est_actif' => true],
        );
    }

    /** Liste des documents à scanner, prête pour le formulaire citoyen. */
    public static function documentsDemande(): array
    {
        return collect(self::DOCUMENTS_A_SCANNER)
            ->map(fn (string $code) => ['code' => $code] + self::DEFINITIONS[$code])
            ->values()
            ->all();
    }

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
