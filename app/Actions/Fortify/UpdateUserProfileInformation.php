<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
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
                Rule::unique('users')->ignore($user->id),
            ],
        ])->validateWithBag('updateProfileInformation');

        [$nom, $prenom] = $this->normaliserNom($input);

        if ($input['email'] !== $user->email &&
            $user instanceof MustVerifyEmail) {
            $this->updateVerifiedUser($user, $input, $nom, $prenom);
        } else {
            $user->forceFill([
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => $input['email'],
            ])->save();
        }
    }

    /**
     * Accepte l'ancien champ « name » et le découpe en prénom + nom.
     *
     * @param  array<string, string>  $input
     * @return array{0: string, 1: string}
     */
    private function normaliserNom(array $input): array
    {
        $nom = $input['nom'] ?? null;
        $prenom = $input['prenom'] ?? null;

        if (! $nom && ! empty($input['name'])) {
            $parts = explode(' ', trim($input['name']), 2);
            $prenom = $parts[0];
            $nom = $parts[1] ?? $parts[0];
        }

        return [$nom ?: 'Utilisateur', $prenom ?: ''];
    }

    /**
     * Update the given verified user's profile information.
     *
     * @param  array<string, string>  $input
     */
    protected function updateVerifiedUser(User $user, array $input, string $nom, string $prenom): void
    {
        $user->forceFill([
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $input['email'],
            'email_verified_at' => null,
        ])->save();

        $user->sendEmailVerificationNotification();
    }
}
