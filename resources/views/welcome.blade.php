<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DOT Teens | GBI ERC Sawangan - Fun Disciples, Fun Community</title>
    @include('partials.seo', ['title' => 'DOT Teens | GBI ERC Sawangan - Fun Disciples, Fun Community', 'description' => 'Komunitas anak muda DRP Outstanding Teens (DOT) GBI ERC Sawangan. Ibadah seru, 9 Fire Cell (kelompok sebaya), teman suportif, dan ruang bertumbuh bareng Kristus!', 'path' => '/'])
    @include('partials.jsonld-home')

    <meta name="author" content="DOT Teens Sawangan">
    <meta name="theme-color" content="#1C1916">
    <link rel="icon" href="{{ asset('images/logo.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Passion+One:wght@900&family=Contrail+One&family=Reenie+Beanie&family=Karla:wght@500;700&display=swap" rel="stylesheet">
    <link rel="preload" as="image" href="{{ asset('images/cetak/geng.webp') }}">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>

    <style>
        /* Gaya "Cetak Tangan": kertas krem, tinta merah, tinta hitam. Ganti warna cukup di sini. */
        :root {
            --kertas: #F2E9D4;
            --merah: #B22726;
            --tinta: #1C1916;
            --putih: #FFF8E8;
            /* dibaca oleh partials/join-consent */
            --consent-bg: transparent;
            --consent-border: transparent;
            --consent-pad: 0;
            --consent-text: var(--tinta);
            --consent-link: var(--merah);
            --consent-error: var(--merah);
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
        .menu form { margin: 0; }
        .menu button { font: inherit; color: inherit; background: none; border: 0; padding: 12px 0; cursor: pointer; }
        .buka-menu { display: none; height: 48px; margin-top: 14px; padding: 0 4px; background: none; border: 0; color: inherit; font: 400 22px/1 'Contrail One', sans-serif; cursor: pointer; }

        /* Pembuka */
        #home .judul { font-size: min(13.1vw, 168px); line-height: .76; padding-top: 24px; white-space: nowrap; }
        #home .judul > span { display: block; }
        #home .judul .menjorok { margin-left: .55em; }
        #home .merpati { display: none; }
        .panggung { display: grid; grid-template-columns: 352px minmax(0, 1fr); align-items: end; margin-top: -52px; position: relative; }
        .ajakan { padding-bottom: 34px; }
        .ajakan .info { font-size: 31px; }
        .ajakan .cerita { margin: 16px 0 24px; }
        .ajakan .tulis { font-size: 34px; margin-top: 22px; white-space: nowrap; transform: rotate(-2deg); }
        .geng { position: relative; }
        .geng .orang { position: relative; display: block; width: 104%; max-width: none; }
        .geng .titik { position: absolute; right: -170px; top: -20px; width: 66%; max-width: none; }

        /* Baru pertama kali */
        #faq { border-top: 2.5px solid var(--tinta); }
        .dua { display: grid; grid-template-columns: 5fr 6fr; gap: 90px; padding-top: 90px; padding-bottom: 100px; }
        .foto-potong { display: block; width: 100%; margin-top: 38px; clip-path: polygon(0 1.5%, 47% 0, 100% 2%, 99% 60%, 100% 98%, 55% 100%, .8% 98.5%, 0 45%); }
        .tanya { padding: 22px 0; border-top: 2.5px solid var(--tinta); }
        .tanya h3 { font-size: 40px; color: var(--merah); }
        .tanya p { margin: 8px 0 0; }

        /* Fire Cell */
        #cells { background: var(--merah); color: var(--putih); padding: 100px 0 110px; }
        #cells a:not(.tombol):hover { color: var(--tinta); }
        #cells .judul { font-size: min(11.4vw, 146px); }
        .tahun { display: flex; flex-wrap: wrap; gap: 6px 10px; margin-left: -12px; }
        .tahun button { cursor: pointer; border: 0; min-height: 56px; padding: 4px 14px; font: 400 38px/1.2 'Contrail One', sans-serif; color: var(--putih); background: transparent; clip-path: polygon(0 5%, 98% 0, 100% 93%, 2% 100%); }
        .tahun button:hover { background: rgba(28, 25, 22, .35); }
        .tahun button[aria-pressed="true"] { color: var(--merah); background: var(--putih); }
        .kelompok { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 0 40px; margin-top: 40px; min-height: 170px; align-content: start; }
        .kelompok > div, .jadwal li { border-top: 2.5px solid var(--putih); padding: 16px 0 26px; }
        .kelompok h3 { font-size: 31px; }
        .kelompok .tulis { font-size: 34px; margin-top: 8px; }
        .jadwal { list-style: none; margin: 20px 0 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 0 40px; }

        /* Mading */
        .mading { padding-top: 100px; padding-bottom: 110px; }
        .mading .judul { font-size: min(18vw, 116px); }
        .poster { display: grid; grid-template-columns: repeat(12, 1fr); gap: 60px 30px; margin-top: 40px; align-items: start; }
        .poster article { grid-column: span 4; }
        .poster article:first-child { grid-column: span 7; display: grid; grid-template-columns: 3fr 2fr; gap: 30px; align-items: end; }
        .poster article:nth-child(2) { grid-column: 9 / span 4; }
        .poster article:nth-child(even) .gambar { transform: rotate(1.4deg); }
        .poster .tanpa-poster:first-child { grid-template-columns: 1fr; }
        .gambar { display: block; width: 100%; padding: 0; border: 0; background: none; cursor: zoom-in; }
        .gambar img { display: block; width: 100%; }
        .poster h3 { font-size: 32px; margin-top: 16px; }
        .poster p { margin: 10px 0 0; }
        .poster .tombol { margin-top: 18px; }

        /* Doa pagi */
        #devotion { background: var(--tinta); color: var(--kertas); display: grid; grid-template-columns: 1fr 1fr; }
        #devotion > img { width: 100%; height: 100%; min-height: 330px; object-fit: cover; display: block; }
        #devotion a:not(.tombol):hover, #devotion .tautan:hover { color: #fff; }
        #devotion .tombol:hover { background: var(--putih); color: var(--tinta); }
        .pagi { padding: 90px 60px 100px 80px; max-width: 640px; }
        .pagi .judul { font-size: min(20vw, 128px); }
        .pagi blockquote { margin: 50px 0 0; }
        .pagi blockquote .tulis { font-size: 36px; }

        /* Foto */
        #gallery { padding-top: 100px; padding-bottom: 90px; }
        .album { display: grid; grid-template-columns: 8fr 5fr; gap: 34px; align-items: end; }
        .album .judul { font-size: 94px; margin: 0 0 30px; }
        .album figure, .album-lain figure { margin: 0; }
        .album .kecil { width: 78%; }
        .album-lain { display: grid; grid-template-columns: repeat(4, 1fr); gap: 30px; margin-top: 34px; align-items: start; }
        figcaption { font: 400 30px/1 'Reenie Beanie', cursive; margin-top: 10px; }

        /* Pokok doa */
        .surat { max-width: 860px; margin: 0 auto 110px; padding: 45px 90px 50px; background: #FFFBF0 repeating-linear-gradient(#FFFBF0 0 43px, #B9C6CF 43px 45px); clip-path: polygon(0 .6%, 99.4% 0, 100% 99%, .5% 100%); }
        .surat h2 { font-size: 52px; line-height: 45px; }
        .surat p { font-size: 36px; line-height: 45px; margin: 45px 0; }

        /* Isian */
        .isi { margin-bottom: 22px; }
        .isi label { display: block; font: 400 20px/1.3 'Contrail One', sans-serif; }
        .isi input, .isi textarea, .isi select { width: 100%; min-height: 50px; border: 0; border-bottom: 2.5px solid var(--tinta); border-radius: 0; background: transparent; color: var(--tinta); font: 500 19px/1.4 Karla, sans-serif; padding: 8px 2px; }
        .isi ::placeholder { color: #6E675C; opacity: 1; }
        .isi small { display: block; margin-top: 4px; font-size: 16px; }
        .opsional { font: 500 16px Karla, sans-serif; }
        #join { border-top: 2.5px solid var(--tinta); }
        #join .dua { grid-template-columns: 6fr 5fr; gap: 80px; padding-bottom: 110px; }
        #join .judul { font-size: min(20vw, 140px); }
        fieldset { border: 0; margin: 0; padding: 0; min-width: 0; }
        .join-consent { margin-bottom: 26px; }
        .join-consent .form-check { display: flex; gap: 14px; align-items: flex-start; }
        .join-consent .form-check-input { flex: none; width: 26px !important; height: 26px !important; margin: 0 !important; accent-color: var(--merah); }
        .join-consent p { margin: 0 0 14px; }

        /* Kaki */
        .kaki { background: var(--tinta); color: var(--kertas); }
        .kaki a:hover { color: #fff; }
        .kaki .w { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 40px 60px; padding-top: 64px; padding-bottom: 60px; }
        .kaki .w > div { flex: 1 1 200px; display: flex; flex-direction: column; align-items: flex-start; }
        .kaki .w > div:first-child { flex-basis: 330px; }
        .kaki .w a { padding: 6px 0; }

        /* Kotak yang muncul di atas halaman */
        dialog { border: 0; padding: 34px 38px 38px; width: min(560px, calc(100vw - 24px)); max-height: calc(100dvh - 24px); overflow: auto; color: var(--tinta); background: #FFFBF0; }
        dialog::backdrop { background: rgba(28, 25, 22, .78); }
        dialog h2 { font-size: 34px; }
        dialog .tutup { display: flex; justify-content: flex-end; margin: -18px -14px 0 0; }
        dialog .poster-penuh { display: block; margin: 0 auto 20px; max-height: 46vh; width: auto; }
        #kotakFoto { width: fit-content; max-width: calc(100vw - 24px); }
        #kotakFoto img { display: block; max-height: 74vh; width: auto; margin: 0 auto; }
        #qr { background: #fff; padding: 16px; width: fit-content; margin: 18px auto; }
        #tiketMelayang { position: fixed; left: 14px; bottom: 14px; z-index: 30; max-width: calc(100vw - 28px); font-size: 19px; padding: 12px 20px 13px; background: var(--tinta); }
        #tiketMelayang:hover { background: var(--merah); }

        @media (max-width: 1080px) {
            .buka-menu { display: block; }
            .menu { display: none; position: absolute; left: 0; right: 0; top: 118px; height: auto; flex-direction: column; align-items: flex-start; gap: 0; padding: 18px 60px 26px; background: var(--tinta); color: var(--putih); font-size: 25px; }
            .menu.terbuka { display: flex; }
            .menu a:hover { color: #fff; }
            .dua, #join .dua { gap: 50px; }
            .panggung { grid-template-columns: 330px minmax(0, 1fr); margin-top: 0; }
        }
        @media (max-width: 820px) {
            body { font-size: 18px; }
            .w { padding-left: 20px; padding-right: 20px; }
            .logo { width: 112px; height: 80px; }
            .logo img { width: 100px; }
            .kepala { min-height: 100px; }
            .menu { top: 80px; padding: 14px 20px 22px; }
            #home { padding: 0; }
            #home .judul { padding: 14px 20px 0; font-size: 24vw; line-height: .75; }
            #home .judul .menjorok { margin-left: 0; }
            #home .judul .siang { display: block; }
            #home .merpati { display: block; position: absolute; left: 58vw; top: 31vw; width: 36vw; transform: rotate(6deg); }
            .panggung { display: flex; flex-direction: column-reverse; align-items: stretch; margin-top: 6px; overflow: hidden; }
            .geng .orang { width: calc(100% + 18px); margin-left: -14px; }
            .geng .titik { right: -80px; }
            .ajakan { background: var(--tinta); color: var(--putih); padding: 24px 20px 34px; position: relative; }
            .ajakan a:not(.tombol):hover { color: #fff; }
            .ajakan .info { font-size: 25px; }
            .ajakan .info br, .ajakan .tulis br { display: none; }
            .ajakan .cerita { margin: 10px 0 18px; }
            .ajakan .tulis { font-size: 30px; white-space: normal; transform: none; margin-top: 14px; }
            .dua, #join .dua, .album, .poster, #devotion, .poster article:first-child { display: block; }
            .judul { font-size: 64px; }
            .dua { padding-top: 70px; padding-bottom: 80px; }
            .dua > div + div, .dua > form { margin-top: 34px; }
            #cells .judul { font-size: 18vw; }
            .poster article { margin-bottom: 54px; }
            .poster article:nth-child(even) { width: 84%; margin-left: auto; }
            .mading { padding-top: 80px; padding-bottom: 50px; }
            .pagi { padding: 70px 20px 84px; }
            .album .judul { font-size: 64px; margin: 30px 0; }
            .album-lain { grid-template-columns: 1fr 1fr; gap: 24px 16px; }
            figcaption { font-size: 26px; }
            .surat { margin: 0 20px 80px; padding: 45px 24px 50px; }
            dialog { padding: 26px 22px 28px; }
        }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
    </style>
</head>
<body>
@php
    // Poster acara: cari di folder upload admin dulu, lalu di folder gambar bawaan.
    $posterUrl = function ($event) {
        foreach (['uploads/events/', 'images/'] as $folder) {
            if ($event->image && file_exists(public_path($folder . $event->image))) {
                return asset($folder . $event->image);
            }
        }
        return stripos($event->title, 'Revival') !== false ? asset('images/drn.jpeg') : null;
    };
    $tanggal = fn ($date, $format = 'l, d F Y') => \Carbon\Carbon::parse($date)->locale('id')->translatedFormat($format);

    $fireCells = require resource_path('data/firecell.php');
    $tahunLahir = collect($fireCells)->pluck('tahun')->flatten()->unique()->sort()->values();
    $tahunAwal = $tahunLahir->contains(2010) ? 2010 : $tahunLahir->first();

    $dailyVerses = [
        ['verse' => 'Jangan seorang pun menganggap engkau rendah karena engkau muda. Jadilah teladan bagi orang-orang percaya, dalam perkataanmu, dalam tingkah lakumu, dalam kasihmu, dalam kesetiaanmu dan dalam kesucianmu.', 'ref' => '1 Timotius 4:12', 'theme' => 'Identitas Remaja'],
        ['verse' => 'Segala perkara dapat kutanggung di dalam Dia yang memberi kekuatan kepadaku.', 'ref' => 'Filipi 4:13', 'theme' => 'Kekuatan & Keberanian'],
        ['verse' => 'Sebab Aku ini mengetahui rancangan-rancangan apa yang ada pada-Ku mengenai kamu, demikianlah firman TUHAN, yaitu rancangan damai sejahtera dan bukan rancangan kecelakaan, untuk memberikan kepadamu hari depan yang penuh harapan.', 'ref' => 'Yeremia 29:11', 'theme' => 'Masa Depan'],
        ['verse' => 'Firman-Mu itu pelita bagi kakiku dan terang bagi jalanku.', 'ref' => 'Mazmur 119:105', 'theme' => 'Arah Hidup'],
        ['verse' => 'Tetapi orang-orang yang menanti-nantikan TUHAN mendapat kekuatan baru: mereka seumpama rajawali yang naik terbang dengan kekuatan sayapnya; mereka berlari dan tidak menjadi lesu, mereka berjalan dan tidak menjadi lelah.', 'ref' => 'Yesaya 40:31', 'theme' => 'Kekuatan Baru'],
        ['verse' => 'Percayalah kepada TUHAN dengan segenap hatimu, dan janganlah bersandar kepada pengertianmu sendiri. Akuilah Dia dalam segala lakumu, maka Ia akan meluruskan jalanmu.', 'ref' => 'Amsal 3:5-6', 'theme' => 'Hikmat & Ketaatan'],
        ['verse' => 'Jika Allah di pihak kita, siapakah yang akan melawan kita?', 'ref' => 'Roma 8:31', 'theme' => 'Kemenangan']
        ];
    $todayVerse = $dailyVerses[date('z') % count($dailyVerses)];
    $shareText = "Ayat Hari Ini dari DOT Teens:\n\n\"" . $todayVerse['verse'] . "\"\n(" . $todayVerse['ref'] . ")\n\nhttps://dotsawangan.com";
@endphp

<a href="#konten" class="lompat">Langsung ke isi</a>
<svg aria-hidden="true" width="0" height="0" style="position: absolute"><filter id="tinta" x="-2%" y="-5%" width="104%" height="110%"><feTurbulence type="fractalNoise" baseFrequency="0.06" numOctaves="2" seed="4" result="n"/><feDisplacementMap in="SourceGraphic" in2="n" scale="1.4"/></filter></svg>

<header class="w kepala">
    <a href="/" class="logo"><img src="{{ asset('images/logo.png') }}" alt="DOT Teens, beranda" width="150" height="150"></a>
    <button type="button" class="buka-menu" aria-expanded="false" aria-controls="menu">Menu</button>
    <nav id="menu" class="menu" aria-label="Menu utama">
        <a href="/" aria-current="page">Beranda</a>
        <a href="/about">Tentang</a>
        <a href="#events">Acara</a>
        <a href="#cells">Fire Cell</a>
        <a href="#gallery">Galeri</a>
        <a href="#faq">FAQ</a>
        <a href="/orang-tua">Orang Tua</a>
        @auth
            <a href="/admin/dashboard">Dashboard</a>
            <form action="{{ route('logout') }}" method="POST">@csrf<button type="submit">Keluar</button></form>
        @else
            <a href="#join">Gabung Sekarang</a>
        @endauth
    </nav>
</header>

<main id="konten">

<section id="home" class="w">
    <h1 class="judul merah"><span>Minggu <span class="siang">siang</span></span><span class="menjorok">Kita <span class="siang">kumpul</span></span></h1>
    <img class="merpati" src="{{ asset('images/cetak/merpati.webp') }}" alt="" width="420" height="369">
    <div class="panggung">
        <div class="ajakan">
            <p class="info">Jam 12.00,<br> GBI ERC Sawangan</p>
            <p class="cerita">Kami anak-anak SMP dan SMA. Ibadah bareng tiap Minggu, lalu ketemu lagi di Fire Cell buat ngobrol, makan, dan saling mendoakan.</p>
            <div class="baris">
                <a href="#join" class="tombol">Aku mau ikut</a>
                <a href="https://maps.app.goo.gl/QpW5g" target="_blank" rel="noopener" class="tautan">Lihat peta</a>
            </div>
            <p class="tulis">datang sendirian? gapapa,<br> nanti disambut di pintu</p>
        </div>
        <div class="geng">
            <img class="titik" src="{{ asset('images/cetak/titik.webp') }}" alt="" width="700" height="700">
            <img class="orang" src="{{ asset('images/cetak/geng.webp') }}" alt="Empat anak DOT di panggung ibadah" width="1400" height="876" fetchpriority="high">
        </div>
    </div>
</section>

<section id="faq">
    <div class="w dua">
        <div>
            <h2 class="judul">Baru<br>pertama<br>kali?</h2>
            <img class="foto-potong" src="{{ asset('images/cetak/nyanyi.webp') }}" alt="Anak DOT menyanyi saat ibadah" width="900" height="627" loading="lazy">
            <p class="tulis" style="font-size: 32px; margin-top: 12px">waktu pujian, ruangan DOT</p>
        </div>
        <div>
            {{-- Isi tanya jawab diubah di resources/data/faq.php --}}
            @foreach ($faqs as $faq)
                <div class="tanya">
                    <h3 class="tulis">{{ $faq['q'] }}</h3>
                    <p>{{ $faq['a'] }}</p>
                </div>
            @endforeach
            <p class="tanya" style="margin: 0">Masih ada yang mau ditanya? <a href="https://wa.me/6285173280626?text=Halo%20kak,%20aku%20mau%20tanya%20info%20ibadah%20DOT%20Teens%20dong!" target="_blank" rel="noopener"><strong>Chat kakak DOT di WhatsApp</strong></a></p>
        </div>
    </div>
</section>

<section id="cells" class="sobek">
    <div class="w">
        <h2 class="judul">Kamu lahir<br>tahun berapa?</h2>
        <p style="margin: 30px 0 26px; max-width: 540px">Fire Cell dibagi menurut tahun lahir, jadi kamu ngobrol dengan teman yang seumuran. Pilih tahunmu.</p>
        {{-- Nama, ketua, dan tahun diubah di resources/data/firecell.php --}}
        <div class="tahun" role="group" aria-label="Tahun lahir">
            @foreach ($tahunLahir as $tahun)
                <button type="button" data-tahun="{{ $tahun }}" aria-pressed="{{ $tahun === $tahunAwal ? 'true' : 'false' }}">{{ $tahun }}</button>
            @endforeach
        </div>
        <div class="kelompok" aria-live="polite">
            @foreach ($fireCells as $cell)
                <div data-untuk="{{ implode(' ', $cell['tahun']) }}" @if (! in_array($tahunAwal, $cell['tahun'])) hidden @endif>
                    <h3 class="info">{{ $cell['nama'] }}</h3>
                    <p class="tulis">bareng {{ $cell['ketua'] }}</p>
                </div>
            @endforeach
        </div>
        <div class="baris">
            <a href="#join" class="tombol terang">Aku mau masuk</a>
            <a href="/cells" class="tautan">Lihat semua Fire Cell</a>
        </div>

        @if (count($cellSchedules) > 0)
            <h3 class="info" style="font-size: 31px; margin-top: 60px">Kumpul berikutnya</h3>
            <ul class="jadwal">
                @foreach ($cellSchedules as $schedule)
                    <li>
                        <strong>{{ $schedule->cell_group_name }}</strong><br>
                        {{ $tanggal($schedule->meeting_date, 'l, d M') }}, jam {{ date('H.i', strtotime($schedule->meeting_time)) }}<br>
                        {{ $schedule->location }}
                        @if (! empty($schedule->leader_phone))
                            <br><a href="https://wa.me/{{ preg_replace(['/\D/', '/^0/'], ['', '62'], $schedule->leader_phone) }}?text={{ rawurlencode('Halo kak, aku mau tanya jadwal Fire Cell ' . $schedule->cell_group_name) }}" target="_blank" rel="noopener">Tanya kakaknya</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>

<section id="events" class="w mading">
    <h2 class="judul merah">Di mading</h2>
    @if (count($events) > 0)
        <div class="poster">
            @foreach ($events as $event)
                @php $poster = $posterUrl($event); @endphp
                <article class="{{ $poster ? '' : 'tanpa-poster' }}">
                    @if ($poster)
                        <button type="button" class="gambar" data-foto="{{ $poster }}" data-judul="{{ $event->title }}" aria-label="Perbesar poster {{ $event->title }}"><img src="{{ $poster }}" alt="Poster {{ $event->title }}" loading="lazy"></button>
                    @endif
                    <div>
                        <h3 class="info">{{ $event->title }}</h3>
                        <p>{{ $tanggal($event->event_date) }}<br>Jam {{ $event->time_formatted }}, {{ $event->location }}</p>
                        @if ($event->description)<p>{{ Str::limit($event->description, 140) }}</p>@endif
                        <button type="button" class="tombol" data-daftar="{{ $event->id }}" data-judul="{{ $event->title }}" data-info="{{ $tanggal($event->event_date) }}, jam {{ $event->time_formatted }}, {{ $event->location }}">Ambil tiket</button>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <p class="tulis" style="font-size: 40px; margin-top: 34px">belum ada poster baru yang ditempel</p>
        <p style="margin: 14px 0 0">Kabar acara berikutnya kami taruh di sini dan di <a href="https://instagram.com/dot_teens" target="_blank" rel="noopener"><strong>Instagram @dot_teens</strong></a>.</p>
    @endif
</section>

<section id="devotion" class="sobek">
    <img src="{{ asset('images/cetak/berdoa.webp') }}" alt="Anak DOT berdoa" width="1100" height="898" loading="lazy">
    <div class="pagi">
        <h2 class="judul">04.30<br>pagi</h2>
        <p style="margin: 28px 0 22px">Senin, Rabu, dan Jumat kami doa pagi bareng lewat Google Meet sebelum berangkat sekolah. Selesai 05.15.</p>
        <a href="https://meet.google.com/zny-jonm-etv" target="_blank" rel="noopener" class="tombol">Buka Google Meet</a>
        <blockquote>
            <p class="tulis">{{ $todayVerse['verse'] }}</p>
            <footer class="info" style="margin-top: 14px; font-size: 20px">{{ $todayVerse['ref'] }}, ayat hari ini</footer>
        </blockquote>
        <div class="baris" style="margin-top: 8px">
            <button type="button" class="tautan" id="salinAyat" data-ayat="{{ $todayVerse['verse'] }} ({{ $todayVerse['ref'] }})">Salin ayat</button>
            <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener" class="tautan">Kirim ke teman</a>
        </div>
    </div>
</section>

@php
    // Foto dari galeri admin. Kalau galeri masih kosong, pakai dua foto bawaan.
    $foto = count($galleries) > 0
        ? $galleries->map(fn ($g) => ['src' => asset('uploads/gallery/' . $g->image), 'judul' => $g->title])->values()
        : collect([
            ['src' => asset('images/cetak/lingkar.webp'), 'judul' => 'berdoa bareng di ruangan DOT'],
            ['src' => asset('images/cetak/tangan.webp'), 'judul' => 'waktu penyembahan'],
        ]);
@endphp
<section id="gallery" class="w">
    <div class="album">
        <figure>
            <button type="button" class="gambar" data-foto="{{ $foto[0]['src'] }}" data-judul="{{ $foto[0]['judul'] }}" aria-label="Perbesar foto {{ $foto[0]['judul'] }}"><img src="{{ $foto[0]['src'] }}" alt="{{ $foto[0]['judul'] }}" loading="lazy"></button>
            <figcaption>{{ $foto[0]['judul'] }}</figcaption>
        </figure>
        <div>
            <h2 class="judul merah">Begini<br>kalau<br>kumpul</h2>
            @if (isset($foto[1]))
                <figure class="kecil">
                    <button type="button" class="gambar" data-foto="{{ $foto[1]['src'] }}" data-judul="{{ $foto[1]['judul'] }}" aria-label="Perbesar foto {{ $foto[1]['judul'] }}"><img src="{{ $foto[1]['src'] }}" alt="{{ $foto[1]['judul'] }}" loading="lazy"></button>
                    <figcaption>{{ $foto[1]['judul'] }}</figcaption>
                </figure>
            @endif
        </div>
    </div>
    @if (count($foto) > 2)
        <div class="album-lain">
            @foreach ($foto->slice(2) as $f)
                <figure>
                    <button type="button" class="gambar" data-foto="{{ $f['src'] }}" data-judul="{{ $f['judul'] }}" aria-label="Perbesar foto {{ $f['judul'] }}"><img src="{{ $f['src'] }}" alt="{{ $f['judul'] }}" loading="lazy"></button>
                    <figcaption>{{ $f['judul'] }}</figcaption>
                </figure>
            @endforeach
        </div>
    @endif
    <p style="margin: 22px 0 0"><a href="/gallery" class="tautan">Buka semua foto</a></p>
</section>

<section id="prayer">
    <div class="surat">
        @if (session('prayer_success'))
            <div class="pesan" role="status" data-pesan style="background: #FFFBF0">{{ session('prayer_success') }}</div>
        @endif
        <h2 class="tulis">Lagi berat?</h2>
        <p class="tulis">Soal sekolah, rumah, teman, atau apa pun. Tulis aja, nggak usah pakai nama. Tim doa kami yang baca, dan kami doakan.</p>
        <button type="button" class="tombol" data-buka="kotakDoa">Tulis pokok doa</button>
    </div>
</section>

<section id="join">
    <div class="w dua">
        <div>
            <h2 class="judul merah">Sini,<br>ikut kami</h2>
            <p style="margin: 30px 0 0; max-width: 420px">Isi sebentar, nanti kakak pengurus menghubungi kamu lewat WhatsApp.</p>
        </div>
        <div>
            @if (session('join_success'))
                <div class="pesan" role="status" data-pesan>{{ session('join_success') }}</div>
            @endif
            @if (session('error'))
                <div class="pesan merah" role="alert" data-pesan>{{ session('error') }}</div>
            @endif

            @if ($isJoinFormActive == '1')
                @if ($errors->hasAny(['name', 'phone_number', 'birth_date', 'consent']))
                    <div class="pesan merah" data-pesan>@include('partials.form-errors')</div>
                @endif
                <form id="formGabung" action="{{ route('join.submit') }}" method="POST" data-mulai="{{ $errors->has('consent') && ! $errors->hasAny(['name', 'phone_number', 'birth_date']) ? 3 : 1 }}">
                    @csrf
                    <fieldset class="langkah" data-judul="kenalan dulu, 1 dari 3">
                        <div class="isi"><label for="gNama">Nama lengkap</label><input id="gNama" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required></div>
                        <div class="isi"><label for="gWa">Nomor WhatsApp</label><input id="gWa" name="phone_number" type="tel" value="{{ old('phone_number') }}" autocomplete="tel" maxlength="20" placeholder="0812..." required></div>
                        <div class="isi"><label for="gLahir">Tanggal lahir</label><input id="gLahir" name="birth_date" type="date" value="{{ old('birth_date') }}" autocomplete="bday" required></div>
                    </fieldset>
                    <fieldset class="langkah" data-judul="biar kami lebih kenal, 2 dari 3">
                        <div class="isi"><label for="gAlamat">Alamat</label><textarea id="gAlamat" name="address" rows="2" autocomplete="street-address" required>{{ old('address') }}</textarea></div>
                        <div class="isi"><label for="gSekolah">Sekolah <span class="opsional">(boleh kosong)</span></label><input id="gSekolah" name="school" value="{{ old('school') }}"></div>
                        <div class="isi"><label for="gIg">Instagram <span class="opsional">(boleh kosong)</span></label><input id="gIg" name="instagram" value="{{ old('instagram') }}" placeholder="@username"></div>
                        <div class="isi"><label for="gHobi">Hobi <span class="opsional">(boleh kosong)</span></label><input id="gHobi" name="hobby" value="{{ old('hobby') }}"></div>
                        <div class="isi"><label for="gEmail">Email <span class="opsional">(boleh kosong)</span></label><input id="gEmail" name="email" type="email" value="{{ old('email') }}" autocomplete="email"></div>
                    </fieldset>
                    <fieldset class="langkah" data-judul="terakhir, 3 dari 3">
                        <div class="isi"><label for="gOrtu">Nama orang tua <span class="opsional">(boleh kosong)</span></label><input id="gOrtu" name="parent_name" value="{{ old('parent_name') }}"></div>
                        <div class="isi"><label for="gWaOrtu">WhatsApp orang tua <span class="opsional">(boleh kosong)</span></label><input id="gWaOrtu" name="parent_phone" type="tel" value="{{ old('parent_phone') }}" placeholder="0812..."></div>
                        <div class="isi"><label for="gCell">Sudah punya Fire Cell? <span class="opsional">(kosongkan kalau belum)</span></label><input id="gCell" name="fire_cell" value="{{ old('fire_cell') }}"></div>
                        @include('partials.join-consent', ['id' => 'joinConsentHome'])
                    </fieldset>
                    <div class="baris">
                        <button type="submit" class="tombol">Kirim</button>
                        <button type="button" class="tautan" id="mundur" hidden>Kembali</button>
                    </div>
                </form>
            @else
                <h3 class="info" style="font-size: 31px">Pendaftaran sedang ditutup</h3>
                <p>Kamu tetap boleh datang hari Minggu. Mau tanya dulu? Chat kakak pengurus.</p>
                <a href="https://wa.me/6285173280626?text=Halo%20kak,%20aku%20mau%20tanya%20gabung%20DOT%20Teens" target="_blank" rel="noopener" class="tombol">Chat WhatsApp</a>
            @endif
        </div>
    </div>
</section>

</main>

<footer class="kaki" id="lokasi">
    <div class="w">
        <div>
            <p class="info" style="font-size: 29px; margin-bottom: 10px">DOT Room, GBI ERC Sawangan</p>
            <p style="margin: 0 0 8px">Jl. Raya Muchtar, Sawangan Baru,<br>Kec. Sawangan, Kota Depok</p>
            <a href="https://maps.app.goo.gl/QpW5g" target="_blank" rel="noopener"><strong>Buka di Google Maps</strong></a>
        </div>
        <div>
            <a href="https://wa.me/6285173280626" target="_blank" rel="noopener">WhatsApp 0851-7328-0626</a>
            <a href="https://instagram.com/dot_teens" target="_blank" rel="noopener">Instagram @dot_teens</a>
            <a href="https://tiktok.com/@dot_teens" target="_blank" rel="noopener">TikTok @dot_teens</a>
        </div>
        <div>
            <a href="/orang-tua">Untuk orang tua</a>
            <a href="/about">Cerita DOT dan pengurusnya</a>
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

<dialog id="kotakDoa" aria-labelledby="judulDoa">
    <form method="dialog" class="tutup"><button class="tautan">Tutup</button></form>
    <h2 class="info" id="judulDoa">Tulis pokok doa</h2>
    <p>Hanya dibaca dan didoakan oleh Tim Doa DOT.</p>
    <form action="{{ route('prayer.submit') }}" method="POST">
        @csrf
        <div class="isi"><label for="dNama">Nama <span class="opsional">(boleh kosong)</span></label><input id="dNama" name="name" maxlength="255"></div>
        <div class="isi"><label for="dTopik">Yang mau didoakan</label><textarea id="dTopik" name="topic" rows="5" maxlength="1000" required></textarea></div>
        <button type="submit" class="tombol">Kirim ke Tim Doa</button>
    </form>
</dialog>

<dialog id="kotakTiket" aria-labelledby="judulTiket">
    <form method="dialog" class="tutup"><button class="tautan">Tutup</button></form>
    <h2 class="info" id="judulTiket">Ambil tiket</h2>
    <p id="infoTiket"></p>
    <div class="pesan merah" id="gagalTiket" role="alert" hidden></div>
    <form id="formTiket">
        @csrf
        <input type="hidden" name="event_id" id="tEvent">
        <div class="isi"><label for="tNama">Nama lengkap</label><input id="tNama" name="name" autocomplete="name" maxlength="150" required></div>
        <div class="isi"><label for="tWa">Nomor WhatsApp</label><input id="tWa" name="phone" type="tel" autocomplete="tel" maxlength="30" placeholder="0812..." required></div>
        <div class="isi"><label for="tKategori">Kamu sekarang</label>
            <select id="tKategori" name="category" required>
                <option>SMP</option>
                <option>SMA</option>
                <option>Kuliah / Pemuda</option>
                <option>Pelayan / Mentor</option>
            </select></div>
        <div class="isi"><label for="tAsal">Sekolah, Fire Cell, atau gereja <span class="opsional">(boleh kosong)</span></label><input id="tAsal" name="origin" maxlength="150"></div>
        <div class="isi"><label for="tEmail">Email <span class="opsional">(boleh kosong)</span></label><input id="tEmail" name="email" type="email" autocomplete="email" maxlength="150"></div>
        <button type="submit" class="tombol">Ambil tiket</button>
    </form>
    <div id="tiketJadi" style="text-align: center" hidden>
        <p id="tiketNama"></p>
        <div id="qr"></div>
        <p class="info" id="tiketKode" style="font-size: 30px"></p>
        <p>Simpan tiket ini dan tunjukkan QR-nya ke panitia di pintu masuk.</p>
        <a id="tiketLink" href="#" target="_blank" rel="noopener" class="tombol">Buka dan simpan tiket</a>
    </div>
</dialog>

<dialog id="kotakFoto" aria-label="Foto">
    <form method="dialog" class="tutup"><button class="tautan">Tutup</button></form>
    <img src="data:," alt="">
    <p class="tulis" style="font-size: 32px; margin-top: 12px"></p>
</dialog>

{{-- Acara yang dipilih admin sebagai pop-up --}}
@if ($featuredEvent)
    @php $poster = $posterUrl($featuredEvent); @endphp
    <button type="button" id="tiketMelayang" class="tombol" data-buka="kotakAcara" hidden>{{ Str::limit($featuredEvent->title, 34) }}</button>
    <dialog id="kotakAcara" aria-labelledby="judulAcara">
        <form method="dialog" class="tutup"><button class="tautan">Nanti saja</button></form>
        @if ($poster)<img class="poster-penuh" src="{{ $poster }}" alt="Poster {{ $featuredEvent->title }}" loading="lazy">@endif
        <h2 class="info" id="judulAcara">{{ $featuredEvent->title }}</h2>
        <p>{{ $tanggal($featuredEvent->event_date) }}<br>Jam {{ $featuredEvent->time_formatted }}, {{ $featuredEvent->location }}</p>
        @if ($featuredEvent->description)<p>{{ Str::limit($featuredEvent->description, 160) }}</p>@endif
        <button type="button" class="tombol" data-daftar="{{ $featuredEvent->id }}" data-judul="{{ $featuredEvent->title }}" data-info="{{ $tanggal($featuredEvent->event_date) }}, jam {{ $featuredEvent->time_formatted }}, {{ $featuredEvent->location }}">Ambil tiket</button>
    </dialog>
@endif

<script>
(() => {
    const $ = (id) => document.getElementById(id);

    // Menu di HP
    const menu = $('menu'), bukaMenu = document.querySelector('.buka-menu');
    const aturMenu = (buka) => {
        menu.classList.toggle('terbuka', buka);
        bukaMenu.setAttribute('aria-expanded', buka);
        bukaMenu.textContent = buka ? 'Tutup' : 'Menu';
    };
    bukaMenu.addEventListener('click', () => aturMenu(!menu.classList.contains('terbuka')));
    menu.addEventListener('click', (e) => { if (e.target.closest('a')) aturMenu(false); });

    // Pilih tahun lahir
    const tombolTahun = document.querySelectorAll('[data-tahun]');
    tombolTahun.forEach((b) => b.addEventListener('click', () => {
        tombolTahun.forEach((x) => x.setAttribute('aria-pressed', x === b));
        document.querySelectorAll('[data-untuk]').forEach((g) => { g.hidden = !g.dataset.untuk.split(' ').includes(b.dataset.tahun); });
    }));

    // Kotak: buka, tutup lewat klik di luar
    const buka = (id) => { document.querySelectorAll('dialog[open]').forEach((d) => d.close()); $(id).showModal(); };
    document.querySelectorAll('dialog').forEach((d) => d.addEventListener('mousedown', (e) => {
        const r = d.getBoundingClientRect();
        if (e.target === d && (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom)) d.close();
    }));
    document.querySelectorAll('[data-buka]').forEach((b) => b.addEventListener('click', () => buka(b.dataset.buka)));
    document.querySelectorAll('[data-foto]').forEach((b) => b.addEventListener('click', () => {
        const [img, teks] = [$('kotakFoto').querySelector('img'), $('kotakFoto').querySelector('p')];
        img.src = b.dataset.foto; img.alt = teks.textContent = b.dataset.judul;
        buka('kotakFoto');
    }));

    // Tiket acara
    const formTiket = $('formTiket');
    document.querySelectorAll('[data-daftar]').forEach((b) => b.addEventListener('click', () => {
        $('tEvent').value = b.dataset.daftar;
        $('judulTiket').textContent = b.dataset.judul;
        $('infoTiket').textContent = b.dataset.info;
        $('gagalTiket').hidden = $('tiketJadi').hidden = true;
        formTiket.hidden = false;
        buka('kotakTiket');
    }));
    formTiket.addEventListener('submit', async (e) => {
        e.preventDefault();
        const kirim = formTiket.querySelector('[type=submit]'), gagal = $('gagalTiket');
        const tampilGagal = (t) => { gagal.textContent = t; gagal.hidden = false; gagal.scrollIntoView({ block: 'nearest' }); };
        kirim.disabled = true; gagal.hidden = true;
        try {
            const res = await fetch('{{ route('event.register') }}', { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }, body: new FormData(formTiket) });
            if (res.status === 419) return tampilGagal('Halaman ini sudah terlalu lama terbuka. Muat ulang, lalu isi lagi ya.');
            const data = await res.json();
            if (!res.ok || !data.success) return tampilGagal(data.errors ? Object.values(data.errors).flat().join(' ') : (data.message || 'Tiket belum berhasil dibuat. Cek lagi isiannya.'));
            const t = data.ticket;
            $('tiketNama').textContent = t.name + ', ' + t.event_date + ', ' + t.event_time;
            $('tiketKode').textContent = t.ticket_code;
            $('tiketLink').href = t.ticket_url;
            formTiket.reset(); formTiket.hidden = true; $('tiketJadi').hidden = false;
            $('qr').textContent = '';
            // Kalau pustaka QR gagal dimuat, kode dan link tiket tetap tampil.
            if (window.QRCode) new QRCode($('qr'), { text: t.ticket_code, width: 200, height: 200, correctLevel: QRCode.CorrectLevel.M });
            $('qr').hidden = !window.QRCode;
        } catch {
            tampilGagal('Koneksi terputus. Coba kirim lagi.');
        } finally {
            kirim.disabled = false;
        }
    });

    // Form gabung dibagi 3 langkah. Tanpa JavaScript, semua isian tampil sekaligus.
    const form = $('formGabung');
    if (form) {
        const langkah = [...form.querySelectorAll('.langkah')], kirim = form.querySelector('[type=submit]'), mundur = $('mundur');
        const judul = document.createElement('p');
        judul.className = 'tulis merah'; judul.style.cssText = 'font-size: 36px; margin-bottom: 20px'; judul.setAttribute('aria-live', 'polite');
        form.prepend(judul);
        form.noValidate = true;
        let kini = 0;
        const ke = (n, fokus = true) => {
            kini = n;
            langkah.forEach((l, i) => { l.hidden = i !== n; });
            judul.textContent = langkah[n].dataset.judul;
            kirim.textContent = n < langkah.length - 1 ? 'Lanjut' : 'Kirim';
            mundur.hidden = n === 0;
            if (fokus) langkah[n].querySelector('input, textarea').focus();
        };
        mundur.addEventListener('click', () => ke(kini - 1));
        form.addEventListener('submit', (e) => {
            const salah = langkah[kini].querySelector(':invalid');
            if (salah) { e.preventDefault(); salah.reportValidity(); return; }
            if (kini < langkah.length - 1) { e.preventDefault(); ke(kini + 1); return; }
            kirim.disabled = true;
        });
        window.addEventListener('pageshow', () => { kirim.disabled = false; });
        ke(form.dataset.mulai - 1, false);
    }

    // Setelah mengirim form, langsung tunjukkan pesannya
    const pesan = document.querySelector('[data-pesan]');
    if (pesan) {
        const lihat = () => pesan.scrollIntoView({ block: 'center', behavior: 'instant' });
        lihat();
        addEventListener('load', lihat); // ulangi setelah foto dan huruf selesai dimuat
    }

    $('salinAyat').addEventListener('click', async (e) => {
        try { await navigator.clipboard.writeText(e.target.dataset.ayat); e.target.textContent = 'Sudah disalin'; }
        catch { prompt('Salin ayat ini:', e.target.dataset.ayat); }
    });

    // Pop-up acara: sekali per kunjungan. Di HP menunggu sampai bagian pembuka terlewati.
    const melayang = $('tiketMelayang');
    if (melayang) {
        const tampil = () => {
            if (pesan || document.querySelector('dialog[open]') || sessionStorage.getItem('dot_event_popup_seen')) return;
            sessionStorage.setItem('dot_event_popup_seen', 'true');
            buka('kotakAcara');
        };
        const hp = matchMedia('(max-width: 767.98px)').matches;
        if (!hp) setTimeout(tampil, 800);
        // Sembunyi di bagian pembuka dan di form gabung, supaya tidak menutupi tombolnya
        const terlihat = new Set();
        const pantau = new IntersectionObserver((daftar) => {
            daftar.forEach((x) => terlihat[x.isIntersecting ? 'add' : 'delete'](x.target.id));
            melayang.hidden = terlihat.size > 0;
            if (hp && !terlihat.has('home')) tampil();
        });
        ['home', 'join', 'lokasi'].forEach((id) => pantau.observe($(id)));
    }
})();
</script>
</body>
</html>
