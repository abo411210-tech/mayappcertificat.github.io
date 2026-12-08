<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('role_id')->constrained('roles')->restrictOnDelete();
            $t->foreignId('commune_id')->nullable()->constrained('communes')->nullOnDelete();
            $t->string('nom', 100);
            $t->string('prenom', 100);
            $t->date('date_naissance')->nullable();
            $t->string('lieu_naissance', 150)->nullable();
            $t->enum('sexe', ['M', 'F'])->nullable();
            $t->string('nin', 18)->nullable()->unique();
            $t->string('email')->unique();
            $t->string('telephone', 20)->nullable();
            $t->timestamp('email_verified_at')->nullable();
            $t->string('password');
            $t->text('two_factor_secret')->nullable();
            $t->text('two_factor_recovery_codes')->nullable();
            $t->timestamp('two_factor_confirmed_at')->nullable();
            $t->boolean('est_actif')->default(true);
            $t->timestamp('derniere_connexion_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
