<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class UserPolicy
{
    /**
     * Autorise la liste des utilisateurs aux administrateurs.
     */
    public function viewAny(User $user): bool
    {
        return $user->aRole(Role::ADMIN);
    }

    /**
     * Autorise l'affichage d'un utilisateur.
     */
    public function view(User $user, User $model): bool
    {
        return $user->aRole(Role::ADMIN) || $user->id === $model->id;
    }

    /**
     * Autorise la création d'un utilisateur.
     */
    public function create(User $user): bool
    {
        return $user->aRole(Role::ADMIN);
    }

    /**
     * Autorise la modification d'un utilisateur.
     */
    public function update(User $user, User $model): bool
    {
        return $user->aRole(Role::ADMIN);
    }

    /**
     * Autorise la suppression d'un utilisateur (jamais soi-même).
     */
    public function delete(User $user, User $model): bool
    {
        return $user->aRole(Role::ADMIN) && $user->id !== $model->id;
    }
}
