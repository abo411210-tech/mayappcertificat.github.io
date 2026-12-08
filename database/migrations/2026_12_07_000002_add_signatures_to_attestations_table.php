<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Signatures électroniques en ligne des deux parties de l'attestation
     * d'hébergement : l'hébergeur et l'hébergé.
     */
    public function up(): void
    {
        Schema::table('attestations', function (Blueprint $table) {
            $table->string('signature_hebergeur_path')->nullable()->after('signataire_heberge_nom');
            $table->string('signature_heberge_path')->nullable()->after('signature_hebergeur_path');
            $table->timestamp('signe_hebergeur_at')->nullable()->after('signature_heberge_path');
            $table->timestamp('signe_heberge_at')->nullable()->after('signe_hebergeur_at');
        });
    }

    public function down(): void
    {
        Schema::table('attestations', function (Blueprint $table) {
            $table->dropColumn([
                'signature_hebergeur_path',
                'signature_heberge_path',
                'signe_hebergeur_at',
                'signe_heberge_at',
            ]);
        });
    }
};
