@extends('layouts.cetak', [
    'seoTitle' => 'Untuk Orang Tua - DOT Teens GBI ERC Sawangan',
    'seoDescription' => 'Informasi untuk orang tua tentang DRP Outstanding Teens (DOT) GBI ERC Sawangan: jadwal ibadah remaja, Fire Cell, kegiatan, data anak, dan kontak pengurus.',
    'seoPath' => '/orang-tua',
    'navActive' => 'parents',
])

{{--
    Halaman "Untuk Orang Tua".
    Bagian "Komitmen keamanan anak" masih DRAF: hanya tampil untuk pengurus yang login.
    Setelah pengurus menyetujui isinya, ubah $komitmenDisetujui menjadi true agar tampil untuk umum.
--}}
@php $komitmenDisetujui = false; @endphp

@push('gaya') @include('partials.gaya-baca') @endpush

@section('content')
<div class="w baca">
    <header class="pembuka">
        <div>
            <h1 class="judul merah">Untuk<br>Orang Tua</h1>
            <p class="tulis">Bapak/Ibu, kenalan dulu dengan DOT</p>
            <p>
                DRP Outstanding Teens (DOT) adalah pelayanan remaja GBI ERC Sawangan untuk anak usia SMP–SMA (12–18 tahun).
                Kami rindu remaja punya tempat yang aman dan positif untuk bertumbuh dalam iman, menemukan teman yang baik,
                dan belajar melayani.
            </p>
        </div>
        <img class="foto-potong" src="{{ asset('images/cetak/lingkar.webp') }}" alt="Anak-anak DOT berdoa bersama di ruangan DOT" width="1200" height="635">
    </header>

    <section class="bab">
        <h2 class="info">Jadwal dan tempat</h2>
        <div>
            <ul>
                <li><strong>Ibadah DOT:</strong> setiap Minggu pukul 12.00 WIB.</li>
                <li><strong>Tempat:</strong> GBI ERC Sawangan, {{ \App\Support\Alamat::LENGKAP }}.
                    <a href="{{ \App\Support\Alamat::PETA }}" target="_blank" rel="noopener">Buka di Google Maps</a>.</li>
                <li><strong>Acara khusus</strong> (ibadah spesial, retreat, dan lainnya) diumumkan di <a href="/#events">halaman Acara</a>
                    beserta tanggal, jam, dan lokasinya.</li>
            </ul>
        </div>
    </section>

    <section class="bab">
        <h2 class="info">Apa itu Fire Cell?</h2>
        <div>
            <p>
                Fire Cell adalah kelompok kecil teman sebaya yang dikelompokkan berdasarkan tahun kelahiran. Setiap Fire Cell
                dipimpin seorang ketua dan bertemu rutin untuk sharing firman, diskusi santai, dan saling mendoakan.
                Jadwal pertemuan terbaru ada di halaman <a href="/cells">Fire Cell</a>.
            </p>
        </div>
    </section>

    <section class="bab">
        <h2 class="info">Data anak Bapak/Ibu</h2>
        <div>
            <p>
                Saat mendaftar, anak di bawah 18 tahun menyatakan bahwa orang tua/wali sudah tahu dan mengizinkan.
                Yang ditanyakan antara lain alamat, kelas dan sekolah, serta nomor Bapak/Ibu, diisi saat anak pertama kali absen di gereja.
                Data hanya dipakai pengurus DOT untuk menghubungi, memasukkan ke Fire Cell, dan pendampingan, tidak dijual
                atau dibagikan ke pihak luar. Bapak/Ibu dapat meminta melihat, memperbaiki, atau menghapus data anak kapan saja.
                Selengkapnya di <a href="/privasi">Kebijakan Privasi</a>.
            </p>
        </div>
    </section>

    @if ($komitmenDisetujui || auth()->check())
        <section class="bab {{ $komitmenDisetujui ? '' : 'draf' }}">
            @unless ($komitmenDisetujui)
                <p class="pesan">DRAF. Hanya terlihat oleh pengurus yang login. Cek dan sesuaikan dengan aturan gereja sebelum ditampilkan untuk umum.</p>
            @endunless
            <h2 class="info">Komitmen keamanan anak</h2>
            <div>
                <ul>
                    <li>Kegiatan DOT selalu didampingi pembina/pengurus dewasa.</li>
                    <li>Kegiatan di luar gereja atau menginap (misalnya retreat) hanya diikuti dengan izin tertulis orang tua/wali.</li>
                    <li>Pengurus berkomunikasi dengan remaja lewat grup resmi, bukan obrolan pribadi yang tertutup.</li>
                    <li>Foto kegiatan yang dipublikasikan dipilih dengan sopan; orang tua boleh meminta foto anaknya diturunkan.</li>
                    <li>Kekhawatiran tentang keselamatan anak bisa disampaikan langsung ke pengurus dan akan ditindaklanjuti.</li>
                </ul>
            </div>
        </section>
    @endif

    <section class="bab">
        <h2 class="info">Ada pertanyaan?</h2>
        <div>
            <p>Bapak/Ibu dipersilakan menghubungi pengurus DOT, atau datang langsung saat ibadah Minggu dan menyapa tim penyambut kami.</p>
            <a class="tombol" href="https://wa.me/6285173280626?text=Halo%20kak,%20saya%20orang%20tua%20dan%20mau%20tanya%20tentang%20DOT%20Teens" target="_blank" rel="noopener">WhatsApp DOT <span style="white-space: nowrap">0851-7328-0626</span></a>
        </div>
    </section>
</div>
@endsection
