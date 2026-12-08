<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('type_pieces', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('libelle');
            $t->enum('concerne', ['heberge', 'hebergeur', 'logement']);
            $t->boolean('obligatoire')->default(true);
            $t->boolean('est_actif')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('type_pieces');
    }
};
