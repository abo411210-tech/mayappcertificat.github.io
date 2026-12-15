<?php

namespace App\Http\Controllers\Citoyen;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttestationRequest;
use App\Models\Demande;
use App\Services\AttestationService;
use App\Services\AuditService;

class AttestationController extends Controller
{
    /**
     * Enregistre le formulaire d'attestation rempli par l'hébergé, recueille
     * les signatures électroniques des deux parties et génère le PDF signé.
     */
    public function store(
        StoreAttestationRequest $request,
        Demande $demande,
        AttestationService $attestations,
    ) {
        $attestation = $attestations->enregistrer($demande, $request->validated());

        AuditService::log('attestation.generee', $attestation);

        return back()->with('success', 'Attestation d’hébergement signée par les deux parties et jointe au dossier.');
    }
}
