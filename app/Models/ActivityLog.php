<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = ['user_name', 'role', 'action', 'description'];

    /** Catat pekerjaan pengurus yang sedang login. $ket melanjutkan namanya: "Rio menghapus ..." */
    public static function catat(string $aksi, string $ket): void
    {
        static::ensureTableExists();
        $user = auth()->user();
        static::create(['user_name' => $user->name, 'role' => $user->role, 'action' => $aksi, 'description' => "{$user->name} {$ket}"]);
    }

    /** Supaya tidak error di server yang belum menjalankan migrasi. */
    public static function ensureTableExists(): void
    {
        if (Schema::hasTable('activity_logs')) return;

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('user_name');
            $table->string('role');
            $table->string('action');
            $table->text('description');
            $table->timestamps();
        });
    }
}
