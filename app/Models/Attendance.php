<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Attendance extends Model
{
    use HasFactory;

    // Buka gembok agar kolom ini bisa diisi dari form website
    protected $fillable = [
        'member_id',
        'attendance_date',
        'status'
    ];

    // Relasi balik: Setiap 1 Absensi adalah milik 1 Jemaat (Member)
    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    /** Catat hadir satu kali per tanggal. Hasilnya true kalau baru tercatat sekarang. */
    public static function catat(Member $member, string $tanggal): bool
    {
        return DB::transaction(function () use ($member, $tanggal) {
            // Baris jemaatnya dikunci, supaya dua kiriman bersamaan tidak sama-sama mencatat
            $terkunci = Member::whereKey($member->id)->lockForUpdate()->firstOrFail();
            if ($terkunci->inactive_at) $terkunci->update(['inactive_at' => null]);
            if (self::where('member_id', $member->id)->whereDate('attendance_date', $tanggal)->exists()) return false;
            self::create(['member_id' => $member->id, 'attendance_date' => $tanggal, 'status' => 'hadir']);

            return true;
        });
    }
}
