<?php

namespace App\Http\Requests;

use App\Models\TypePiece;
use Illuminate\Foundation\Http\FormRequest;

class StoreDemandeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->aRole('citoyen');
    }

    public function rules(): array
    {
        // Chaque document exigé est scanné séparément (PDF, JPG ou PNG).
        $documents = [];

        foreach (TypePiece::DOCUMENTS_A_SCANNER as $code) {
            $documents["pieces.{$code}"] = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
        }

        return array_merge($documents, [
            'commune' => ['required', 'string', 'max:120'],
            'wilaya' => ['required', 'string', 'max:100'],
            'adresse_residence' => ['required', 'string', 'max:255'],
            'date_debut_hebergement' => ['required', 'date', 'before_or_equal:today'],
            'observations' => ['nullable', 'string', 'max:2000'],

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
        ], StoreAttestationRequest::regles());
    }

    public function messages(): array
    {
        return array_merge([
            'pieces.*.required' => 'Chaque pièce justificative doit être scannée.',
            'pieces.*.file' => 'La pièce justificative n’a pas pu être envoyée.',
            'pieces.*.mimes' => 'Les pièces justificatives doivent être au format PDF, JPG ou PNG.',
            'pieces.*.max' => 'Chaque pièce justificative ne doit pas dépasser 5 Mo.',
        ], StoreAttestationRequest::messagesAttestation());
    }

    public function attributes(): array
    {
        return array_merge([
            'pieces.cni_heberge' => 'carte nationale d’identité du demandeur (hébergé)',
            'pieces.cni_hebergeur' => 'carte nationale d’identité de l’hébergeur',
            'pieces.acte_naissance' => 'extrait de naissance du demandeur',
            'pieces.justif_logement' => 'justificatif du logement',
        ], StoreAttestationRequest::attributsAttestation());
    }
}
