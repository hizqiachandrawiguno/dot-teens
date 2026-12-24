<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /** Unduhan CSV yang langsung terbaca Excel. $baris = kepala tabel, lalu isinya. */
    public static function unduh(string $nama, iterable $baris): StreamedResponse
    {
        return response()->streamDownload(function () use ($baris) {
            $berkas = fopen('php://output', 'w');
            fwrite($berkas, "\xEF\xBB\xBF");
            foreach ($baris as $b) fputcsv($berkas, array_map(self::aman(...), $b), ',', '"', '');
            fclose($berkas);
        }, $nama, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Isian dari form umum tidak boleh dijalankan Excel sebagai rumus. Nomor +62... tetap utuh. */
    public static function aman(mixed $isi): string
    {
        return preg_match('/^\s*([=@]|[+-](?!\d+$))/', (string) $isi) && $isi !== '-' ? "'" . $isi : (string) $isi;
    }
}
