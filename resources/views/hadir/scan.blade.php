@extends('layouts.cetak', ['seoTitle' => 'Absen | DOT Teens'])
@include('hadir.gaya')

@section('content')
<div class="w absen">
    @if ($orang->isEmpty())
        <h1 class="judul merah">Absen dulu</h1>
        <p class="tulis">seneng kamu datang</p>
        <a class="tombol besar" href="{{ route('hadir.isi', $kode) }}">Baru pertama absen</a>
        <a class="tombol besar hitam" href="{{ route('hadir.cari', $kode) }}">Sudah pernah isi data</a>
        <p>Pertama kali, isi datamu dulu sampai selesai. Minggu depan tinggal tekan satu tombol.</p>
    @else
        <h1 class="judul merah">Hai {{ $orang->count() === 1 ? $orang->first()->panggilan : 'kalian' }}!</h1>
        <p class="tulis">seneng kamu datang lagi</p>
        @foreach ($orang as $o)
            <form action="{{ route('hadir.saya', $kode) }}" method="POST">@csrf<input type="hidden" name="id" value="{{ $o->id }}">
                <button class="tombol besar">Saya hadir{{ $orang->count() > 1 ? ', ' . $o->panggilan : '' }}</button></form>
        @endforeach
        <p style="margin: 10px 0 0">{{ $orang->count() === 1 ? "Bukan {$orang->first()->panggilan}?" : 'Bukan salah satunya?' }}</p>
        <div class="baris">
            <a class="tautan" href="{{ route('hadir.isi', $kode) }}">Baru pertama absen</a>
            <a class="tautan" href="{{ route('hadir.cari', $kode) }}">Sudah pernah isi data</a>
        </div>
    @endif
</div>
@endsection
