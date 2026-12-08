<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandes', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('commune_id')->constrained('communes')->restrictOnDelete();
            $t->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $t->enum('statut', ['brouillon', 'soumise', 'en_verification', 'validee', 'rejetee', 'delivree', 'archivee'])->default('brouillon');
            $t->string('adresse_residence');
            $t->date('date_debut_hebergement');
            $t->text('observations')->nullable();
            $t->timestamp('soumise_at')->nullable();
            $t->timestamp('traitee_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['statut', 'commune_id'], 'idx_demandes_statut_commune');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes');
    }
};
