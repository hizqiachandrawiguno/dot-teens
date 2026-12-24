<?php

namespace App\Support;

class FireCell
{
    /** Nama Fire Cell untuk satu tahun lahir, menurut resources/data/firecell.php. */
    public static function cocok(int|string|null $tahun): string
    {
        return collect(require resource_path('data/firecell.php'))
            ->filter(fn ($c) => in_array((int) $tahun, $c['tahun'], true))->pluck('nama')->join(', ');
    }
}
