<?php

namespace App\Support;

class Wa
{
    /** 0812..., 812..., 62812..., dan +62 812-... menjadi satu bentuk: 62812... */
    public static function nomor(?string $nomor): string
    {
        return '62' . preg_replace('/^(62|0)/', '', preg_replace('/\D/', '', (string) $nomor));
    }
}
