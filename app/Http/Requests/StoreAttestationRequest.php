<?php

namespace App\Http\Requests;

use App\Rules\SignatureElectronique;
use Illuminate\Foundation\Http\FormRequest;

class StoreAttestationRequest extends FormRequest
{
    /** Champs du formulaire d'attestation, partagés avec la création de demande. */
    public const CHAMPS = [
        'signataire_nom',
        'signataire_heberge_nom',
        'signature_hebergeur',
        'signature_heberge',
        'lieu_signature',
        'date_signature',
        'lien_parente',
        'consentement_hebergeur',
        'consentement_heberge',
    ];

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('demande'));
    }

    /** Règles réutilisées à la création d'une demande (formulaire intégré). */
    public static function regles(): array
    {
        return [
            'signataire_nom' => ['required', 'string', 'max:150'],
            'signataire_heberge_nom' => ['required', 'string', 'max:150'],
            'signature_hebergeur' => ['required', 'string', 'max:2100000', new SignatureElectronique],
            'signature_heberge' => ['required', 'string', 'max:2100000', new SignatureElectronique],
            'lieu_signature' => ['required', 'string', 'max:150'],
            'date_signature' => ['required', 'date', 'before_or_equal:today'],
            'lien_parente' => ['nullable', 'string', 'max:100'],
            'consentement_hebergeur' => ['accepted'],
            'consentement_heberge' => ['accepted'],
        ];
    }

    public function rules(): array
    {
        return self::regles();
    }

    public static function messagesAttestation(): array
    {
        return [
            'signature_hebergeur.required' => 'L’hébergeur doit signer l’attestation en ligne.',
            'signature_heberge.required' => 'L’hébergé doit signer l’attestation en ligne.',
            'consentement_hebergeur.accepted' => 'L’hébergeur doit certifier l’exactitude des informations.',
            'consentement_heberge.accepted' => 'L’hébergé doit certifier l’exactitude des informations.',
        ];
    }

    public static function attributsAttestation(): array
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

    public function messages(): array
    {
        return self::messagesAttestation();
    }

    public function attributes(): array
    {
        return self::attributsAttestation();
    }
}
