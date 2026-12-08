<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, SoftDeletes, TwoFactorAuthenticatable;

    protected $fillable = [
        'role_id', 'commune_id', 'nom', 'prenom', 'date_naissance', 'lieu_naissance',
        'sexe', 'nin', 'email', 'telephone', 'password', 'est_actif', 'signature_path',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'date_naissance' => 'date',
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'derniere_connexion_at' => 'datetime',
            'est_actif' => 'boolean',
            'password' => 'hashed',
        ];
    }

    /* ---------- Relations ---------- */

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function commune(): BelongsTo
    {
        return $this->belongsTo(Commune::class);
    }

    /** Demandes déposées par l'utilisateur (citoyen). */
    public function demandes(): HasMany
    {
        return $this->hasMany(Demande::class);
    }

    /** Demandes prises en charge ou traitées par cet agent. */
    public function demandesTraitees(): HasMany
    {
        return $this->hasMany(Demande::class, 'agent_id');
    }

    /** Décisions rendues par cet agent. */
    public function decisions(): HasMany
    {
        return $this->hasMany(Decision::class, 'agent_id');
    }

    /** Pièces contrôlées par cet agent. */
    public function piecesVerifiees(): HasMany
    {
        return $this->hasMany(PieceJointe::class, 'verifie_par');
    }

    /** Certificats émis par ce signataire. */
    public function certificatsEmis(): HasMany
    {
        return $this->hasMany(Certificat::class, 'emis_par');
    }

    /** Entrées d'historique dont l'utilisateur est l'auteur. */
    public function historiqueStatuts(): HasMany
    {
        return $this->hasMany(HistoriqueStatut::class, 'user_id');
    }

    public function journalAudit(): HasMany
    {
        return $this->hasMany(JournalAudit::class);
    }

    /* ---------- Scopes ---------- */

    public function scopeActifs(Builder $query): Builder
    {
        return $query->where('est_actif', true);
    }

    public function scopeAyantRole(Builder $query, string ...$roles): Builder
    {
        return $query->whereHas('role', fn (Builder $q) => $q->whereIn('nom', $roles));
    }

    /* ---------- Rôles ---------- */

    public function aRole(string ...$roles): bool
    {
        return in_array($this->role?->nom, $roles, true);
    }

    public function estAgent(): bool
    {
        return $this->aRole(Role::AGENT_ACCUEIL, Role::CHEF_SERVICE, Role::SIGNATAIRE);
    }

    public function estAdmin(): bool
    {
        return $this->aRole(Role::ADMIN);
    }

    public function estCitoyen(): bool
    {
        return $this->aRole(Role::CITOYEN);
    }

    public function estSignataire(): bool
    {
        return $this->aRole(Role::SIGNATAIRE);
    }

    /* ---------- Identité ---------- */

    public function nomComplet(): string
    {
        return trim($this->prenom.' '.$this->nom);
    }

    public function getNomCompletAttribute(): string
    {
        return $this->nomComplet();
    }

    public function initiales(): string
    {
        $prenom = mb_substr((string) $this->prenom, 0, 1);
        $nom = mb_substr((string) $this->nom, 0, 1);

        return mb_strtoupper($prenom.$nom) ?: '?';
    }
}
