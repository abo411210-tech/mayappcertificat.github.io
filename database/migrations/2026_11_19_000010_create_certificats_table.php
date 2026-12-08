<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('demande_id')->unique()->constrained('demandes')->restrictOnDelete();
            $t->string('numero', 40)->unique();
            $t->string('code_verification', 64)->unique();
            $t->date('date_emission');
            $t->date('date_expiration')->nullable();
            $t->string('chemin_pdf');
            $t->foreignId('emis_par')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificats');
    }
};
