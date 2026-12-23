@extends('layouts.simple', [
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

@section('content')
    <p class="page-eyebrow mb-2">Untuk Orang Tua</p>
    <h1 class="fw-bold mb-3">Bapak/Ibu, kenalan dulu dengan DOT</h1>
    <p class="page-lead">
        DRP Outstanding Teens (DOT) adalah pelayanan remaja GBI ERC Sawangan untuk anak usia SMP–SMA (12–18 tahun).
        Kami rindu remaja punya tempat yang aman dan positif untuk bertumbuh dalam iman, menemukan teman yang baik,
        dan belajar melayani.
    </p>

    <section class="info-card">
        <h2><i class="fa-regular fa-clock" aria-hidden="true"></i> Jadwal dan tempat</h2>
        <ul>
            <li><strong>Ibadah DOT:</strong> setiap Minggu pukul 12.00 WIB.</li>
            <li><strong>Tempat:</strong> GBI ERC Sawangan, Jl. Raya Muchtar, Sawangan Baru, Kec. Sawangan, Kota Depok.
                <a href="https://maps.app.goo.gl/QpW5g" target="_blank" rel="noopener">Buka di Google Maps</a>.</li>
            <li><strong>Acara khusus</strong> (ibadah spesial, retreat, dan lainnya) diumumkan di <a href="/#events">halaman Acara</a>
                beserta tanggal, jam, dan lokasinya.</li>
        </ul>
    </section>

    <section class="info-card">
        <h2><i class="fa-solid fa-people-group" aria-hidden="true"></i> Apa itu Fire Cell?</h2>
        <p>
            Fire Cell adalah kelompok kecil teman sebaya yang dikelompokkan berdasarkan tahun kelahiran. Setiap Fire Cell
            dipimpin seorang ketua dan bertemu rutin untuk sharing firman, diskusi santai, dan saling mendoakan.
            Jadwal pertemuan terbaru ada di halaman <a href="/cells">Fire Cell</a>.
        </p>
    </section>

    <section class="info-card">
        <h2><i class="fa-solid fa-user-shield" aria-hidden="true"></i> Data anak Bapak/Ibu</h2>
        <p>
            Saat mendaftar, anak di bawah 18 tahun menyatakan bahwa orang tua/wali sudah tahu dan mengizinkan.
            Data hanya dipakai pengurus DOT untuk menghubungi, memasukkan ke Fire Cell, dan pendampingan, tidak dijual
            atau dibagikan ke pihak luar. Bapak/Ibu dapat meminta melihat, memperbaiki, atau menghapus data anak kapan saja.
            Selengkapnya di <a href="/privasi">Kebijakan Privasi</a>.
        </p>
    </section>

    @if ($komitmenDisetujui || auth()->check())
        <section class="info-card {{ $komitmenDisetujui ? '' : 'draft-box' }}">
            @unless ($komitmenDisetujui)
                <p class="mb-2"><span class="draft-badge">DRAF</span>
                    <span class="small" style="color:#FCD34D;">Hanya terlihat oleh pengurus yang login. Cek dan sesuaikan dengan aturan gereja sebelum ditampilkan untuk umum.</span></p>
            @endunless
            <h2><i class="fa-solid fa-hand-holding-heart" aria-hidden="true"></i> Komitmen keamanan anak</h2>
            <ul>
                <li>Kegiatan DOT selalu didampingi pembina/pengurus dewasa.</li>
                <li>Kegiatan di luar gereja atau menginap (misalnya retreat) hanya diikuti dengan izin tertulis orang tua/wali.</li>
                <li>Pengurus berkomunikasi dengan remaja lewat grup resmi, bukan obrolan pribadi yang tertutup.</li>
                <li>Foto kegiatan yang dipublikasikan dipilih dengan sopan; orang tua boleh meminta foto anaknya diturunkan.</li>
                <li>Kekhawatiran tentang keselamatan anak bisa disampaikan langsung ke pengurus dan akan ditindaklanjuti.</li>
            </ul>
        </section>
    @endif

    <section class="info-card">
        <h2><i class="fa-solid fa-circle-question" aria-hidden="true"></i> Ada pertanyaan?</h2>
        <p>Bapak/Ibu dipersilakan menghubungi pengurus DOT, atau datang langsung saat ibadah Minggu dan menyapa tim penyambut kami.</p>
        <a class="btn-wa mt-1" href="https://wa.me/6285173280626?text=Halo%20kak,%20saya%20orang%20tua%20dan%20mau%20tanya%20tentang%20DOT%20Teens" target="_blank" rel="noopener">
            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp DOT 0851-7328-0626
        </a>
    </section>
@endsection
