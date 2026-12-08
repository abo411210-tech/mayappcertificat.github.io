<?php

namespace App\Services;

use App\Models\Demande;
use App\Models\PieceJointe;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PieceService
{
    public function stocker(Demande $demande, int $typePieceId, UploadedFile $fichier): PieceJointe
    {
        // Disque privé (storage/app/private) — jamais accessible publiquement.
        $chemin = $fichier->storeAs(
            "demandes/{$demande->id}",
            bin2hex(random_bytes(16)).'.'.$fichier->extension(),
            'local'
        );

        // Remplace une ancienne pièce du même type (non conforme / en attente)
        $demande->piecesJointes()->where('type_piece_id', $typePieceId)->get()->each(function (PieceJointe $p) {
            \Storage::disk('local')->delete($p->chemin);
            $p->delete();
        });

        return $demande->piecesJointes()->create([
            'type_piece_id' => $typePieceId,
            'nom_original' => $fichier->getClientOriginalName(),
            'chemin' => $chemin,
            'mime' => $fichier->getMimeType(),
            'taille' => $fichier->getSize(),
            'hash_sha256' => hash_file('sha256', $fichier->getRealPath()),
        ]);
    }

    /**
     * Enregistre un document généré par l'application (ex. attestation PDF)
     * et remplace l'éventuelle pièce précédente du même type.
     */
    public function stockerContenu(
        Demande $demande,
        int $typePieceId,
        string $contenu,
        string $nomOriginal,
        string $extension = 'pdf',
        string $mime = 'application/pdf',
    ): PieceJointe {
        $chemin = "demandes/{$demande->id}/".bin2hex(random_bytes(16)).'.'.$extension;

        Storage::disk('local')->put($chemin, $contenu);

        $demande->piecesJointes()->where('type_piece_id', $typePieceId)->get()->each(function (PieceJointe $p) {
            Storage::disk('local')->delete($p->chemin);
            $p->delete();
        });

        return $demande->piecesJointes()->create([
            'type_piece_id' => $typePieceId,
            'nom_original' => $nomOriginal,
            'chemin' => $chemin,
            'mime' => $mime,
            'taille' => strlen($contenu),
            'hash_sha256' => hash('sha256', $contenu),
        ]);
    }
}
