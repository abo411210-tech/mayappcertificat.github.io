<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_audit', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 80);
            $t->string('cible_type', 80)->nullable();
            $t->unsignedBigInteger('cible_id')->nullable();
            $t->string('adresse_ip', 45)->nullable();
            $t->string('user_agent')->nullable();
            $t->json('details')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['cible_type', 'cible_id'], 'idx_audit_cible');
            $t->index(['user_id', 'created_at'], 'idx_audit_user_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_audit');
    }
};
