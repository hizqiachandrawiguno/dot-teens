@extends('layouts.cetak', ['seoTitle' => 'Tamu baru | DOT Teens'])

@push('gaya')
    <style>
        .tamu { padding-top: 14px; padding-bottom: 80px; }
        .tamu .judul { font-size: min(15vw, 108px); }
        .tamu h2 { font-size: 30px; margin: 44px 0 14px; }
        .tamu ul { list-style: none; margin: 0; padding: 0; border-bottom: 2.5px solid var(--tinta); }
        .tamu li { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 4px 30px; border-top: 2.5px solid var(--tinta); padding: 14px 0; }
        .tamu li p { margin: 0; }
        .tamu li .info { font-size: 25px; }
        .tamu form { margin: 0; }
        .tamu .tombol { font-size: 19px; padding: 11px 20px 12px; }
        .tamu .sudah { background: #2C5A3C; }
        @media (max-width: 820px) { .tamu { padding-top: 0; } }
    </style>
@endpush

@section('content')
<div class="w tamu">
    <h1 class="judul merah">Tamu baru</h1>
    <p>Mereka mengisi "Pertama kali?" di website. Sambut di pintu, lalu tandai kalau sudah datang.</p>
    @if (session('success'))<p class="pesan" role="status">{{ session('success') }}</p>@endif

    <h2 class="info">{{ $minggu->locale('id')->translatedFormat('l, j F Y') }}: {{ $berikutnya->count() }} orang</h2>
    @if ($berikutnya->isEmpty())
        <p>Belum ada yang mengisi. Bagikan link <strong>dotsawangan.com/datang</strong> di story atau grup.</p>
    @else
        <ul>@foreach ($berikutnya as $t) @include('admin.tamu-baris') @endforeach</ul>
    @endif

    @if ($pengajak->isNotEmpty())
        <h2 class="info">Yang mengajak teman</h2>
        <ul>
            @foreach ($pengajak as $p)
                <li><p class="info">{{ $p['nama'] }}</p><p>mengajak {{ $p['jumlah'] }}, sudah datang {{ $p['datang'] }}</p></li>
            @endforeach
        </ul>
    @endif

    @foreach ($lalu as $hari => $daftar)
        <h2 class="info">{{ \Carbon\Carbon::parse($hari)->locale('id')->translatedFormat('l, j F Y') }}: {{ $daftar->whereNotNull('arrived_at')->count() }} dari {{ $daftar->count() }} datang</h2>
        <ul>@foreach ($daftar as $t) @include('admin.tamu-baris') @endforeach</ul>
    @endforeach
</div>
@endsection
