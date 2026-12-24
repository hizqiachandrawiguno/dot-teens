<?php

namespace App\Support;

use App\Models\Member;
use App\Models\PrayerRequest;
use App\Models\User;
use App\Models\Visitor;

/** Menu dashboard. Tiap peran hanya melihat menunya sendiri; penguncian alamatnya ada di routes/web.php. */
class MenuPengurus
{
    public const PERAN = [
        'super_admin' => 'Super Admin',
        'bendahara' => 'Bendahara',
        'volunteer' => 'Volunteer dan usher',
        'div_cell' => 'Divisi Cell',
        'div_acara' => 'Divisi Acara',
        'div_sosmed' => 'Divisi Sosmed',
        'div_musik' => 'Divisi Musik',
        'div_prayer' => 'Divisi Prayer',
        'div_pastoral' => 'Divisi Pastoral',
    ];

    /** Kelompok => [[nama, alamat, peran selain Super Admin ('*' = semua), angka yang menunggu]] */
    private static function semua(): array
    {
        return [
            '' => [
                ['Beranda', '/admin/dashboard', ['div_cell', 'div_acara', 'div_sosmed', 'div_musik'], null],
            ],
            'Orang' => [
                ['Absen di pintu', '/admin/pintu', ['volunteer', 'div_pastoral'], null],
                ['QR absen', '/admin/pintu/qr', ['*'], null],
                ['Tamu baru', '/admin/tamu', ['volunteer', 'div_pastoral', 'div_cell'], 'tamu'],
                ['Anggota baru', '/admin/anggota', ['div_cell'], 'anggota'],
                ['Jadwal Fire Cell', '/admin/jadwal-cell', ['div_cell'], null],
                ['Absen dan jemaat', '/admin/pastoral', ['div_pastoral'], null],
                ['Pokok doa', '/admin/prayer', ['div_prayer'], 'doa'],
            ],
            'Acara' => [
                ['Acara dan tiket', '/admin/events', ['div_acara'], null],
                ['Scan tiket', '/admin/events/scan', ['*'], null],
            ],
            'Website' => [
                ['Foto dan twibbon', '/admin/foto', ['div_sosmed'], null],
                ['Statistik', '/admin/statistik', ['div_sosmed'], null],
            ],
            'Pengurus' => [
                ['Kas', '/admin/kas', ['bendahara'], null],
                ['Akun pengurus', '/admin/pengurus', [], 'akun'],
            ],
        ];
    }

    /** Menu untuk satu pengurus: kelompok => [['nama', 'alamat', 'jumlah']] */
    public static function untuk(User $user): array
    {
        return collect(self::semua())->map(fn ($isi) => collect($isi)
            ->filter(fn ($m) => $user->role === 'super_admin' || in_array($user->role, $m[2], true) || $m[2] === ['*'])
            ->map(fn ($m) => ['nama' => $m[0], 'alamat' => $m[1], 'jumlah' => $m[3] ? self::menunggu($m[3]) : 0])
            ->values()->all()
        )->filter()->all();
    }

    /** Jumlah yang belum dikerjakan. */
    public static function menunggu(string $apa): int
    {
        return match ($apa) {
            'tamu' => self::tamuMingguIni()->count(),
            'anggota' => self::anggotaBelumDiajak()->count(),
            'doa' => PrayerRequest::where('status', 'menunggu')->count(),
            'akun' => User::where('status', 'pending')->count(),
        };
    }

    public static function tamuMingguIni()
    {
        Visitor::ensureTableExists();

        return Visitor::whereDate('visit_date', '>=', Kalender::mingguIni()->toDateString())->whereNull('arrived_at')->get();
    }

    public static function anggotaBelumDiajak()
    {
        // Disaring di sini, bukan di database, supaya jalan juga kalau kolom is_invited belum terpasang
        return Member::where('is_joined', false)->oldest()->get()->where('is_invited', false)->whereNull('inactive_at');
    }
}
