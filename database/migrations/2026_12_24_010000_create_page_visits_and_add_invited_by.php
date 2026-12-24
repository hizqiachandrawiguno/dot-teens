<?php

use App\Models\Kunjungan;
use App\Models\Visitor;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Kunjungan::ensureTableExists();
        Visitor::ensureTableExists();
    }

    public function down(): void
    {
        Schema::dropIfExists('page_visits');
        if (Schema::hasColumn('visitors', 'invited_by')) {
            Schema::table('visitors', fn ($table) => $table->dropColumn('invited_by'));
        }
    }
};
