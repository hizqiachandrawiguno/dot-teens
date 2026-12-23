@extends('layouts.cetak', ['seoTitle' => 'Halaman tidak ketemu | DOT Teens'])

@section('content')
<div class="w" style="padding-top: 40px; padding-bottom: 120px">
    <h1 class="judul merah" style="font-size: min(17vw, 190px)">Lho,<br>kosong</h1>
    <p class="tulis" style="font-size: 38px; margin-top: 34px">halaman yang kamu cari nggak ada di sini</p>
    <p style="max-width: 480px">Mungkin sudah pindah, atau alamatnya salah ketik (404).</p>
    <div class="baris">
        <a href="/" class="tombol">Ke beranda</a>
        <a href="/#events" class="tautan">Lihat acara</a>
    </div>
</div>
@endsection
