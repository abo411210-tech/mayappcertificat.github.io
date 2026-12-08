<?php

namespace App\Actions\Fortify;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'nom' => ['required_without:name', 'nullable', 'string', 'max:100'],
            'prenom' => ['nullable', 'string', 'max:100'],
            'name' => ['required_without:nom', 'nullable', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class),
            ],
            'password' => $this->passwordRules(),
        ])->validate();

        $nom = $input['nom'] ?? null;
        $prenom = $input['prenom'] ?? null;

        if (! $nom && ! empty($input['name'])) {
            $parts = explode(' ', trim($input['name']), 2);
            $prenom = $parts[0];
            $nom = $parts[1] ?? $parts[0];
        }

        $citoyenRoleId = Role::query()->firstOrCreate(
            ['nom' => Role::CITOYEN],
            ['description' => 'Demandeur (espace citoyen)'],
        )->id;

        return User::create([
            'role_id' => $citoyenRoleId,
            'nom' => $nom ?: 'Citoyen',
            'prenom' => $prenom ?: '',
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'est_actif' => true,
        ]);
    }
}
