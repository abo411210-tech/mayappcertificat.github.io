<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archives', function (Blueprint $t) {
            $t->id();
            $t->foreignId('demande_id')->unique()->constrained('demandes')->restrictOnDelete();
            $t->string('chemin_archive');
            $t->char('hash_sha256', 64);
            $t->timestamp('archivee_at')->useCurrent();
            $t->date('purge_prevue_le')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archives');
    }
};
