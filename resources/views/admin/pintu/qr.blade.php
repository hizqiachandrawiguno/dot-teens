@extends('layouts.pengurus', ['seoTitle' => 'QR absen | DOT Teens'])

@push('gaya')
    <style>
        .cetak { background: #fff; text-align: center; max-width: 620px; padding: 40px 30px; margin: 26px 0; }
        .meja .cetak .judul { font: 700 84px/.95 'Passion One', sans-serif; }
        .cetak .tulis { font-size: 36px; margin: 14px 0 6px; }
        .cetak svg { display: block; width: 100%; max-width: 430px; height: auto; margin: 0 auto; }
        .cetak ol { display: inline-block; text-align: left; font: 400 24px/1.45 'Contrail One', sans-serif; margin: 8px 0 0; padding-left: 28px; }
        .cetak:fullscreen { max-width: none; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .cetak:fullscreen svg { width: auto; height: 56vh; max-width: 90vw; }
        @media (max-width: 820px) { .meja .cetak .judul { font-size: 60px; } .cetak { padding: 30px 14px; } }
        @media print {
            @page { size: A4 portrait; margin: 14mm; }
            body { background: #fff; }
            .bilah, .sisi, .meja > :not(.cetak) { display: none !important; }
            #konten { margin: 0 !important; }
            .meja { padding: 0; max-width: none; }
            .cetak { max-width: none; margin: 0; padding: 0; break-inside: avoid; }
            .meja .cetak .judul { font-size: 88px; }
            .cetak svg { max-width: 130mm; }
            .cetak ol { font-size: 26px; }
        }
    </style>
@endpush

@section('isi')
<h1 class="judul merah">QR absen</h1>
<p class="tulis">cetak sekali, pakai setiap Minggu</p>
<p>Tempel sebelum pintu ruang ibadah. Absen terbuka hari Minggu jam {{ str_replace(':', '.', \App\Support\Hadir::MULAI) }} sampai {{ str_replace(':', '.', \App\Support\Hadir::SELESAI) }}.</p>
<div class="baris">
    <button type="button" class="tombol" onclick="print()">Cetak A4</button>
    <button type="button" class="tautan" id="penuh">Tampilkan satu layar</button>
</div>

<section class="cetak" id="cetak">
    <h2 class="judul merah">Absen dulu</h2>
    <p class="tulis">sebelum masuk ya</p>
    <div id="qr" data-alamat="{{ $alamat }}" role="img" aria-label="QR absen"></div>
    <ol><li>Buka kamera HP</li><li>Arahkan ke QR ini</li><li>Tunjukkan layar hijau ke kakak di pintu</li></ol>
</section>

@if (auth()->user()->role === 'super_admin')
    <h2>QR disalahgunakan?</h2>
    <p>Ganti QR-nya. Semua cetakan lama langsung tidak bisa dipakai.</p>
    <form action="{{ route('admin.pintu.qr.ganti') }}" method="POST" data-yakin="Ganti QR absen? Semua cetakan lama tidak bisa dipakai lagi dan harus dicetak ulang.">@csrf<button class="tautan">Ganti QR</button></form>
@endif
@endsection

@push('akhir')
<script src="{{ asset('js/qrcode.js') }}"></script>
<script>
const tempat = document.getElementById('qr');
if (window.qrcode) {
    const qr = qrcode(0, 'Q');
    qr.addData(tempat.dataset.alamat);
    qr.make();
    tempat.innerHTML = qr.createSvgTag({ cellSize: 8, margin: 24, scalable: true });
} else {
    tempat.textContent = 'QR gagal dimuat. Muat ulang halaman ini, jangan dicetak dulu.';
}
const penuh = document.getElementById('penuh'), kotak = document.getElementById('cetak');
if (kotak.requestFullscreen) penuh.addEventListener('click', () => kotak.requestFullscreen()); else penuh.hidden = true;
</script>
@endpush
