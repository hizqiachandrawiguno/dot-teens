@extends('layouts.cetak', ['seoTitle' => 'Isi data | DOT Teens'])
@include('hadir.gaya')

@section('content')
<div class="w absen">
    <h1 class="judul merah">{{ $lama ? "Hai {$lama->panggilan}!" : 'Kenalan dulu' }}</h1>
    <p class="tulis">{{ $lama ? 'ada yang belum kamu isi' : 'isi sampai selesai, baru absenmu tercatat' }}</p>
    @if (session('error'))<div class="pesan merah" role="alert" data-pesan>{{ session('error') }}</div>@endif
    <form action="{{ route('hadir.isi', $kode) }}" method="POST" data-langkah data-kirim="Kirim dan absen" @unless ($lama) data-draf="isianAbsen" @endunless>
        @csrf
        @if ($lama)<input type="hidden" name="lengkapi" value="{{ $lama->id }}">@endif
        @include('partials.isian-jemaat', ['hanya' => $hanya, 'awal' => 'h'])
        <label class="pilihan" style="margin-bottom: 20px"><input type="checkbox" name="pinjam" value="1" data-pinjam @checked(old('pinjam', $pinjam))> <span>Ini HP pinjaman, jangan ingat saya di sini</span></label>
        <div class="baris"><button class="tombol">Kirim dan absen</button><button type="button" class="tautan" data-mundur hidden>Kembali</button></div>
    </form>
    @unless ($lama)<a class="tautan" href="{{ route('hadir.cari', array_filter(['kode' => $kode, 'pinjam' => $pinjam ? 1 : null])) }}">Sudah pernah isi data</a>@endunless
</div>
@endsection
