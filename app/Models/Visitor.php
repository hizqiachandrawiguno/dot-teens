<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tamu yang mengisi "Pertama kali datang?" di /datang. */
class Visitor extends Model
{
    protected $fillable = ['name', 'phone', 'birth_year', 'visit_date', 'arrived_at', 'consent_at'];

    protected $casts = [
        'visit_date' => 'immutable_date:Y-m-d',
        'arrived_at' => 'datetime',
        'consent_at' => 'datetime',
    ];

    /** Dipakai migrasi, dan oleh halaman tamu kalau server belum menjalankan `php artisan migrate`. */
    public static function ensureTableExists(): void
    {
        if (Schema::hasTable('visitors')) return;

        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20);
            $table->unsignedSmallInteger('birth_year');
            $table->date('visit_date')->index();
            $table->timestamp('arrived_at')->nullable();
            $table->timestamp('consent_at')->nullable();
            $table->timestamps();
        });
    }
}
