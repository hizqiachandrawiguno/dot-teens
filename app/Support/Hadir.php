<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/** Jam buka absen dan kode QR yang dicetak. */
class Hadir
{
    /** Absen dibuka hari Minggu di antara dua jam ini. Ibadahnya jam 12.00. */
    public const MULAI = '10:30';
    public const SELESAI = '14:00';

    /** Yang masih mengisi form saat absen ditutup mendapat tambahan menit. */
    public const TOLERANSI = 15;

    private const VERSI = 'qr_versi.txt';

    /** Minggu ini, atau Minggu berikutnya kalau absen hari ini sudah ditutup. */
    public static function hari(): CarbonImmutable
    {
        $kini = CarbonImmutable::now(Kalender::ZONA);

        return ($kini->isSunday() && $kini->format('H:i') <= self::batas(true) ? $kini : $kini->next('Sunday'))->startOfDay();
    }

    /** Kode di QR. Sama setiap minggu, sampai Super Admin menekan "Ganti QR". */
    public static function kode(): string
    {
        return substr(hash_hmac('sha256', 'absen-' . self::versi(), config('app.key')), 0, 12);
    }

    /** Cetakan QR lama langsung tidak berlaku. */
    public static function gantiKode(): bool
    {
        return Storage::disk('local')->put(self::VERSI, (string) (self::versi() + 1));
    }

    /** buka | belum | selesai | diganti. $mengirim = sedang mengisi atau mengirim form. */
    public static function cek(string $kode, bool $mengirim = false): string
    {
        if (! hash_equals(self::kode(), $kode)) return 'diganti';

        $kini = CarbonImmutable::now(Kalender::ZONA);
        $jam = $kini->format('H:i');
        if (! $kini->isSunday() || $jam < self::MULAI) return 'belum';

        return $jam <= self::batas($mengirim) ? 'buka' : 'selesai';
    }

    private static function batas(bool $mengirim): string
    {
        return $mengirim ? CarbonImmutable::parse(self::SELESAI)->addMinutes(self::TOLERANSI)->format('H:i') : self::SELESAI;
    }

    private static function versi(): int
    {
        return max(1, (int) Storage::disk('local')->get(self::VERSI));
    }
}
