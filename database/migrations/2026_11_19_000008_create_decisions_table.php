<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('decisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('demande_id')->constrained('demandes')->cascadeOnDelete();
            $t->foreignId('agent_id')->constrained('users')->restrictOnDelete();
            $t->enum('decision', ['validee', 'rejetee']);
            $t->text('motif');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('decisions');
    }
};
