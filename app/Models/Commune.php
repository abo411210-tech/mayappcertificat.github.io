<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Commune extends Model
{
    protected $fillable = ['code', 'nom_fr', 'nom_ar', 'wilaya', 'daira'];

    /* ---------- Relations ---------- */

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Agents rattachés à la commune (hors citoyens). */
    public function agents(): HasMany
    {
        return $this->hasMany(User::class)
            ->whereHas('role', fn (Builder $q) => $q->whereIn('nom', [
                Role::AGENT_ACCUEIL,
                Role::CHEF_SERVICE,
                Role::SIGNATAIRE,
                Role::ADMIN,
            ]));
    }

    public function demandes(): HasMany
    {
        return $this->hasMany(Demande::class);
    }

    /* ---------- Scopes ---------- */

    public function scopeRecherche(Builder $query, ?string $terme): Builder
    {
        if (blank($terme)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($terme) {
            $q->where('nom_fr', 'like', "%{$terme}%")
                ->orWhere('nom_ar', 'like', "%{$terme}%")
                ->orWhere('wilaya', 'like', "%{$terme}%")
                ->orWhere('daira', 'like', "%{$terme}%")
                ->orWhere('code', 'like', "%{$terme}%");
        });
    }

    /* ---------- Affichage ---------- */

    public function getNomCompletAttribute(): string
    {
        return $this->nom_ar
            ? "{$this->nom_fr} ({$this->nom_ar})"
            : $this->nom_fr;
    }
}
