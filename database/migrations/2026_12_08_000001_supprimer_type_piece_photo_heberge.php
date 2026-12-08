<?php

use App\Models\TypePiece;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Le type « photo_heberge » a été retiré du parcours citoyen. On supprime
     * la ligne du référentiel si aucune pièce jointe ne l'utilise encore.
     */
    public function up(): void
    {
        $type = TypePiece::where('code', 'photo_heberge')->first();

        if ($type && ! $type->piecesJointes()->exists()) {
            $type->delete();
        }
    }

    public function down(): void
    {
        // Suppression volontaire : pas de restauration automatique.
    }
};
