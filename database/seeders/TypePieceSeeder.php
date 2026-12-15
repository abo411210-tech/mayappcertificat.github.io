<?php

namespace Database\Seeders;

use App\Models\TypePiece;
use Illuminate\Database\Seeder;

class TypePieceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (TypePiece::DEFINITIONS as $code => $definition) {
            TypePiece::updateOrCreate(
                ['code' => $code],
                $definition + ['est_actif' => true],
            );
        }
    }
}
