@extends('layouts.cetak', ['seoTitle' => 'Daftar akun pengurus | DOT Teens'])
@include('partials.gaya-akun')

@section('content')
<div class="w akun">
    <div>
        <h1 class="judul merah">Ikut<br> melayani</h1>
        <p class="tulis">khusus pengurus dan volunteer</p>
        <img class="merpati" src="{{ asset('images/cetak/merpati.webp') }}" alt="" width="420" height="369">
    </div>

    <div class="lembar">
        <form action="/register" method="POST">
            @csrf
            @if ($errors->any())
                <p class="pesan merah" role="alert">Belum terdaftar. Cek lagi isian yang ditandai, lalu ketik ulang password-mu.</p>
            @endif
            <div class="isi">
                <label for="name">Nama lengkap</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required autocomplete="name" @error('name') aria-invalid="true" aria-describedby="salahName" @enderror>
                @error('name')<p class="salah" id="salahName">{{ $message }}</p>@enderror
            </div>
            <div class="isi">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="username" autocapitalize="none" spellcheck="false" @error('email') aria-invalid="true" aria-describedby="salahEmail" @enderror>
                @error('email')<p class="salah" id="salahEmail">{{ $message }}</p>@enderror
            </div>
            <div class="isi">
                <label for="password">Password baru</label>
                <div class="sandi">
                    <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password" aria-describedby="petunjukSandi" @error('password') aria-invalid="true" @enderror>
                    <button type="button" data-sandi="password" aria-label="Lihat password" hidden>Lihat</button>
                </div>
                <small id="petunjukSandi">Minimal 6 karakter</small>
                @error('password')<p class="salah">{{ $message }}</p>@enderror
            </div>
            <div class="isi">
                <label for="role">Kamu melayani di mana?</label>
                <select id="role" name="role" required @error('role') aria-invalid="true" aria-describedby="salahRole" @enderror>
                    <option value="">Pilih dulu</option>
                    @foreach ([
                        'volunteer' => 'Volunteer / Usher',
                        'div_cell' => 'Ketua Divisi Cell',
                        'div_acara' => 'Ketua Divisi Acara',
                        'div_sosmed' => 'Ketua Divisi Sosial Media',
                        'div_musik' => 'Ketua Divisi Musik',
                        'div_prayer' => 'Ketua Divisi Prayer',
                        'div_pastoral' => 'Ketua Divisi Pastoral',
                        'bendahara' => 'Bendahara / Divisi Keuangan',
                        'super_admin' => 'Super Admin (akses penuh)',
                    ] as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(old('role') === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('role')<p class="salah" id="salahRole">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="tombol">Daftar</button>
        </form>
        <p class="kaki-lembar">Akunmu dicek dulu oleh Super Admin. Kamu bisa masuk begitu disetujui.</p>
        <p class="kaki-lembar" style="margin-top: 4px">Cuma mau gabung DOT? Nggak perlu akun, <a href="/#join"><strong>isi formulir ini</strong></a>.</p>
        <p class="kaki-lembar" style="margin-top: 4px">Sudah punya akun? <a href="/login"><strong>Masuk</strong></a></p>
    </div>
</div>
@endsection
