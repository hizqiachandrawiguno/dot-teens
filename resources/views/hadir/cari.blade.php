@extends('layouts.cetak', ['seoTitle' => 'Absen | DOT Teens'])
@include('hadir.gaya')

@section('content')
<div class="w absen">
    @if ($ketemu)
        <h1 class="judul merah">Ini kamu?</h1>
        <p class="tulis">pilih namamu</p>
        @foreach ($ketemu as $o)
            <form action="{{ route('hadir.saya', $kode) }}" method="POST">@csrf<input type="hidden" name="id" value="{{ $o->id }}">
                @if ($pinjam)<input type="hidden" name="pinjam" value="1">@endif
                <button class="tombol besar">Saya {{ $o->panggilan }}, saya hadir</button></form>
        @endforeach
        <a class="tautan" href="{{ route('hadir.cari', array_filter(['kode' => $kode, 'pinjam' => $pinjam ? 1 : null])) }}">Bukan saya</a>
    @else
        <h1 class="judul merah">Kamu siapa?</h1>
        <p class="tulis">pakai data yang dulu kamu isi</p>
        @if (session('error'))<div class="pesan merah" role="alert" data-pesan>{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="pesan merah" role="alert" data-pesan>{{ $errors->first() }}</div>@endif
        <form action="{{ route('hadir.cari', $kode) }}" method="POST">
            @csrf
            <div class="isi"><label for="wa">Nomor WhatsApp</label><input id="wa" name="phone_number" type="tel" value="{{ old('phone_number') }}" maxlength="30" autocomplete="{{ $pinjam ? 'off' : 'tel' }}" placeholder="0812..." required></div>
            <div class="isi"><label for="lahir">Tanggal lahir</label><input id="lahir" name="birth_date" type="date" value="{{ old('birth_date') }}" required></div>
            <label class="pilihan" style="margin-bottom: 20px"><input type="checkbox" name="pinjam" value="1" @checked(old('pinjam', $pinjam))> <span>Ini HP pinjaman, jangan ingat saya di sini</span></label>
            <button class="tombol besar">Cari</button>
        </form>
        <a class="tautan" href="{{ route('hadir.isi', array_filter(['kode' => $kode, 'pinjam' => $pinjam ? 1 : null])) }}">Belum pernah isi data</a>
    @endif
</div>
@endsection
@include('partials.gaya-isian')
