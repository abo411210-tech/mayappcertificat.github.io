<?php

namespace Database\Seeders;

use App\Models\TypePiece;
use Illuminate\Database\Seeder;

class TypePieceSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['cni_heberge', 'Carte nationale d\'identité du demandeur (hébergé)', 'heberge', true],
            ['acte_naissance', 'Extrait de naissance n°12 du demandeur', 'heberge', true],
            ['cni_hebergeur', 'Carte nationale d\'identité de l\'hébergeur', 'hebergeur', true],
            ['attestation_hebergement', 'Attestation d\'hébergement signée', 'hebergeur', true],
            ['justif_logement', 'Justificatif du logement (acte, bail, facture)', 'logement', true],
        ];

        foreach ($types as [$code, $libelle, $concerne, $obligatoire]) {
            TypePiece::updateOrCreate(['code' => $code], compact('libelle', 'concerne', 'obligatoire'));
        }
    }
}
