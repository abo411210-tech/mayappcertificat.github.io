<?php

namespace App\Http\Controllers;

use App\Models\Certificat;
use Inertia\Inertia;

class VerificationController extends Controller
{
    /** Page publique ouverte par le scan du QR code. Données minimales exposées. */
    public function show(string $code)
    {
        $certificat = Certificat::with('demande.demandeur:id,nom,prenom', 'demande.commune:id,nom_fr')
            ->where('code_verification', $code)->first();

        $statut = $certificat ? $certificat->statut() : 'introuvable';

        return Inertia::render('Public/Verification', [
            'valide' => $statut === 'valide',
            'statut' => $statut,
            'certificat' => $certificat ? [
                'numero' => $certificat->numero,
                'date_emission' => $certificat->date_emission->toDateString(),
                'date_expiration' => $certificat->date_expiration?->toDateString(),
                'date_revocation' => $certificat->revoque_at?->toDateString(),
                'titulaire' => $certificat->demande->demandeur->nomComplet(),
                'commune' => $certificat->demande->commune->nom_fr,
            ] : null,
        ]);
    }
}
