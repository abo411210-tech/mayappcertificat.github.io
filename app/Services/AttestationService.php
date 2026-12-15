<?php

namespace App\Services;

use App\Models\Attestation;
use App\Models\Demande;
use App\Models\TypePiece;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Enregistre le formulaire d'attestation d'hébergement, recueille les
 * signatures électroniques des deux parties et génère le PDF signé joint
 * au dossier.
 */
class AttestationService
{
    public function __construct(
        private PieceService $pieces,
        private SignatureService $signatures,
    ) {}

    public function enregistrer(Demande $demande, array $data): Attestation
    {
        $demande->loadMissing(['demandeur', 'hebergeur', 'commune']);

        $type = TypePiece::pourCode('attestation_hebergement');

        $binaires = [
            'hebergeur' => $this->signatures->decoder($data['signature_hebergeur'], 'signature_hebergeur'),
            'heberge' => $this->signatures->decoder($data['signature_heberge'], 'signature_heberge'),
        ];

        return DB::transaction(function () use ($demande, $type, $data, $binaires) {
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

            $piece = $this->pieces->stockerContenu(
                $demande,
                $type->id,
                $contenu,
                'attestation-hebergement-'.$demande->reference.'.pdf',
            );

            $attestation->update(['piece_jointe_id' => $piece->id]);

            return $attestation;
        });
    }
}
