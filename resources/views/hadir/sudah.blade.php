@extends('layouts.cetak', ['seoTitle' => 'Sudah hadir | DOT Teens'])
@include('hadir.gaya')

@push('gaya')
    <style>
        body { background: #2C5A3C; color: var(--putih); }
        .absen { text-align: center; }
        .absen .judul { font-size: min(21vw, 128px); margin-top: 10px; }
        .absen .nama { font-size: min(12vw, 58px); margin: 34px 0 6px; overflow-wrap: anywhere; }
        .absen .jam { font: 400 34px/1.2 'Contrail One', sans-serif; margin: 26px 0 0; font-variant-numeric: tabular-nums; }
        .absen a:hover { color: #fff; }
    </style>
@endpush

@section('content')
<div class="w absen">
    <h1 class="judul">Sudah hadir</h1>
    <p class="info nama">{{ $absen->member->panggilan }}</p>
    <p style="margin: 0">{{ \Carbon\Carbon::parse($absen->attendance_date)->locale('id')->translatedFormat('l, j F Y') }}, tercatat jam {{ $absen->created_at->format('H.i') }}</p>
    <p class="jam" id="jam" aria-hidden="true"></p>
    <p class="tulis" style="font-size: 38px; margin-top: 26px">tunjukkan ke kakak di pintu, lalu masuk ya</p>
    @if ($pinjam)
        <div class="baris" style="justify-content: center; margin-top: 30px">
            <a class="tombol terang" href="{{ route('hadir.isi', ['kode' => $kode, 'pinjam' => 1]) }}">Anak berikutnya</a>
            <a class="tautan" href="{{ route('hadir.cari', ['kode' => $kode, 'pinjam' => 1]) }}">Sudah pernah isi data</a>
        </div>
    @endif
</div>
@endsection

@push('akhir')
<script>
// Jamnya berjalan, jadi tangkapan layar lama ketahuan
const jam = document.getElementById('jam');
const detik = () => { jam.textContent = 'Sekarang ' + new Date().toLocaleTimeString('id-ID', { timeZone: 'Asia/Jakarta' }); };
detik(); setInterval(detik, 1000);
try { localStorage.removeItem('isianAbsen'); } catch {}
</script>
@endpush
