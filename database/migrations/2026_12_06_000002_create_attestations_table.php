<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Données saisies dans le formulaire « Attestation d'hébergement ».
     * Le document PDF généré est rattaché via piece_jointe_id.
     */
    public function up(): void
    {
        Schema::create('attestations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demande_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('signataire_nom', 150);
            $table->string('lieu_signature', 150);
            $table->date('date_signature');
            $table->string('lien_parente', 100)->nullable();
            $table->foreignId('piece_jointe_id')->nullable()
                ->constrained('pieces_jointes')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attestations');
    }
};
