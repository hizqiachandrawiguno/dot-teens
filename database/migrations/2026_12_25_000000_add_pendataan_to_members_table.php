<?php

use App\Models\Member;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Member::pastikanKolom();
    }

    public function down(): void
    {
        Schema::table('members', fn ($table) => $table->dropUnique(['device_token']));
        Schema::table('members', fn ($table) => $table->dropColumn(array_keys(Member::KOLOM_BARU)));
    }
};
