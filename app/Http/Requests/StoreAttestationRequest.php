<?php

namespace App\Http\Requests;

use App\Services\SignatureService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class StoreAttestationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('demande'));
    }

    public function rules(): array
    {
        return [
            'signataire_nom' => ['required', 'string', 'max:150'],
            'signataire_heberge_nom' => ['required', 'string', 'max:150'],
            'signature_hebergeur' => ['required', 'string', 'max:2100000'],
            'signature_heberge' => ['required', 'string', 'max:2100000'],
            'lieu_signature' => ['required', 'string', 'max:150'],
            'date_signature' => ['required', 'date', 'before_or_equal:today'],
            'lien_parente' => ['nullable', 'string', 'max:100'],
            'consentement_hebergeur' => ['accepted'],
            'consentement_heberge' => ['accepted'],
        ];
    }

    /**
     * Vérifie que les deux signatures sont bien des images PNG dessinées.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $signatures = app(SignatureService::class);

            foreach (['signature_hebergeur', 'signature_heberge'] as $champ) {
                $valeur = $this->input($champ);

                if (! is_string($valeur) || $valeur === '') {
                    continue;
                }

                try {
                    $signatures->decoder($valeur, $champ);
                } catch (ValidationException $exception) {
                    foreach ($exception->errors() as $cle => $messages) {
                        foreach ($messages as $message) {
                            $validator->errors()->add($cle, $message);
                        }
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'signature_hebergeur.required' => 'L’hébergeur doit signer l’attestation en ligne.',
            'signature_heberge.required' => 'L’hébergé doit signer l’attestation en ligne.',
            'consentement_hebergeur.accepted' => 'L’hébergeur doit certifier l’exactitude des informations.',
            'consentement_heberge.accepted' => 'L’hébergé doit certifier l’exactitude des informations.',
        ];
    }

    public function attributes(): array
    {
        return [
            'signataire_nom' => 'nom et prénom du signataire (hébergeur)',
            'signataire_heberge_nom' => 'nom et prénom du signataire (hébergé)',
            'signature_hebergeur' => 'signature de l’hébergeur',
            'signature_heberge' => 'signature de l’hébergé',
            'lieu_signature' => 'lieu de signature',
            'date_signature' => 'date de signature',
            'lien_parente' => 'lien de parenté',
            'consentement_hebergeur' => 'certification de l’hébergeur',
            'consentement_heberge' => 'certification de l’hébergé',
        ];
    }
}
