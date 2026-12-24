@extends('layouts.pengurus', ['seoTitle' => 'Tamu baru | DOT Teens'])

@section('isi')
    <h1 class="judul merah">Tamu baru</h1>
    <p>Mereka mengisi "Pertama kali?" di website. Sambut di pintu, lalu tandai kalau sudah datang.</p>

    <h2 class="info">{{ $minggu->locale('id')->translatedFormat('l, j F Y') }}: {{ $berikutnya->count() }} orang</h2>
    @if ($berikutnya->isEmpty())
        <p>Belum ada yang mengisi. Bagikan link <strong>dotsawangan.com/datang</strong> di story atau grup.</p>
    @else
        <ul class="daftar">@foreach ($berikutnya as $t) @include('admin.tamu-baris') @endforeach</ul>
    @endif

    @if ($pengajak->isNotEmpty())
        <h2 class="info">Yang mengajak teman</h2>
        <ul class="daftar">
            @foreach ($pengajak as $p)
                <li><p class="info">{{ $p['nama'] }}</p><p>mengajak {{ $p['jumlah'] }}, sudah datang {{ $p['datang'] }}</p></li>
            @endforeach
        </ul>
    @endif

    @foreach ($lalu as $hari => $daftar)
        <h2 class="info">{{ \Carbon\Carbon::parse($hari)->locale('id')->translatedFormat('l, j F Y') }}: {{ $daftar->whereNotNull('arrived_at')->count() }} dari {{ $daftar->count() }} datang</h2>
        <ul class="daftar">@foreach ($daftar as $t) @include('admin.tamu-baris') @endforeach</ul>
    @endforeach
@endsection
