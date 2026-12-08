<?php

namespace App\Services;

use App\Enums\StatutDemande;
use App\Models\Archive;
use App\Models\Demande;
use Illuminate\Support\Facades\Storage;

class ArchiveService
{
    public function __construct(private DemandeWorkflowService $workflow) {}

    public function archiver(Demande $demande, int $conservationAns = 10): Archive
    {
        $demande->load(['demandeur', 'hebergeur', 'piecesJointes.typePiece', 'decisions', 'historique', 'certificat', 'attestation']);

        $chemin = "archives/{$demande->id}/dossier.json";
        $contenu = $demande->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        Storage::disk('local')->put($chemin, $contenu);

        $archive = Archive::create([
            'demande_id' => $demande->id,
            'chemin_archive' => $chemin,
            'hash_sha256' => hash('sha256', $contenu),
            'purge_prevue_le' => now()->addYears($conservationAns)->toDateString(),
        ]);

        $this->workflow->transition($demande, StatutDemande::Archivee, $demande->agent ?? $demande->demandeur, 'Archivage automatique');

        return $archive;
    }
}
