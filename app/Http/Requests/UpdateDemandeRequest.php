<?php

namespace App\Http\Requests;

class UpdateDemandeRequest extends StoreDemandeRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('demande'));
    }

    /**
     * Les pièces justificatives et l'attestation sont gérées depuis la page de
     * détail de la demande, pas depuis le formulaire de modification.
     */
    public function rules(): array
    {
        $rules = parent::rules();

        foreach (array_keys($rules) as $champ) {
            if (str_starts_with($champ, 'pieces.') || in_array($champ, StoreAttestationRequest::CHAMPS, true)) {
                unset($rules[$champ]);
            }
        }

        return $rules;
    }
}
