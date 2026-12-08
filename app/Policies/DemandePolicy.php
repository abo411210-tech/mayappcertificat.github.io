<?php

namespace App\Policies;

use App\Models\Demande;
use App\Models\Role;
use App\Models\User;

class DemandePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->est_actif;
    }

    public function view(User $user, Demande $demande): bool
    {
        if ($user->aRole('citoyen')) {
            return $demande->user_id === $user->id;
        }

        // Agents : uniquement leur commune ; admin : tout
        return $user->aRole('admin')
            || ($user->estAgent() && $user->commune_id === $demande->commune_id);
    }

    public function update(User $user, Demande $demande): bool
    {
        return $user->aRole('citoyen') && $demande->user_id === $user->id && $demande->estModifiable();
    }

    public function delete(User $user, Demande $demande): bool
    {
        return $this->update($user, $demande);
    }

    public function traiter(User $user, Demande $demande): bool
    {
        // L'administrateur peut consulter un dossier, mais les actions métier
        // (prise en charge, vérification, décision, délivrance) restent
        // réservées aux rôles concernés par des contrôles supplémentaires.
        return $user->aRole(Role::ADMIN)
            || ($user->estAgent() && $user->commune_id === $demande->commune_id);
    }
}
