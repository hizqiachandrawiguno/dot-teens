<?php

/*
|--------------------------------------------------------------------------
| DAFTAR FIRE CELL DI BERANDA
|--------------------------------------------------------------------------
| Dipakai oleh bagian "Kamu lahir tahun berapa?" di beranda.
|   - 'tahun' : tahun lahir anggotanya, pisahkan dengan koma.
|   - Tombol tahun di beranda dibuat otomatis dari daftar ini.
| Halaman /cells punya daftarnya sendiri (resources/views/cells.blade.php);
| kalau nama atau ketua berubah, ubah juga di sana.
*/

return [
    ['nama' => 'Jireh',              'ketua' => 'Ka Keren',   'tahun' => [2007]],
    ['nama' => 'Growing Generation', 'ketua' => 'Ka Kayla',   'tahun' => [2008]],
    ['nama' => 'The Lions',          'ketua' => 'Ka Jayden',  'tahun' => [2009]],
    ['nama' => 'Posteros Shine',     'ketua' => 'Ka Melfi',   'tahun' => [2010, 2011]],
    ['nama' => 'Awesome',            'ketua' => 'Ka Valen',   'tahun' => [2010, 2011]],
    ['nama' => 'The Miracle',        'ketua' => 'Ka Matias',  'tahun' => [2010, 2011]],
    ['nama' => 'Everlasting Joy',    'ketua' => 'Ka Esther',  'tahun' => [2010, 2011]],
    ['nama' => 'Hoshiah Zion',       'ketua' => 'Ka Dyto',    'tahun' => [2012]],
    ['nama' => 'Salvation',          'ketua' => 'Ka Maureen', 'tahun' => [2012, 2013]],
];
