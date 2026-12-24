<?php

namespace App\Support;

/** Alamat gereja. Ubah di sini, semua halaman ikut berubah. */
class Alamat
{
    public const JALAN = 'Jl. Raya Muchtar No.73, Sawangan Baru';
    public const KOTA = 'Kec. Sawangan, Kota Depok';
    public const KODE_POS = '16511';
    public const LENGKAP = self::JALAN . ', ' . self::KOTA . ', Jawa Barat ' . self::KODE_POS;

    public static function peta(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode(self::LENGKAP);
    }
}
