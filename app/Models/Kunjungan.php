<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Jumlah kunjungan per hari, halaman, dan asal. Diisi oleh middleware HitungKunjungan. */
class Kunjungan extends Model
{
    protected $table = 'page_visits';

    public $timestamps = false;

    /** Halaman yang dihitung dan namanya di halaman statistik. */
    public const HALAMAN = [
        '/' => 'Beranda', 'datang' => 'Pertama kali?', 'ajak' => 'Ajak teman', 'cells' => 'Fire Cell',
        'about' => 'Tentang', 'gallery' => 'Galeri', 'orang-tua' => 'Orang Tua', 'twibbon' => 'Twibbon', 'privasi' => 'Kebijakan Privasi',
    ];

    public static function catat(string $hari, string $halaman, string $asal, bool $baru): void
    {
        $simpan = fn () => DB::table('page_visits')->upsert(
            [['day' => $hari, 'path' => $halaman, 'source' => $asal, 'views' => 1, 'visits' => (int) $baru]],
            ['day', 'path', 'source'],
            ['views' => DB::raw('views + 1'), 'visits' => DB::raw('visits + ' . (int) $baru)],
        );

        try {
            $simpan();
        } catch (QueryException $e) {
            if (Schema::hasTable('page_visits')) throw $e;
            self::ensureTableExists();
            $simpan();
        }
    }

    /** Dipakai migrasi, dan otomatis kalau server belum menjalankan `php artisan migrate`. */
    public static function ensureTableExists(): void
    {
        if (Schema::hasTable('page_visits')) return;

        Schema::create('page_visits', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('path', 40);
            $table->string('source', 30);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('visits')->default(0);
            $table->unique(['day', 'path', 'source']);
        });
    }
}
