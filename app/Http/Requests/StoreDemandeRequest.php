<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDemandeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->aRole('citoyen');
    }

    public function rules(): array
    {
        return [
            'commune' => ['required', 'string', 'max:120'],
            'wilaya' => ['required', 'string', 'max:100'],
            'adresse_residence' => ['required', 'string', 'max:255'],
            'date_debut_hebergement' => ['required', 'date', 'before_or_equal:today'],
            'observations' => ['nullable', 'string', 'max:2000'],

            // Scan obligatoire des pièces justificatives, fourni par l'hébergé.
            'piece_scannee' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],

            'hebergeur.nom' => ['required', 'string', 'max:100'],
            'hebergeur.prenom' => ['required', 'string', 'max:100'],
            'hebergeur.date_naissance' => ['nullable', 'date', 'before:today'],
            'hebergeur.lieu_naissance' => ['nullable', 'string', 'max:150'],
            'hebergeur.nin' => ['nullable', 'digits_between:15,18'],
            'hebergeur.num_piece_identite' => ['required', 'string', 'max:30'],
            'hebergeur.date_delivrance_piece' => ['nullable', 'date', 'before_or_equal:today'],
            'hebergeur.autorite_delivrance' => ['nullable', 'string', 'max:120'],
            'hebergeur.adresse' => ['required', 'string', 'max:255'],
            'hebergeur.telephone' => ['nullable', 'regex:/^(\+213|0)[5-7][0-9]{8}$/'],
            'hebergeur.lien_parente' => ['nullable', 'string', 'max:80'],
        ];
    }
}
