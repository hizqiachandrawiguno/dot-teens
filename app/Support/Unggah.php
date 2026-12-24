<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

class Unggah
{
    /** Batas aplikasi 10 MB, tapi server hosting bisa membatasi lebih kecil. */
    public static function batasMb(): int
    {
        return (int) floor(min(10 * 1048576, UploadedFile::getMaxFilesize()) / 1048576);
    }
}
