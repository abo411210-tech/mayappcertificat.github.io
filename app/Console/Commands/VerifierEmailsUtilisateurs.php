<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Valide l'adresse e-mail de comptes existants.
 *
 * Tant que l'envoi d'e-mails (SMTP) n'est pas configuré, les comptes créés
 * avant la mise en place du SMTP restent « non vérifiés » et ne peuvent pas
 * se connecter. Cette commande permet de les débloquer, au choix :
 *   php artisan utilisateurs:verifier-emails --tous
 *   php artisan utilisateurs:verifier-emails --role=agent_accueil
 *   php artisan utilisateurs:verifier-emails --email=agent@commune.dz
 *   php artisan utilisateurs:verifier-emails --tous --simulation
 */
class VerifierEmailsUtilisateurs extends Command
{
    protected $signature = 'utilisateurs:verifier-emails
                            {--tous : Valider tous les comptes non vérifiés}
                            {--email=* : Adresse(s) e-mail à valider}
                            {--role= : Valider les comptes non vérifiés de ce rôle}
                            {--simulation : Afficher la liste sans rien modifier}';

    protected $description = "Valide l'adresse e-mail des comptes (rattrapage quand l'envoi d'e-mails n'est pas configuré)";

    public function handle(): int
    {
        $requete = User::query()
            ->with('role:id,nom')
            ->whereNull('email_verified_at');

        $emails = (array) $this->option('email');

        if ($emails !== []) {
            $requete->whereIn('email', $emails);
        } elseif ($nomRole = $this->option('role')) {
            $roleId = Role::query()->where('nom', $nomRole)->value('id');

            if (! $roleId) {
                $this->error("Rôle inconnu : {$nomRole}. Rôles disponibles : ".implode(', ', array_keys(Role::LIBELLES)));

                return self::FAILURE;
            }

            $requete->where('role_id', $roleId);
        } elseif (! $this->option('tous')) {
            $this->warn('Aucune sélection : précisez --tous, --email=... ou --role=...');
            $this->line('Comptes non vérifiés : '.User::query()->whereNull('email_verified_at')->count());

            return self::INVALID;
        }

        $utilisateurs = $requete->orderBy('nom')->get();

        if ($utilisateurs->isEmpty()) {
            $this->info('Aucun compte non vérifié ne correspond à la sélection.');

            return self::SUCCESS;
        }

        $this->table(
            ['Nom', 'E-mail', 'Rôle'],
            $utilisateurs->map(fn (User $utilisateur) => [
                trim($utilisateur->prenom.' '.$utilisateur->nom),
                $utilisateur->email,
                $utilisateur->role?->nom ?? '—',
            ])->all(),
        );

        if ($this->option('simulation')) {
            $this->warn('Simulation : aucune modification effectuée.');

            return self::SUCCESS;
        }

        $maintenant = now();

        foreach ($utilisateurs as $utilisateur) {
            $utilisateur->forceFill(['email_verified_at' => $maintenant])->save();
        }

        $this->info($utilisateurs->count().' adresse(s) e-mail validée(s).');

        return self::SUCCESS;
    }
}
