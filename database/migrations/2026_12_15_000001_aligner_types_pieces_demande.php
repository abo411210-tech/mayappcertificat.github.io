<?php

use App\Models\TypePiece;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Remplace l'ancien scan unique « pieces_scannees » par les documents
     * détaillés exigés dans le formulaire de demande : CNI de l'hébergé et de
     * l'hébergeur, extrait de naissance, justificatif du logement et
     * attestation d'hébergement signée en ligne.
     */
    public function up(): void
    {
        foreach (TypePiece::DEFINITIONS as $code => $definition) {
            TypePiece::updateOrCreate(
                ['code' => $code],
                $definition + ['est_actif' => true],
            );
        }

        // L'ancien type n'est plus demandé : il reste en base pour les pièces
        // déjà déposées mais ne bloque plus la soumission.
        TypePiece::where('code', 'pieces_scannees')->update([
            'obligatoire' => false,
            'est_actif' => false,
        ]);
    }

    public function down(): void
    {
        TypePiece::where('code', 'pieces_scannees')->update([
            'obligatoire' => true,
            'est_actif' => true,
        ]);
    }
};
