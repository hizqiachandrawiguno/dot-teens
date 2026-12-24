<?php

/*
|--------------------------------------------------------------------------
| AKSEN NATAL
|--------------------------------------------------------------------------
| Muncul dan hilang sendiri setiap tahun, tidak perlu diubah.
| Mulai 15 Desember sampai 6 Januari (waktu Jakarta).
| Mau dimatikan lebih cepat? Ganti baris return menjadi: return false;
*/

$hari = now('Asia/Jakarta')->format('md');

return $hari >= '1215' || $hari <= '0106';
