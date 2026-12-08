<?php

namespace App\Models;

use App\Enums\StatutDemande;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Demande extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'reference', 'user_id', 'commune_id', 'agent_id', 'statut',
        'adresse_residence', 'date_debut_hebergement', 'observations',
        'soumise_at', 'traitee_at',
    ];

    protected $casts = [
        'statut' => StatutDemande::class,
        'date_debut_hebergement' => 'date',
        'soumise_at' => 'datetime',
        'traitee_at' => 'datetime',
    ];

    /* ---------- Relations ---------- */

    public function demandeur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    public function commune(): BelongsTo
    {
        return $this->belongsTo(Commune::class);
    }

    public function hebergeur(): HasOne
    {
        return $this->hasOne(Hebergeur::class);
    }

    public function piecesJointes(): HasMany
    {
        return $this->hasMany(PieceJointe::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(Decision::class)->latest('created_at');
    }

    /** Dernière décision rendue (validation ou rejet). */
    public function derniereDecision(): HasOne
    {
        return $this->hasOne(Decision::class)->latestOfMany('created_at');
    }

    /** Chronologie du dossier : du plus ancien au plus récent. */
    public function historique(): HasMany
    {
        return $this->hasMany(HistoriqueStatut::class)->oldest('created_at');
    }

    public function attestation(): HasOne
    {
        return $this->hasOne(Attestation::class);
    }

    public function certificat(): HasOne
    {
        return $this->hasOne(Certificat::class);
    }

    public function archive(): HasOne
    {
        return $this->hasOne(Archive::class);
    }

    /* ---------- Scopes ---------- */

    /** Demandes en cours de traitement (déposées mais pas encore décidées). */
    public function scopeEnAttente(Builder $query): Builder
    {
        return $query->whereIn('statut', [
            StatutDemande::Soumise,
            StatutDemande::EnVerification,
        ]);
    }

    /** Demandes validées, y compris celles dont le certificat a été délivré. */
    public function scopeValidees(Builder $query): Builder
    {
        return $query->whereIn('statut', [
            StatutDemande::Validee,
            StatutDemande::Delivree,
        ]);
    }

    public function scopeRejetees(Builder $query): Builder
    {
        return $query->where('statut', StatutDemande::Rejetee);
    }

    public function scopeDelivrees(Builder $query): Builder
    {
        return $query->where('statut', StatutDemande::Delivree);
    }

    public function scopeArchivees(Builder $query): Builder
    {
        return $query->where('statut', StatutDemande::Archivee);
    }

    /**
     * Limite les demandes à celles que l'utilisateur peut consulter :
     * le citoyen voit les siennes, les agents celles de leur commune,
     * l'administrateur voit tout.
     */
    public function scopeVisiblePour(Builder $query, User $user): Builder
    {
        if ($user->aRole(Role::ADMIN)) {
            return $query;
        }

        if ($user->aRole(Role::CITOYEN)) {
            return $query->where('user_id', $user->id);
        }

        return $query->where('commune_id', $user->commune_id);
    }

    /* ---------- État ---------- */

    public function estModifiable(): bool
    {
        return $this->statut === StatutDemande::Brouillon;
    }

    public function estEnAttente(): bool
    {
        return in_array($this->statut, [StatutDemande::Soumise, StatutDemande::EnVerification], true);
    }

    public function estValidee(): bool
    {
        return in_array($this->statut, [StatutDemande::Validee, StatutDemande::Delivree], true);
    }

    public function estRejetee(): bool
    {
        return $this->statut === StatutDemande::Rejetee;
    }

    public function estDelivree(): bool
    {
        return $this->statut === StatutDemande::Delivree;
    }

    public function estArchivee(): bool
    {
        return $this->statut === StatutDemande::Archivee;
    }

    /** Toutes les pièces obligatoires ont-elles été fournies ? */
    public function piecesObligatoiresManquantes(): Collection
    {
        $fournies = $this->piecesJointes()->pluck('type_piece_id');

        return TypePiece::actifs()
            ->where('obligatoire', true)
            ->whereNotIn('id', $fournies)
            ->pluck('libelle');
    }
}
