<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'name', 'phone_number', 'birth_date', 'address', 'phone', 'is_joined',
        'fire_cell', 'hobby', 'instagram', 'email', 'parent_name', 'parent_phone', 'school', 'consent_at'
    ];

    protected $casts = [
        'consent_at' => 'datetime',
    ];

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    /** Kolom birth_date wajib diisi, jadi tanggal ini dipakai kalau tanggal lahirnya tidak diketahui. */
    public const TANGGAL_KOSONG = '2000-01-01';

    /** Tanggal lahir, atau null kalau tidak diketahui. */
    public function getTanggalLahirAttribute(): ?\Carbon\Carbon
    {
        $isi = substr((string) $this->birth_date, 0, 10);
        if (in_array($isi, ['', self::TANGGAL_KOSONG, '1970-01-01', '0000-00-00'], true)) return null;

        return \Carbon\Carbon::parse($isi)->locale('id');
    }
}
