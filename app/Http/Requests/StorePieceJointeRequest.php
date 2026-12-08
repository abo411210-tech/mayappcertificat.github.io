<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePieceJointeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('demande'));
    }

    public function rules(): array
    {
        return [
            // L'attestation d'hébergement passe par son formulaire dédié, pas par un envoi de fichier.
            'type_piece_id' => [
                'required',
                Rule::exists('type_pieces', 'id')->where(fn ($query) => $query->where('code', '!=', 'attestation_hebergement')),
            ],
            'fichier' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'type_piece_id.exists' => 'Ce type de pièce doit être renseigné via son formulaire dédié.',
        ];
    }
}
