<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Commune extends Model
{
    protected $fillable = ['code', 'nom_fr', 'nom_ar', 'wilaya', 'daira'];

    /**
     * Retrouve une commune par son nom et sa wilaya, ou la crée si elle
     * n'existe pas encore. La comparaison ignore la casse, les accents et
     * les espaces superflus : «  oran » correspond à « Oran ».
     */
    public static function resoudre(string $nom, string $wilaya): self
    {
        $nom = self::nettoyer($nom);
        $wilaya = self::nettoyer($wilaya);

        $existante = static::query()
            ->get(['id', 'code', 'nom_fr', 'wilaya'])
            ->first(fn (self $commune) => self::cle($commune->nom_fr) === self::cle($nom)
                && self::cle($commune->wilaya) === self::cle($wilaya));

        if ($existante) {
            return $existante;
        }

        // Code provisoire unique, remplacé par un code stable une fois l'id connu.
        $commune = static::create([
            'code' => 'TMP-'.bin2hex(random_bytes(3)),
            'nom_fr' => $nom,
            'wilaya' => $wilaya,
        ]);

        $commune->update(['code' => sprintf('MAN-%06d', $commune->id)]);

        return $commune;
    }

    private static function nettoyer(string $valeur): string
    {
        return trim(preg_replace('/\s+/u', ' ', $valeur) ?? $valeur);
    }

    private static function cle(string $valeur): string
    {
        return mb_strtoupper(Str::ascii(self::nettoyer($valeur)));
    }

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
