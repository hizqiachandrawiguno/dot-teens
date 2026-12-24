<?php

namespace App\Support;

class Uang
{
    public static function rp(int|float|null $jumlah): string
    {
        return ($jumlah < 0 ? '-' : '') . 'Rp ' . number_format(abs((int) $jumlah), 0, ',', '.');
    }

    /** "Rp 20.000" atau "20.000" menjadi "20000". Kosong tetap kosong supaya validasi bisa menolaknya. */
    public static function angka(mixed $isian): string
    {
        return is_scalar($isian) ? preg_replace('/\D/', '', (string) $isian) : '';
    }
}
