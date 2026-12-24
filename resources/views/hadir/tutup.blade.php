@extends('layouts.cetak', ['seoTitle' => 'Absen | DOT Teens'])
@include('hadir.gaya')
@php
    [$judul, $isi] = match ($keadaan) {
        'tanpa' => ['Scan QR', 'Untuk absen, scan QR yang ada di pintu ruang ibadah DOT.'],
        'diganti' => ['QR lama', 'QR ini sudah tidak berlaku. Scan QR yang ada di pintu, atau minta bantuan kakak di pintu.'],
        'selesai' => ['Sudah tutup', 'Absen sudah ditutup. Kalau kamu tadi hadir tapi belum tercatat, bilang ke kakak di pintu.'],
        default => ['Belum buka', 'Absen dibuka ' . $hari->locale('id')->translatedFormat('l, j F') . ' jam ' . str_replace(':', '.', \App\Support\Hadir::MULAI) . '. Ibadahnya jam 12.00. Sampai ketemu!'],
    };
@endphp

@section('content')
<div class="w absen">
    <h1 class="judul merah">{{ $judul }}</h1>
    <p class="info" style="font-size: 25px; margin: 22px 0">{{ $isi }}</p>
    @auth<a class="tautan" href="/admin/pintu/qr">Buka QR absen</a>@endauth
</div>
@endsection
