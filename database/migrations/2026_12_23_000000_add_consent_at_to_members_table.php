<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Waktu pendaftar menyetujui Kebijakan Privasi (dan persetujuan orang tua/wali
     * untuk pendaftar di bawah 18 tahun). Dicatat sebagai bukti persetujuan (UU PDP).
     */
    public function up(): void
    {
        if (Schema::hasTable('members') && !Schema::hasColumn('members', 'consent_at')) {
            Schema::table('members', function (Blueprint $table) {
                $table->timestamp('consent_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('members') && Schema::hasColumn('members', 'consent_at')) {
            Schema::table('members', function (Blueprint $table) {
                $table->dropColumn('consent_at');
            });
        }
    }
};
