@extends('layouts.cetak', ['seoTitle' => 'Halaman kedaluwarsa | DOT Teens'])

@section('content')
<div class="w" style="padding-top: 40px; padding-bottom: 120px">
    <h1 class="judul merah" style="font-size: min(17vw, 190px)">Kelamaan<br>ditinggal</h1>
    <p class="tulis" style="font-size: 38px; margin-top: 34px">isianmu belum terkirim</p>
    <p style="max-width: 520px">Halaman tadi terbuka terlalu lama, jadi dikunci demi keamanan datamu (419). Kembali, muat ulang, lalu kirim lagi.</p>
    <div class="baris">
        <button type="button" class="tombol" id="kembali">Kembali dan coba lagi</button>
        <a href="/" class="tautan">Ke beranda</a>
        <a href="/login" class="tautan">Login pengurus</a>
    </div>
</div>
@endsection

@push('akhir')
<script>
document.getElementById('kembali').addEventListener('click', () => {
    // Buka ulang dari server supaya dapat token baru
    const asal = document.referrer;
    location.href = asal.startsWith(location.origin) ? asal : '/';
});
</script>
@endpush
