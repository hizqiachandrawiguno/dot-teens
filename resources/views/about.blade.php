@extends('layouts.cetak', [
    'seoTitle' => 'Tentang Kami - DOT Teens GBI ERC Sawangan',
    'seoDescription' => 'Kenali DRP Outstanding Teens (DOT) GBI ERC Sawangan: visi, misi, dan keluarga rohani tempat anak muda SMP-SMA bertumbuh dan menemukan tujuan hidup di dalam Kristus.',
    'seoPath' => '/about',
    'navActive' => 'about',
])

{{-- Pengurus: ganti nama, tugas, atau berkas foto (di public/images) di sini. Tanpa foto, inisialnya yang tampil. --}}
@php
    $pengurus = [
        ['Ka Hizqia', 'Ketua Dept', 'hizqia.jpg'],
        ['Ka Dyto', 'Wakil Ketua', 'dyto.jpeg'],
        ['Ka Veli', 'Sekretaris', 'veli.jpg'],
        ['Ka Kezia', 'Bendahara', 'kezia.jpg'],
    ];
@endphp

@push('gaya')
    <style>
        .cerita { display: grid; grid-template-columns: 7fr 5fr; gap: 40px 80px; align-items: end; padding-top: 40px; padding-bottom: 100px; }
        .cerita .judul { grid-column: 1 / -1; font-size: min(14.6vw, 190px); }
        .cerita figure { margin: 0; }
        .cerita .foto-potong { margin: 0; }
        .cerita p:last-child { margin-bottom: 0; }
        .cerita .info { font-size: 31px; }
        .pegang .w { display: grid; grid-template-columns: 1fr 1fr; gap: 90px; }
        .pegang .judul { font-size: 76px; margin-bottom: 34px; }
        .pegang .tulis { font-size: 46px; }
        .pegang ol { list-style: none; margin: 0; padding: 0; }
        .pegang li { border-top: 2.5px solid var(--putih); padding: 16px 0 22px; }
        .pengurus { padding-top: 100px; padding-bottom: 100px; }
        .barisan { display: grid; grid-template-columns: repeat(4, 1fr); gap: 34px; margin-top: 50px; align-items: start; }
        .barisan > div:nth-child(even) { margin-top: 56px; }
        .wajah { aspect-ratio: 4 / 5; background: #DCCBA1; clip-path: polygon(0 1.5%, 47% 0, 100% 2%, 99% 60%, 100% 98%, 55% 100%, .8% 98.5%, 0 45%); }
        .barisan > div:nth-child(even) .wajah { clip-path: polygon(1% 0, 60% 1.5%, 100% 0, 98.5% 40%, 100% 100%, 42% 98.5%, 0 100%, 1.5% 55%); }
        .wajah img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: 50% 30%; filter: grayscale(1) contrast(1.15); mix-blend-mode: multiply; }
        .wajah.inisial { background: var(--merah); color: var(--putih); display: grid; place-items: center; }
        .wajah.inisial span { font: 900 210px/1 'Passion One', Impact, sans-serif; filter: url(#tinta); }
        .barisan h3 { font-size: 31px; margin-top: 16px; }
        .barisan .tulis { font-size: 31px; }
        .ajak { border-top: 2.5px solid var(--tinta); }
        .ajak .w { padding-top: 60px; padding-bottom: 110px; }
        .ajak .baris { margin-top: 24px; }
        .ajak .tulis { font-size: 46px; }
        @media (max-width: 820px) {
            .cerita, .pegang .w { display: block; }
            .cerita { padding-top: 14px; padding-bottom: 70px; }
            .cerita .judul { font-size: 24vw; margin-bottom: 28px; }
            .cerita figure { margin-bottom: 28px; }
            .pegang .judul { font-size: 64px; margin-bottom: 22px; }
            .pegang .tulis { font-size: 38px; }
            .pegang .w > div + div { margin-top: 60px; }
            .pengurus { padding-top: 80px; padding-bottom: 70px; }
            .barisan { grid-template-columns: 1fr 1fr; gap: 28px 18px; margin-top: 34px; }
            .barisan > div:nth-child(even) { margin-top: 34px; }
            .wajah.inisial span { font-size: 130px; }
            .barisan h3, .barisan .tulis { font-size: 27px; }
        }
    </style>
@endpush

@section('content')
<section class="w cerita">
    <h1 class="judul merah">Cerita DOT</h1>
    <figure>
        <img class="foto-potong" src="{{ asset('images/cetak/nyanyi.webp') }}" alt="Anak DOT menyanyi saat ibadah" width="900" height="627">
        <figcaption>waktu pujian, ruangan DOT</figcaption>
    </figure>
    <div>
        <p class="info">Mulainya tahun 2021.</p>
        <p>DRP Outstanding Teens (DOT) lahir dari kerinduan sederhana: ada tempat ibadah sekaligus tempat nongkrong yang pas buat anak SMP dan SMA di GBI ERC Sawangan.</p>
        <p>Pengurusnya sudah berganti generasi, dan banyak pemimpin muda lahir dari sini. Yang kami kejar tetap satu: anak-anak muda kenal kasih Tuhan, lalu menghidupinya dengan cara yang seru.</p>
    </div>
</section>

<section class="sobek blok-merah pegang">
    <div class="w">
        <div>
            <h2 class="judul">Visi</h2>
            <p class="tulis">Menjadi generasi yang radikal bagi Kristus, berakar kuat dalam kebenaran, dan bersinar di tengah dunia.</p>
        </div>
        <div>
            <h2 class="judul">Misi</h2>
            <ol>
                <li>Membangun gaya hidup doa, pujian, dan penyembahan yang intim dengan Tuhan.</li>
                <li>Memuridkan generasi muda melalui Fire Cell (kelompok sel rohani) yang suportif dan asik.</li>
                <li>Menggali dan memaksimalkan potensi dan talenta anak muda untuk melayani dengan cara masa kini.</li>
            </ol>
        </div>
    </div>
</section>

<section class="w pengurus">
    <h2 class="judul">Yang ngurusin</h2>
    <div class="barisan">
        @foreach ($pengurus as [$nama, $tugas, $berkas])
            <div>
                @if (file_exists(public_path('images/' . $berkas)))
                    <div class="wajah"><img src="{{ asset('images/' . $berkas) }}" alt="{{ $nama }}" loading="lazy"></div>
                @else
                    <div class="wajah inisial" aria-hidden="true"><span>{{ Str::substr(Str::after($nama, ' '), 0, 1) }}</span></div>
                @endif
                <h3 class="info">{{ $nama }}</h3>
                <p class="tulis merah">{{ $tugas }}</p>
            </div>
        @endforeach
    </div>
</section>

<section class="ajak">
<div class="w">
    <p class="tulis">Ketemu kami langsung aja, Minggu jam 12.00.</p>
    <div class="baris">
        <a href="/#join" class="tombol">Aku mau ikut</a>
        <a href="/cells" class="tautan">Lihat Fire Cell</a>
    </div>
</div>
</section>
@endsection
