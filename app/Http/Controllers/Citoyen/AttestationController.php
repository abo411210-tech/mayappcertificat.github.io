<?php

namespace App\Http\Controllers\Citoyen;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttestationRequest;
use App\Models\Attestation;
use App\Models\Demande;
use App\Models\TypePiece;
use App\Services\AuditService;
use App\Services\PieceService;
use App\Services\SignatureService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AttestationController extends Controller
{
    /**
     * Enregistre le formulaire d'attestation rempli par l'hébergé, recueille
     * les signatures électroniques des deux parties et génère le PDF signé.
     */
    public function store(
        StoreAttestationRequest $request,
        Demande $demande,
        PieceService $pieces,
        SignatureService $signatures,
    ) {
        $data = $request->validated();
        $demande->loadMissing(['demandeur', 'hebergeur', 'commune']);

        $type = TypePiece::where('code', 'attestation_hebergement')->firstOrFail();

        $binaires = [
            'hebergeur' => $signatures->decoder($data['signature_hebergeur'], 'signature_hebergeur'),
            'heberge' => $signatures->decoder($data['signature_heberge'], 'signature_heberge'),
        ];

        DB::transaction(function () use ($demande, $pieces, $type, $data, $binaires, &$attestation) {
            // Verrouille la demande : deux enregistrements simultanés ne doivent pas
            // créer deux pièces d'attestation.
            Demande::whereKey($demande->id)->lockForUpdate()->first();

            $attestation = $demande->attestation()->updateOrCreate(
                ['demande_id' => $demande->id],
                [
                    'signataire_nom' => $data['signataire_nom'],
                    'signataire_heberge_nom' => $data['signataire_heberge_nom'],
                    'lieu_signature' => $data['lieu_signature'],
                    'date_signature' => $data['date_signature'],
                    'lien_parente' => $data['lien_parente'] ?? null,
                ],
            );

            $cheminHebergeur = "attestations/{$demande->id}/signature-hebergeur.png";
            $cheminHeberge = "attestations/{$demande->id}/signature-heberge.png";
            Storage::disk('local')->put($cheminHebergeur, $binaires['hebergeur']);
            Storage::disk('local')->put($cheminHeberge, $binaires['heberge']);

            $attestation->update([
                'signature_hebergeur_path' => $cheminHebergeur,
                'signature_heberge_path' => $cheminHeberge,
                'signe_hebergeur_at' => now(),
                'signe_heberge_at' => now(),
            ]);

            $contenu = Pdf::loadView('attestations.pdf', [
                'demande' => $demande,
                'attestation' => $attestation->fresh(),
                'signatureHebergeur' => base64_encode($binaires['hebergeur']),
                'signatureHeberge' => base64_encode($binaires['heberge']),
            ])->setPaper('a4')->output();

            $piece = $pieces->stockerContenu(
                $demande,
                $type->id,
                $contenu,
                'attestation-hebergement-'.$demande->reference.'.pdf',
            );

            $attestation->update(['piece_jointe_id' => $piece->id]);
        });

        AuditService::log('attestation.generee', $attestation);

        return back()->with('success', 'Attestation d’hébergement signée par les deux parties et jointe au dossier.');
    }
}
