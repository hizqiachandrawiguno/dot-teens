@extends('layouts.cetak', [
    'seoTitle' => 'Pertama Kali Datang? - DOT Teens GBI ERC Sawangan',
    'seoDescription' => 'Mau coba ibadah DOT Teens Minggu ini? Kasih tahu namamu, nanti ada kakak yang menyambut kamu di pintu. Minggu jam 12.00 di GBI ERC Sawangan, Depok.',
    'seoPath' => '/datang',
])
@include('partials.gaya-akun')

@php
    $tanggal = $minggu->locale('id')->translatedFormat('l, j F');
    $nama = session('tamu');
    $pesanWa = "Halo kak, aku {$nama}. Aku mau datang ibadah DOT {$tanggal}, ini pertama kalinya.";
@endphp

@section('content')
<div class="w akun">
    <div>
        @if ($nama)
            <h1 class="judul merah">Sampai<br> ketemu!</h1>
            <p class="tulis">kami tunggu di pintu ya</p>
        @else
            <h1 class="judul merah">Pertama<br> kali?</h1>
            <p class="tulis">{{ $pengajak ? "diajak {$pengajak} ya? asik, sini ikut" : 'bilang dulu, nanti ada yang nungguin' }}</p>
        @endif
        <img class="merpati" src="{{ asset('images/cetak/merpati.webp') }}" alt="" width="420" height="369">
    </div>

    <div class="lembar">
        <p class="info" style="font-size: min(27px, 5.9vw)">{{ $tanggal }}, jam 12.00</p>
        <p style="margin: 4px 0 18px">GBI ERC Sawangan, {{ \App\Support\Alamat::JALAN }}. <a href="{{ \App\Support\Alamat::peta() }}" target="_blank" rel="noopener">Lihat peta</a></p>

        @if ($nama)
            <div role="status">
                <p>Oke {{ $nama }}, namamu sudah kami catat. Pas sampai, bilang aja ke kakak di pintu kalau ini pertama kali kamu datang.</p>
                <p>Biar kami bisa balas kalau kamu mau tanya, kirim chat dulu ke WhatsApp DOT.</p>
            </div>
            <a href="https://wa.me/6285173280626?text={{ rawurlencode($pesanWa) }}" target="_blank" rel="noopener" class="tombol">Chat WhatsApp DOT</a>
            <div class="baris" style="margin-top: 6px">
                @include('partials.simpan-kalender', ['kalender' => \App\Support\Kalender::ibadah()])
                <a href="{{ route('ajak', ['nama' => $nama]) }}" class="tautan">Ajak teman juga</a>
                <a href="/#faq" class="tautan">Baca dulu yang sering ditanya</a>
            </div>
        @else
            <form action="{{ route('datang') }}" method="POST" id="formDatang">
                @csrf
                @if ($pengajak)<input type="hidden" name="ajak" value="{{ $pengajak }}">@endif
                <div class="isi">
                    <label for="name">Nama</label>
                    <input id="name" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name" required @error('name') aria-invalid="true" aria-describedby="salahNama" @enderror>
                    @error('name')<p class="salah" id="salahNama">{{ $message }}</p>@enderror
                </div>
                <div class="isi">
                    <label for="phone">Nomor WhatsApp</label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" maxlength="20" autocomplete="tel" placeholder="0812..." required @error('phone') aria-invalid="true" aria-describedby="salahWa" @enderror>
                    @error('phone')<p class="salah" id="salahWa">{{ $message }}</p>@enderror
                </div>
                <div class="isi">
                    <label for="birth_year">Tahun lahir</label>
                    <input id="birth_year" name="birth_year" value="{{ old('birth_year') }}" inputmode="numeric" pattern="[0-9]{4}" title="4 angka, contoh 2011" maxlength="4" placeholder="2011" required @error('birth_year') aria-invalid="true" aria-describedby="salahLahir" @enderror>
                    @error('birth_year')<p class="salah" id="salahLahir">{{ $message }}</p>@enderror
                </div>
                <label class="ingat setuju"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> <span>Kakak DOT boleh menghubungi aku. Kalau umurku di bawah 18, orang tuaku sudah tahu.</span></label>
                @error('consent')<p class="salah merah">{{ $message }}</p>@enderror
                <button type="submit" class="tombol">Aku mau datang</button>
            </form>
            <p class="kaki-lembar">Datamu cuma dipakai untuk menyambut kamu. <a href="/privasi">Kebijakan Privasi</a></p>
        @endif
    </div>
</div>
@endsection

@push('gaya')
    <style>
        .setuju { align-items: flex-start; margin: 4px 0 16px; font-size: 17px; line-height: 1.4; }
        .setuju input { flex: none; }
    </style>
@endpush
