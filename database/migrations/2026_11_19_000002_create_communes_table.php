<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communes', function (Blueprint $t) {
            $t->id();
            $t->string('code', 10)->unique();
            $t->string('nom_fr', 120);
            $t->string('nom_ar', 120)->nullable();
            $t->string('wilaya', 100);
            $t->string('daira', 100)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communes');
    }
};
