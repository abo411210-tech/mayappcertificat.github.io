<?php

use App\Models\TypePiece;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Type de pièce dédié au scan obligatoire fourni par l'hébergé
     * lors de la création de la demande.
     */
    public function up(): void
    {
        TypePiece::updateOrCreate(
            ['code' => 'pieces_scannees'],
            [
                'libelle' => 'Les pièces justificatives scannées',
                'concerne' => TypePiece::CONCERNE_HEBERGE,
                'obligatoire' => true,
                'est_actif' => true,
            ],
        );
    }

    public function down(): void
    {
        $type = TypePiece::where('code', 'pieces_scannees')->first();

        if ($type && ! $type->piecesJointes()->exists()) {
            $type->delete();
        }
    }
};
