<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificats', function (Blueprint $t) {
            $t->timestamp('revoque_at')->nullable()->after('emis_par');
            $t->text('motif_revocation')->nullable()->after('revoque_at');
            $t->index('revoque_at', 'idx_certificats_revoque_at');
        });
    }

    public function down(): void
    {
        Schema::table('certificats', function (Blueprint $t) {
            $t->dropIndex('idx_certificats_revoque_at');
            $t->dropColumn(['revoque_at', 'motif_revocation']);
        });
    }
};
