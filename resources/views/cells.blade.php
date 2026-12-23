@extends('layouts.cetak', [
    'seoTitle' => 'Jadwal Fire Cell Teens - DOT GBI ERC Sawangan',
    'seoDescription' => 'Jadwal pertemuan Fire Cell (kelompok sel) DOT Teens GBI ERC Sawangan untuk SMP-SMA, dikelompokkan per tahun kelahiran. Cek jadwal terdekat dan hubungi leader-nya via WhatsApp.',
    'seoPath' => '/cells',
    'navActive' => 'cells',
    'ctaHref' => '#join-cell',
])

{{-- Nama, ketua, tahun, dan cerita tiap Fire Cell diubah di resources/data/firecell.php --}}
@php
    $fireCells = require resource_path('data/firecell.php');
    $tahunLahir = collect($fireCells)->pluck('tahun')->flatten()->unique()->sort()->values();
    $lahir = fn ($cell) => 'lahir ' . implode(' - ', $cell['tahun']);
@endphp

@push('gaya')
    <style>
        /* Merahnya mulai dari ujung atas layar, jadi hanya bawahnya yang sobek */
        .cari { padding-top: 150px; margin-top: -118px; clip-path: polygon(0 0,100% 0,100% calc(100% - 9px),88% calc(100% - 2px),73% calc(100% - 14px),55% calc(100% - 4px),39% calc(100% - 16px),22% calc(100% - 3px),10% calc(100% - 12px),0 calc(100% - 4px)); }
        .cari .judul { font-size: min(11.4vw, 146px); }
        .kepala { color: var(--putih); }
        .menu a:hover { color: var(--tinta); }
        .kelompok { grid-template-columns: repeat(3, 1fr); min-height: 0; }
        .kelompok > div { display: flex; flex-direction: column; align-items: flex-start; }
        .kelompok p { margin: 8px 0 0; }
        .kelompok .baris { margin-top: auto; padding-top: 6px; }
        .kumpul { padding-top: 90px; padding-bottom: 90px; }
        .kumpul .jadwal { margin-top: 34px; }
        .kumpul .jadwal li { border-color: var(--tinta); }
        #join-cell { border-top: 2.5px solid var(--tinta); }
        #join-cell .dua { padding-bottom: 110px; }
        @media (max-width: 1080px) {
            .kelompok { grid-template-columns: 1fr 1fr; }
            .menu a:hover { color: #fff; }
        }
        @media (max-width: 820px) {
            .cari { padding-top: 116px; margin-top: -100px; padding-bottom: 80px; }
            .cari .judul { font-size: 11.2vw; }
            .kelompok { grid-template-columns: 1fr; }
            .kumpul .judul { font-size: min(15vw, 64px); }
            .kumpul { padding-top: 70px; padding-bottom: 70px; }
        }
    </style>
@endpush

@section('content')
<section class="sobek blok-merah cari">
    <div class="w">
        <h1 class="judul">Teman<br>seangkatanmu</h1>
        <p style="margin: 30px 0 26px; max-width: 560px">Fire Cell itu kelompok kecil yang dibagi menurut tahun lahir. Ketemu rutin buat sharing firman, ngobrol, dan saling mendoakan. Pilih tahun lahirmu.</p>
        <div class="tahun" role="group" aria-label="Tahun lahir">
            <button type="button" data-tahun="semua" aria-pressed="true">Semua</button>
            @foreach ($tahunLahir as $tahun)
                <button type="button" data-tahun="{{ $tahun }}" aria-pressed="false">{{ $tahun }}</button>
            @endforeach
        </div>
        <div class="kelompok" aria-live="polite">
            @foreach ($fireCells as $cell)
                <div data-untuk="{{ implode(' ', $cell['tahun']) }}">
                    <h2 class="info" style="font-size: 31px">{{ $cell['nama'] }}</h2>
                    <p class="tulis">bareng {{ $cell['ketua'] }}</p>
                    <p><strong>{{ ucfirst($lahir($cell)) }}.</strong> {{ $cell['cerita'] }}</p>
                    <div class="baris">
                        <a href="#join-cell" class="tautan" data-pilih="{{ $cell['nama'] }}">Aku mau masuk sini</a>
                        <a href="https://wa.me/6285173280626?text={{ rawurlencode('Halo ' . $cell['ketua'] . '! Aku mau kenalan dan tanya jadwal kumpul Fire Cell ' . $cell['nama'] . '.') }}" target="_blank" rel="noopener" class="tautan" aria-label="Tanya dulu lewat WhatsApp tentang {{ $cell['nama'] }}">Tanya dulu</a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="w kumpul">
    <h2 class="judul">Kumpul<br>berikutnya</h2>
    @if (count($cellSchedules) > 0)
        @include('partials.jadwal-cell')
    @else
        <p class="tulis" style="font-size: 40px; margin-top: 34px">jadwal minggu ini belum ditulis</p>
        <p style="margin: 14px 0 0">Ketua Fire Cell masih menyusunnya. Mau tahu duluan? <a href="https://wa.me/6285173280626?text=Halo%20kak,%20aku%20mau%20tanya%20jadwal%20Fire%20Cell%20DOT" target="_blank" rel="noopener"><strong>Chat kakak DOT</strong></a></p>
    @endif
</section>

<section id="join-cell">
    <div class="w dua">
        <div>
            <h2 class="judul merah">Masuk<br>Fire Cell</h2>
            <p style="margin: 30px 0 0; max-width: 420px">Isi datamu. Belum tahu mau masuk yang mana? Kosongkan saja, nanti kakak pengurus yang carikan sesuai tahun lahirmu.</p>
        </div>
        <div>
            @if (session('join_success'))
                <div class="pesan" role="status" data-pesan>{{ session('join_success') }}</div>
            @endif
            @if (session('error'))
                <div class="pesan merah" role="alert" data-pesan>{{ session('error') }}</div>
            @endif
            @if ($errors->hasAny(['name', 'phone_number', 'birth_date', 'consent']))
                <div class="pesan merah" data-pesan>@include('partials.form-errors')</div>
            @endif
            <form action="{{ route('join.submit') }}" method="POST" id="joinCellForm">
                @csrf
                <div class="isi"><label for="cNama">Nama lengkap</label><input id="cNama" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required></div>
                <div class="isi"><label for="cWa">Nomor WhatsApp</label><input id="cWa" name="phone_number" type="tel" value="{{ old('phone_number') }}" autocomplete="tel" maxlength="20" placeholder="0812..." required></div>
                <div class="isi"><label for="cLahir">Tanggal lahir</label><input id="cLahir" name="birth_date" type="date" value="{{ old('birth_date') }}" autocomplete="bday" required></div>
                <div class="isi"><label for="cCell">Fire Cell</label>
                    <select id="cCell" name="fire_cell">
                        <option value="">Belum tahu, carikan saja</option>
                        @foreach ($fireCells as $cell)
                            <option value="{{ $cell['nama'] }}" @selected(old('fire_cell') === $cell['nama'])>{{ $cell['nama'] }} ({{ $lahir($cell) }})</option>
                        @endforeach
                    </select></div>
                <div class="isi"><label for="cAlamat">Alamat <span class="opsional">(boleh kosong)</span></label><textarea id="cAlamat" name="address" rows="2" autocomplete="street-address" placeholder="Contoh: Sawangan Permai">{{ old('address') }}</textarea></div>
                @include('partials.join-consent', ['id' => 'joinConsentCell'])
                <button type="submit" class="tombol">Kirim</button>
            </form>
        </div>
    </div>
</section>
@endsection

@push('akhir')
@include('partials.pilih-tahun')
<script>
// "Aku mau masuk sini" langsung memilihkan Fire Cell di form
document.querySelectorAll('[data-pilih]').forEach((a) => a.addEventListener('click', () => { document.getElementById('cCell').value = a.dataset.pilih; }));
</script>
@endpush
