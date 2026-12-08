<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hebergeurs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('demande_id')->unique()->constrained('demandes')->cascadeOnDelete();
            $t->string('nom', 100);
            $t->string('prenom', 100);
            $t->date('date_naissance')->nullable();
            $t->string('lieu_naissance', 150)->nullable();
            $t->string('nin', 18)->nullable()->index();
            $t->string('num_piece_identite', 30);
            $t->date('date_delivrance_piece')->nullable();
            $t->string('autorite_delivrance', 120)->nullable();
            $t->string('adresse');
            $t->string('telephone', 20)->nullable();
            $t->string('lien_parente', 80)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hebergeurs');
    }
};
