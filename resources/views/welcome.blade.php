@extends('layouts.cetak', [
    'seoTitle' => 'DOT Teens | GBI ERC Sawangan - Fun Disciples, Fun Community',
    'seoDescription' => 'Komunitas anak muda DRP Outstanding Teens (DOT) GBI ERC Sawangan. Ibadah seru, 9 Fire Cell (kelompok sebaya), teman suportif, dan ruang bertumbuh bareng Kristus!',
    'seoPath' => '/',
    'navActive' => 'home',
])

@push('kepala')
    @include('partials.jsonld-home')
    <link rel="preload" as="image" href="{{ asset('images/cetak/geng.webp') }}">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
@endpush

@push('gaya')
    <style>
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

        /* Aksen Natal, tampil menurut resources/data/natal.php */
        .untai-awal { height: 140px; margin-top: 2px; background: url('{{ asset('images/cetak/natal-untai-terang.svg') }}') 50% 0 repeat-x; }
        .untai-awal + #home .judul { padding-top: 6px; }
        .natal { background: #2C5A3C; color: var(--putih); padding: 90px 0 100px; margin: -14px 0; position: relative; z-index: 1; }
        .natal .w { display: grid; grid-template-columns: 7fr 5fr; gap: 70px; align-items: end; }
        .natal .judul { font-size: min(14vw, 180px); }
        .natal .tulis { font-size: 42px; }
        .natal .bintang { height: .92em; width: auto; margin: -.12em 0 -.1em .1em; vertical-align: baseline; }
        .natal + #faq { border-top: 0; }

        /* Baru pertama kali */
        #faq { border-top: 2.5px solid var(--tinta); }

        /* Fire Cell */
        #cells .judul { font-size: min(11.4vw, 146px); }

        /* Mading */
        .mading { padding-top: 100px; padding-bottom: 110px; }
        .mading .judul { font-size: min(18vw, 116px); }
        .poster { display: grid; grid-template-columns: repeat(12, 1fr); gap: 60px 30px; margin-top: 40px; align-items: start; }
        .poster article { grid-column: span 4; }
        .poster article:first-child { grid-column: span 7; display: grid; grid-template-columns: 3fr 2fr; gap: 30px; align-items: end; }
        .poster article:nth-child(2) { grid-column: 9 / span 4; }
        .poster article:nth-child(even) .gambar { transform: rotate(1.4deg); }
        .poster .tanpa-poster:first-child { grid-template-columns: 1fr; }
        .poster h3 { font-size: 32px; margin-top: 16px; }
        .poster p { margin: 10px 0 0; }
        .poster .tombol { margin-top: 18px; }

        /* Doa pagi */
        #devotion { background: var(--tinta); color: var(--kertas); display: grid; grid-template-columns: 5fr 5fr 6fr; align-items: center; }
        /* Tinggi foto mengikuti teks di sampingnya */
        #devotion > img { width: 100%; height: 0; min-height: 100%; object-fit: cover; object-position: 50% 30%; display: block; }
        #devotion a:not(.tombol):hover, #devotion .tautan:hover { color: #fff; }
        #devotion .tombol:hover { background: var(--putih); color: var(--tinta); }
        .pagi { padding: 56px 0 56px 56px; max-width: 460px; }
        .pagi .judul { font-size: 84px; }
        .ayat { padding: 56px; max-width: 620px; }
        .ayat blockquote { margin: 0; }
        .ayat .tulis { font-size: 31px; }

        /* Foto */
        #gallery { padding-top: 100px; padding-bottom: 90px; }
        .album { display: grid; grid-template-columns: 8fr 5fr; gap: 34px; align-items: end; }
        .album .judul { font-size: 94px; margin: 0 0 30px; }
        .album figure, .album-lain figure { margin: 0; }
        .album .kecil { width: 78%; }
        .album-lain { display: grid; grid-template-columns: repeat(4, 1fr); gap: 30px; margin-top: 34px; align-items: start; }

        /* Isian */
        #join { border-top: 2.5px solid var(--tinta); }
        #join .dua { grid-template-columns: 6fr 5fr; gap: 80px; padding-bottom: 110px; }
        #join .judul { font-size: min(20vw, 140px); }

        /* Kotak yang muncul di atas halaman */
        #qr { background: #fff; padding: 16px; width: fit-content; margin: 18px auto; }
        #tiketMelayang { position: fixed; left: 14px; bottom: 14px; z-index: 30; max-width: calc(100vw - 28px); font-size: 19px; padding: 12px 20px 13px; background: var(--tinta); }
        #tiketMelayang:hover { background: var(--merah); }

        @media (max-width: 1279px) { .panggung { margin-top: 0; } }
        @media (max-width: 1080px) {
            #join .dua { gap: 50px; }
            #devotion { grid-template-columns: 2fr 3fr; }
            #devotion > img { grid-row: span 2; }
            .pagi { padding: 48px 48px 0; }
            .ayat { padding: 30px 48px 44px; }
            .panggung { grid-template-columns: 330px minmax(0, 1fr); margin-top: 0; }
        }
        @media (max-width: 820px) {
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
            #cells .judul { font-size: 18vw; }
            .poster article { margin-bottom: 54px; }
            .poster article:nth-child(even) { width: 84%; margin-left: auto; }
            .untai-awal { height: 105px; margin-top: -12px; background-size: 540px 105px; }
            .natal { padding: 70px 0 76px; }
            .natal .w { display: block; }
            .natal .judul { font-size: 21vw; }
            .natal .tulis { font-size: 36px; margin-top: 28px; }
            .mading { padding-top: 80px; padding-bottom: 50px; }
            #devotion > img { height: 230px; min-height: 0; }
            .pagi { padding: 34px 20px 0; }
            .pagi .judul { font-size: 64px; }
            .ayat { padding: 30px 20px 44px; }
            .ayat .tulis { font-size: 28px; }
            .album .judul { font-size: 64px; margin: 30px 0; }
            .album-lain { grid-template-columns: 1fr 1fr; gap: 24px 16px; }
        }
    </style>
@endpush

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

@section('content')
@if (require resource_path('data/natal.php'))
<div class="untai-awal" aria-hidden="true"></div>
@endif
<section id="home" class="w">
    <h1 class="judul merah"><span>Minggu <span class="siang">siang</span></span><span class="menjorok">Kita <span class="siang">kumpul</span></span></h1>
    <img class="merpati" src="{{ asset('images/cetak/merpati.webp') }}" alt="" width="420" height="369">
    <div class="panggung">
        <div class="ajakan">
            <p class="info">Jam 12.00,<br> GBI ERC Sawangan</p>
            <p class="cerita">Kami anak-anak SMP dan SMA. Ibadah bareng tiap Minggu, lalu ketemu lagi di Fire Cell buat ngobrol, makan, dan saling mendoakan.</p>
            <div class="baris">
                <a href="/datang" class="tombol">Aku mau datang</a>
                <a href="{{ \App\Support\Alamat::peta() }}" target="_blank" rel="noopener" class="tautan">Lihat peta</a>
                @include('partials.simpan-kalender', ['kalender' => \App\Support\Kalender::ibadah()])
            </div>
            <p class="tulis">datang sendirian? gapapa,<br> nanti disambut di pintu</p>
        </div>
        <div class="geng">
            <img class="titik" src="{{ asset('images/cetak/titik.webp') }}" alt="" width="700" height="700">
            <img class="orang" src="{{ asset('images/cetak/geng.webp') }}" alt="Empat anak DOT di panggung ibadah" width="1400" height="876" fetchpriority="high">
        </div>
    </div>
</section>

@if (require resource_path('data/natal.php'))
<section class="natal sobek">
    <div class="w">
        <h2 class="judul">Selamat<br>Natal<img class="bintang" src="{{ asset('images/cetak/natal-bintang.svg') }}" alt="" width="300" height="420"></h2>
        <div>
            <p class="tulis">Hari ini telah lahir bagimu Juruselamat, yaitu Kristus, Tuhan, di kota Daud.</p>
            <p class="info" style="margin-top: 14px; font-size: 20px">Lukas 2:11</p>
            <p style="margin-bottom: 0">Dari kami semua di DOT, buat kamu dan orang rumah.</p>
        </div>
    </div>
</section>
@endif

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
            <div class="baris" style="margin-top: 26px">
                <a href="/datang" class="tombol">Aku mau datang Minggu ini</a>
                <a href="/ajak" class="tautan">Ajak teman</a>
            </div>
        </div>
    </div>
</section>

<section id="cells" class="sobek blok-merah">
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
            @include('partials.jadwal-cell')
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
                        <div style="margin-top: 14px">@include('partials.simpan-kalender', ['kalender' => \App\Support\Kalender::acara($event)])</div>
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
        <p style="margin: 20px 0 18px">Senin, Rabu, dan Jumat kami doa pagi bareng lewat Google Meet sebelum berangkat sekolah. Selesai 05.15.</p>
        <a href="https://meet.google.com/zny-jonm-etv" target="_blank" rel="noopener" class="tombol">Buka Google Meet</a>
    </div>
    <div class="ayat">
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
        ? $galleries->map(fn ($g) => ['src' => Str::startsWith($g->image, ['http://', 'https://']) ? $g->image : asset('uploads/gallery/' . $g->image), 'judul' => $g->title])->values()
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
@endsection

@push('kotak')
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

@include('partials.kotak-foto')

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

@endpush

@push('akhir')
@include('partials.pilih-tahun')
<script>
(() => {
    const $ = (id) => document.getElementById(id);
    const pesan = document.querySelector('[data-pesan]');

    // Tiket acara
    const formTiket = $('formTiket');
    document.querySelectorAll('[data-daftar]').forEach((b) => b.addEventListener('click', () => {
        $('tEvent').value = b.dataset.daftar;
        $('judulTiket').textContent = b.dataset.judul;
        $('infoTiket').textContent = b.dataset.info;
        $('gagalTiket').hidden = $('tiketJadi').hidden = true;
        formTiket.hidden = false;
        bukaKotak('kotakTiket');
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
            bukaKotak('kotakAcara');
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
@endpush
