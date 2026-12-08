<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifierPieceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->aRole('agent_accueil', 'chef_service');
    }

    public function rules(): array
    {
        return [
            'statut_verification' => ['required', 'in:conforme,non_conforme'],
            'motif_non_conformite' => ['required_if:statut_verification,non_conforme', 'nullable', 'string', 'max:1000'],
        ];
    }
}
