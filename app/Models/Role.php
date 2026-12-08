<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    public const CITOYEN = 'citoyen';

    public const AGENT_ACCUEIL = 'agent_accueil';

    public const CHEF_SERVICE = 'chef_service';

    public const SIGNATAIRE = 'signataire';

    public const ADMIN = 'admin';

    /** Libellés français affichés dans l'interface. */
    public const LIBELLES = [
        self::CITOYEN => 'Citoyen',
        self::AGENT_ACCUEIL => "Agent d'accueil",
        self::CHEF_SERVICE => 'Chef de service',
        self::SIGNATAIRE => 'Signataire',
        self::ADMIN => 'Administrateur',
    ];

    protected $fillable = ['nom', 'description'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function libelle(): string
    {
        return self::LIBELLES[$this->nom] ?? ucfirst(str_replace('_', ' ', (string) $this->nom));
    }

    public function getLibelleAttribute(): string
    {
        return $this->libelle();
    }
}
