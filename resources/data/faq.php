<?php

/*
|--------------------------------------------------------------------------
| FAQ DOT Teens — SATU-SATUNYA TEMPAT MENGUBAH FAQ
|--------------------------------------------------------------------------
| Dipakai oleh:
|   - Tampilan FAQ di beranda (resources/views/welcome.blade.php)
|   - Data terstruktur untuk Google & AI (resources/views/partials/jsonld-home.blade.php)
|
| Cara mengubah:
|   - Ubah teks di dalam tanda kutip '...'.
|   - Tambah pertanyaan: salin satu blok [ 'q' => ..., 'a' => ... ], lalu tempel di bawahnya.
|   - Hapus pertanyaan: hapus satu blok [ ... ], termasuk koma di akhirnya.
|   - Urutan di sini = urutan di website. Pertanyaan pertama otomatis terbuka.
|   - Kalau teks mengandung tanda petik satu ('), tulis sebagai \' (contoh: Jum\'at).
|   - Tulis teks biasa saja, tanpa kode HTML.
*/

return [
    [
        'q' => 'Pakai pakaian apa untuk ibadah Teens?',
        'a' => 'Bebas, rapi, dan sopan. Kebanyakan dari kami memakai kaos santai, flannel, hoodie, atau kemeja kasual dengan celana panjang dan sneakers. Yang terpenting kamu merasa nyaman!',
    ],
    [
        'q' => 'Kalau datang sendirian canggung nggak ya?',
        'a' => 'Sama sekali tidak! Tim penyambut tamu (usher) kami akan langsung menyambutmu di pintu, membantu mencarikan tempat duduk, dan mengenalkan ke teman-teman seumuranmu.',
    ],
    [
        'q' => 'Batas usia Teens di DOT berapa tahun?',
        'a' => 'Ibadah ini dikhususkan untuk anak usia SMP hingga SMA (rentang 12 sampai 18 tahun).',
    ],
    [
        'q' => 'Apa bedanya Ibadah Raya dan Fire Cell?',
        'a' => 'Ibadah Raya adalah perayaan ibadah bersama seluruh jemaat Teens di hari Minggu. Sedangkan Fire Cell adalah kelompok kecil (kelompok sel) sebaya yang bertemu mingguan untuk diskusi santai, makan bersama, dan saling mendoakan.',
    ],
];
