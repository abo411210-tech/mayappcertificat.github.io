<?php

namespace App\Http\Requests;

class UpdateDemandeRequest extends StoreDemandeRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('demande'));
    }

    /**
     * Le scan obligatoire n'est demandé qu'à la création : lors d'une
     * modification, les pièces sont gérées depuis la page de détail.
     */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['piece_scannee']);

        return $rules;
    }
}
