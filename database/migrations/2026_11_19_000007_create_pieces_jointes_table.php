<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pieces_jointes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $t->foreignId('type_piece_id')->constrained('type_pieces')->restrictOnDelete();
            $t->string('nom_original');
            $t->string('chemin');
            $t->string('mime', 100);
            $t->unsignedInteger('taille');
            $t->char('hash_sha256', 64);
            $t->enum('statut_verification', ['en_attente', 'conforme', 'non_conforme'])->default('en_attente');
            $t->text('motif_non_conformite')->nullable();
            $t->foreignId('verifie_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('verifie_at')->nullable();
            $t->timestamps();
            $t->index(['demande_id', 'type_piece_id'], 'idx_pj_demande_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pieces_jointes');
    }
};
