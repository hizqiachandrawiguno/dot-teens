@extends('layouts.cetak', ['seoTitle' => 'Masuk pengurus | DOT Teens'])
@include('partials.gaya-akun')

@section('content')
<div class="w akun">
    <div>
        <h1 class="judul merah">Ruang<br> pengurus</h1>
        <p class="tulis">khusus pengurus dan volunteer</p>
        <img class="merpati" src="{{ asset('images/cetak/merpati.webp') }}" alt="" width="420" height="369">
    </div>

    <div class="lembar">
        @if (session('success'))
            <p class="pesan" role="status">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p class="pesan merah" role="alert">{{ $errors->first() }}</p>
        @endif

        <form action="/login" method="POST">
            @csrf
            <div class="isi">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username" autocapitalize="none" spellcheck="false">
            </div>
            <div class="isi">
                <label for="password">Password</label>
                <div class="sandi">
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                    <button type="button" data-sandi="password" aria-label="Lihat password" hidden>Lihat</button>
                </div>
            </div>
            {{-- Nilai 0 terkirim saat centang dilepas; tanpa ini server menganggap selalu "ingat saya" --}}
            <input type="hidden" name="remember" value="0">
            <label class="ingat"><input type="checkbox" name="remember" value="1" checked> Ingat saya di perangkat ini</label>
            <button type="submit" class="tombol">Masuk</button>
        </form>

        <p class="kaki-lembar">Lupa password? Minta Super Admin DOT untuk mengatur ulang.</p>
        <p class="kaki-lembar" style="margin-top: 8px">Pengurus baru? <a href="/register"><strong>Daftar akun</strong></a></p>
    </div>
</div>
@endsection

@push('akhir')
<script>
// Di laptop langsung siap ketik; di HP tidak, supaya keyboard tidak menutupi halaman
if (matchMedia('(pointer: fine)').matches) document.getElementById(document.getElementById('email').value ? 'password' : 'email').focus({ preventScroll: true });
</script>
@endpush
