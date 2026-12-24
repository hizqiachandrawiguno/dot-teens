{{--
    Kerangka semua halaman untuk pengunjung, gaya "Cetak Tangan".
    Warna, huruf, menu, dan footer cukup diubah di sini.
    Variabel:
      $seoTitle, $seoDescription, $seoPath : judul dan alamat halaman. Tanpa $seoPath halaman tidak diindeks Google (tiket, error).
      $navActive : 'home' | 'about' | 'events' | 'cells' | 'gallery' | 'faq' | 'parents'
      $ctaHref   : opsional, tujuan "Gabung Sekarang"
    Tambahan per halaman: @push('kepala'), @push('gaya'), @section('content'), @push('kotak') untuk <dialog>, @push('akhir') untuk skrip
--}}
@php
    $natal = require resource_path('data/natal.php');
    $navActive = $navActive ?? '';
    $onHome = $navActive === 'home';
    $keBeranda = fn ($id) => ($onHome ? '' : '/') . '#' . $id;
    $menuUtama = [
        ['home', 'Beranda', '/'],
        ['about', 'Tentang', '/about'],
        ['events', 'Acara', $keBeranda('events')],
        ['cells', 'Fire Cell', $onHome ? '#cells' : '/cells'],
        ['gallery', 'Galeri', $onHome ? '#gallery' : '/gallery'],
        ['faq', 'FAQ', $keBeranda('faq')],
        ['parents', 'Orang Tua', '/orang-tua'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>{{ $seoTitle }}</title>
    @if (! empty($seoPath))
        @include('partials.seo', ['title' => $seoTitle, 'description' => $seoDescription, 'path' => $seoPath])
    @else
        <meta name="robots" content="noindex">
    @endif
    <meta name="author" content="DOT Teens Sawangan">
    <meta name="theme-color" content="#1C1916">
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Passion+One:wght@900&family=Contrail+One&family=Reenie+Beanie&family=Karla:wght@500;700&display=swap" rel="stylesheet">
    @stack('kepala')
    <style>
        /* Gaya "Cetak Tangan": kertas krem, tinta merah, tinta hitam. Ganti warna cukup di sini. */
        :root {
            --kertas: #F2E9D4;
            --merah: #B22726;
            --tinta: #1C1916;
            --putih: #FFF8E8;
        }
        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }
        body {
            margin: 0; overflow-x: hidden; color: var(--tinta);
            background: var(--kertas) url('{{ asset('images/cetak/kertas.webp') }}') 0 0 / 1280px 900px;
            font: 500 19px/1.5 Karla, sans-serif;
        }
        main { overflow-x: clip; }
        img { max-width: 100%; height: auto; }
        a { color: inherit; text-underline-offset: 5px; }
        a:hover { color: var(--merah); }
        [hidden] { display: none !important; }
        :focus-visible { outline: 3px solid currentColor; outline-offset: 3px; }

        .w { max-width: 1280px; margin: 0 auto; padding-left: 60px; padding-right: 60px; position: relative; }
        .judul { font: 900 98px/.8 'Passion One', Impact, sans-serif; margin: 0; filter: url(#tinta); text-transform: uppercase; }
        .info { font-family: 'Contrail One', sans-serif; font-weight: 400; margin: 0; line-height: 1.12; }
        .tulis { font-family: 'Reenie Beanie', cursive; font-weight: 400; margin: 0; line-height: .98; }
        .merah { color: var(--merah); }
        .tautan { font: 700 18px/1.5 Karla, sans-serif; color: inherit; background: none; border: 0; padding: 12px 0; cursor: pointer; text-decoration: underline; text-underline-offset: 5px; }
        .tombol {
            display: inline-block; border: 0; cursor: pointer; text-decoration: none; text-align: center;
            background: var(--merah); color: var(--putih);
            font: 400 23px/1.2 'Contrail One', sans-serif; padding: 15px 28px 16px;
            clip-path: polygon(0 4%, 99% 0, 100% 94%, 1.5% 100%);
        }
        .tombol:hover { background: var(--tinta); color: var(--putih); }
        .tombol:focus-visible { outline-offset: -5px; }
        .tombol.terang { background: var(--putih); color: var(--tinta); }
        .tombol[disabled] { opacity: .6; cursor: wait; }
        .baris { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 26px; }
        .sobek { clip-path: polygon(0 14px,9% 5px,21% 17px,34% 8px,47% 18px,58% 4px,71% 15px,84% 6px,93% 13px,100% 5px,100% calc(100% - 9px),88% calc(100% - 2px),73% calc(100% - 14px),55% calc(100% - 4px),39% calc(100% - 16px),22% calc(100% - 3px),10% calc(100% - 12px),0 calc(100% - 4px)); }
        .pesan { border: 2.5px solid currentColor; padding: 14px 18px; margin: 0 0 26px; font-weight: 700; }
        .pesan ul { margin: 4px 0 0; padding-left: 20px; }
        .lompat { position: absolute; left: -999px; top: 0; z-index: 99; background: var(--tinta); color: var(--putih); padding: 12px 18px; }
        .lompat:focus { left: 0; }

        /* Kepala */
        .kepala { min-height: 118px; display: flex; justify-content: flex-end; z-index: 20; }
        .logo { position: absolute; left: 0; top: 0; width: 168px; height: 118px; background: var(--tinta); clip-path: polygon(0 0, 100% 0, 98.5% 97%, 52% 100%, 0 96%); display: flex; align-items: center; justify-content: center; }
        .logo img { width: 150px; max-width: none; }
        .menu { display: flex; align-items: center; gap: 26px; padding-top: 12px; height: 92px; font: 400 19px/1.2 'Contrail One', sans-serif; }
        .menu a { text-decoration: none; padding: 12px 0; }
        .menu a[aria-current] { text-decoration: underline; text-decoration-thickness: 3px; text-underline-offset: 7px; }
        .menu form { margin: 0; }
        .menu button { font: inherit; color: inherit; background: none; border: 0; padding: 12px 0; cursor: pointer; }
        .buka-menu { display: none; height: 48px; margin-top: 14px; padding: 0 4px; background: none; border: 0; color: inherit; font: 400 22px/1 'Contrail One', sans-serif; cursor: pointer; }

        /* Bagian merah: dipakai di beranda dan halaman lain */
        .blok-merah { background: var(--merah); color: var(--putih); padding: 100px 0 110px; }
        .blok-merah a:not(.tombol):hover { color: var(--tinta); }

        /* Potongan bersama */
        .dua { display: grid; grid-template-columns: 5fr 6fr; gap: 90px; padding-top: 90px; padding-bottom: 100px; }
        .foto-potong { display: block; width: 100%; margin-top: 38px; clip-path: polygon(0 1.5%, 47% 0, 100% 2%, 99% 60%, 100% 98%, 55% 100%, .8% 98.5%, 0 45%); }
        .tanya { padding: 22px 0; border-top: 2.5px solid var(--tinta); }
        .tanya h3 { font-size: 40px; color: var(--merah); }
        .tanya p { margin: 8px 0 0; }
        .tahun { display: flex; flex-wrap: wrap; gap: 6px 10px; margin-left: -12px; }
        .tahun button { cursor: pointer; border: 0; min-height: 56px; padding: 4px 14px; font: 400 38px/1.2 'Contrail One', sans-serif; color: var(--putih); background: transparent; clip-path: polygon(0 5%, 98% 0, 100% 93%, 2% 100%); }
        .tahun button:hover { background: rgba(28, 25, 22, .35); }
        .tahun button[aria-pressed="true"] { color: var(--merah); background: var(--putih); }
        .kelompok { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 0 40px; margin-top: 40px; min-height: 170px; align-content: start; }
        .kelompok > div, .jadwal li { border-top: 2.5px solid var(--putih); padding: 16px 0 26px; }
        .kelompok h3 { font-size: 31px; }
        .kelompok .tulis { font-size: 34px; margin-top: 8px; }
        .jadwal { list-style: none; margin: 20px 0 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 0 40px; }
        .gambar { display: block; width: 100%; padding: 0; border: 0; background: none; cursor: zoom-in; }
        .gambar img { display: block; width: 100%; }
        figcaption { font: 400 30px/1 'Reenie Beanie', cursive; margin-top: 10px; }
        .surat { max-width: 860px; margin: 0 auto 110px; padding: 45px 90px 50px; background: #FFFBF0 repeating-linear-gradient(#FFFBF0 0 43px, #B9C6CF 43px 45px); clip-path: polygon(0 .6%, 99.4% 0, 100% 99%, .5% 100%); }
        .surat h2 { font-size: 52px; line-height: 45px; }
        .surat p { font-size: 36px; line-height: 45px; margin: 45px 0; }
        .isi { margin-bottom: 22px; }
        .isi label { display: block; font: 400 20px/1.3 'Contrail One', sans-serif; }
        .isi input, .isi textarea, .isi select { width: 100%; min-height: 50px; border: 0; border-bottom: 2.5px solid var(--tinta); border-radius: 0; background: transparent; color: var(--tinta); font: 500 19px/1.4 Karla, sans-serif; padding: 8px 2px; }
        .isi ::placeholder { color: #6E675C; opacity: 1; }
        .isi small { display: block; margin-top: 4px; font-size: 16px; }
        .opsional { font: 500 16px Karla, sans-serif; }
        fieldset { border: 0; margin: 0; padding: 0; min-width: 0; }
        .join-consent { margin-bottom: 26px; }
        .join-consent .form-check { display: flex; gap: 14px; align-items: flex-start; }
        .join-consent .form-check-input { flex: none; width: 26px; height: 26px; margin: 0; accent-color: var(--merah); }
        .join-consent p { margin: 0 0 14px; }
        .kaki { background: var(--tinta); color: var(--kertas); box-shadow: 0 300px 0 var(--tinta); }
        .kaki a:hover { color: #fff; }
        .kaki .w { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 40px 60px; padding-top: 64px; padding-bottom: 60px; }
        .kaki .w > div { flex: 1 1 200px; display: flex; flex-direction: column; align-items: flex-start; }
        .kaki .w > div:first-child { flex-basis: 330px; }
        .kaki .w a { padding: 6px 0; }
        dialog { border: 0; padding: 34px 38px 38px; width: min(560px, calc(100vw - 24px)); max-height: calc(100dvh - 24px); overflow: auto; color: var(--tinta); background: #FFFBF0; }
        dialog::backdrop { background: rgba(28, 25, 22, .78); }
        dialog h2 { font-size: 34px; }
        dialog .tutup { display: flex; justify-content: flex-end; margin: -18px -14px 0 0; }
        dialog .poster-penuh { display: block; margin: 0 auto 20px; max-height: 46vh; width: auto; }

        @media (max-width: 1080px) {
            .buka-menu { display: block; }
            .menu { display: none; position: absolute; left: 0; right: 0; top: 118px; height: auto; flex-direction: column; align-items: flex-start; gap: 0; padding: 18px 60px 26px; background: var(--tinta); color: var(--putih); font-size: 25px; }
            .menu.terbuka { display: flex; }
            .menu a:hover { color: #fff; }
            .dua { gap: 50px; }
        }
        @media (max-width: 820px) {
            body { font-size: 18px; }
            .w { padding-left: 20px; padding-right: 20px; }
            .logo { width: 112px; height: 80px; }
            .logo img { width: 100px; }
            .kepala { min-height: 100px; }
            .menu { top: 80px; padding: 14px 20px 22px; }
            .dua { display: block; }
            .judul { font-size: 64px; }
            .dua { padding-top: 70px; padding-bottom: 80px; }
            .dua > div + div, .dua > form { margin-top: 34px; }
            figcaption { font-size: 26px; }
            .surat { margin: 0 20px 80px; padding: 45px 24px 50px; }
            dialog { padding: 26px 22px 28px; }
        }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
    </style>
    @if ($natal)
        {{-- Aksen Natal: tanggal tampilnya diatur di resources/data/natal.php --}}
        <style>
            .gantungan { position: absolute; left: 188px; top: 0; width: 140px; max-width: none; z-index: -1; transform-origin: 50% 0; animation: ayun 5s ease-in-out infinite alternate; pointer-events: none; }
            .kaki::before { content: ''; display: block; height: 140px; background: url('{{ asset('images/cetak/natal-untai.svg') }}') 50% 0 repeat-x; }
            .kaki .w { padding-top: 40px; }
            @keyframes ayun { from { transform: rotate(-2deg); } to { transform: rotate(2deg); } }
            /* Di layar laptop kecil menunya sudah penuh sampai dekat logo */
            @media (min-width: 1081px) and (max-width: 1279px) { .gantungan { left: 178px; width: 104px; } }
            @media (max-width: 820px) { .gantungan { left: 128px; width: 104px; } }
            @media (prefers-reduced-motion: reduce) { .gantungan { animation: none; } }
            @media print { .gantungan { display: none; } }
        </style>
    @endif
    @stack('gaya')
</head>
<body>
<a href="#konten" class="lompat">Langsung ke isi</a>
<svg aria-hidden="true" width="0" height="0" style="position: absolute"><filter id="tinta" x="-2%" y="-5%" width="104%" height="110%"><feTurbulence type="fractalNoise" baseFrequency="0.06" numOctaves="2" seed="4" result="n"/><feDisplacementMap in="SourceGraphic" in2="n" scale="1.4"/></filter></svg>

@section('kepala-halaman')
<header class="w kepala">
    <a href="/" class="logo"><img src="{{ asset('images/logo.png') }}" alt="DOT Teens, beranda" width="150" height="150"></a>
    @if ($natal)<img class="gantungan" src="{{ asset('images/cetak/natal-gantung.svg') }}" alt="" width="156" height="100">@endif
    <button type="button" class="buka-menu" aria-expanded="false" aria-controls="menu">Menu</button>
    <nav id="menu" class="menu" aria-label="Menu utama">
        @foreach ($menuUtama as [$kunci, $label, $tujuan])
            <a href="{{ $tujuan }}" @if ($navActive === $kunci) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
        @auth
            <a href="/admin/dashboard">Dashboard</a>
            <form action="{{ route('logout') }}" method="POST">@csrf<button type="submit">Keluar</button></form>
        @else
            <a href="{{ $ctaHref ?? $keBeranda('join') }}">Gabung Sekarang</a>
        @endauth
    </nav>
</header>
@show

<main id="konten">
@yield('content')
</main>

@section('kaki-halaman')
<footer class="kaki" id="lokasi">
    <div class="w">
        <div>
            <p class="info" style="font-size: 29px; margin-bottom: 10px">DOT Room, GBI ERC Sawangan</p>
            <p style="margin: 0 0 8px">{{ \App\Support\Alamat::JALAN }},<br>{{ \App\Support\Alamat::KOTA }} {{ \App\Support\Alamat::KODE_POS }}</p>
            <a href="{{ \App\Support\Alamat::peta() }}" target="_blank" rel="noopener"><strong>Buka di Google Maps</strong></a>
        </div>
        <div>
            <a href="https://wa.me/6285173280626" target="_blank" rel="noopener">WhatsApp 0851-7328-0626</a>
            <a href="https://instagram.com/dot_teens" target="_blank" rel="noopener">Instagram @dot_teens</a>
            <a href="https://tiktok.com/@dot_teens" target="_blank" rel="noopener">TikTok @dot_teens</a>
        </div>
        <div>
            <a href="/orang-tua">Untuk orang tua</a>
            <a href="/about">Cerita DOT dan pengurusnya</a>
            <a href="/ajak">Ajak teman</a>
            <a href="/twibbon">Twibbon</a>
            <a href="/privasi">Kebijakan Privasi</a>
            @auth
                <a href="/admin/dashboard">Dashboard</a>
            @else
                <a href="/login">Login pengurus</a>
            @endauth
        </div>
    </div>
</footer>
@show

@stack('kotak')
<script>
// Menu di HP
const menu = document.getElementById('menu'), bukaMenu = document.querySelector('.buka-menu');
const aturMenu = (buka) => {
    menu.classList.toggle('terbuka', buka);
    bukaMenu.setAttribute('aria-expanded', buka);
    bukaMenu.textContent = buka ? 'Tutup' : 'Menu';
};
bukaMenu.addEventListener('click', () => aturMenu(!menu.classList.contains('terbuka')));
menu.addEventListener('click', (e) => { if (e.target.closest('a')) aturMenu(false); });

// Kotak: buka, tutup lewat klik di luar
const bukaKotak = (id) => { document.querySelectorAll('dialog[open]').forEach((d) => d.close()); document.getElementById(id).showModal(); };
document.querySelectorAll('dialog').forEach((d) => d.addEventListener('mousedown', (e) => {
    const r = d.getBoundingClientRect();
    if (e.target === d && (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom)) d.close();
}));
document.querySelectorAll('[data-buka]').forEach((b) => b.addEventListener('click', () => bukaKotak(b.dataset.buka)));

// Setelah mengirim form, langsung tunjukkan pesannya
const pesanForm = document.querySelector('[data-pesan]');
if (pesanForm) {
    const lihat = () => pesanForm.scrollIntoView({ block: 'center', behavior: 'instant' });
    lihat();
    addEventListener('load', lihat); // ulangi setelah foto dan huruf selesai dimuat
}
</script>
@stack('akhir')
</body>
</html>
