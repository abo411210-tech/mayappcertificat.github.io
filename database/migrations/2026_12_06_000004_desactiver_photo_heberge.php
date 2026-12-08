<?php

use App\Models\TypePiece;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Le champ « Photo d'identité du demandeur » est retiré de l'interface
     * des pièces justificatives : le type est désactivé (les pièces
     * historiques déjà déposées sont conservées).
     */
    public function up(): void
    {
        TypePiece::where('code', 'photo_heberge')->update(['est_actif' => false]);
    }

    public function down(): void
    {
        TypePiece::where('code', 'photo_heberge')->update(['est_actif' => true]);
    }
};
