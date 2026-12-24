<?php

use App\Models\Visitor;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Visitor::ensureTableExists();
    }

    public function down(): void
    {
        Schema::dropIfExists('visitors');
    }
};
