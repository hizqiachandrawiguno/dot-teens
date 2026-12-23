@extends('layouts.cetak', [
    'seoTitle' => 'Galeri Foto & Dokumentasi - DOT Teens GBI ERC Sawangan',
    'seoDescription' => 'Kumpulan dokumentasi keseruan ibadah, persekutuan, fellowship, dan momen berharga anak muda DRP Outstanding Teens (DOT) GBI ERC Sawangan.',
    'seoPath' => '/gallery',
    'navActive' => 'gallery',
])

@push('gaya')
    <style>
        .album-buka { display: grid; grid-template-columns: 1fr 340px; gap: 40px; align-items: end; padding-top: 40px; }
        .album-buka .judul { font-size: min(14.6vw, 190px); }
        .album-buka .isi { margin: 0; }
        .lembar { display: grid; grid-template-columns: repeat(12, 1fr); gap: 54px 34px; align-items: start; padding-top: 60px; padding-bottom: 110px; }
        .lembar figure { margin: 0; grid-column: span 4; }
        .lembar:not(.disaring) figure:first-child { grid-column: span 8; }
        .lembar:not(.disaring) figure:nth-child(5n + 4) .gambar { transform: rotate(-1.3deg); }
        .lembar figcaption { font-size: 32px; }
        .lembar small { display: block; font-size: 16px; margin-top: 4px; }
        .lembar .kosong { grid-column: 1 / -1; font-size: 40px; }
        @media (max-width: 820px) {
            .album-buka { display: block; padding-top: 14px; }
            .album-buka .judul { font-size: 21.5vw; }
            .album-buka .isi { margin-top: 30px; }
            .lembar { grid-template-columns: 1fr 1fr; gap: 34px 16px; padding-top: 40px; padding-bottom: 80px; }
            .lembar figure { grid-column: span 1; }
            .lembar:not(.disaring) figure:first-child { grid-column: 1 / -1; }
            .lembar figcaption { font-size: 27px; }
        }
    </style>
@endpush

@section('content')
<div class="w album-buka">
    <h1 class="judul merah">Album foto</h1>
    @if (count($galleries) > 0)
        <div class="isi"><label for="cariFoto">Cari kegiatan</label><input id="cariFoto" type="search" autocomplete="off" placeholder="Contoh: retreat"></div>
    @endif
</div>

<section class="w lembar" id="lembar">
    @forelse ($galleries as $gal)
        @php
            $src = Str::startsWith($gal->image, ['http://', 'https://']) ? $gal->image : asset('uploads/gallery/' . $gal->image);
            $kapan = \Carbon\Carbon::parse($gal->created_at)->locale('id')->translatedFormat('d F Y');
        @endphp
        <figure data-cari="{{ Str::lower($gal->title) }}">
            <button type="button" class="gambar" data-foto="{{ $src }}" data-judul="{{ $gal->title }}" data-tanggal="{{ $kapan }}" data-album="{{ $gal->drive_link }}" aria-label="Perbesar foto {{ $gal->title }}"><img src="{{ $src }}" alt="{{ $gal->title }}" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}"></button>
            <figcaption>{{ $gal->title }}</figcaption>
            <small>{{ $kapan }}@if ($gal->drive_link), <a href="{{ $gal->drive_link }}" target="_blank" rel="noopener">album lengkapnya</a>@endif</small>
        </figure>
    @empty
        <p class="tulis kosong">Albumnya masih kosong. Foto kegiatan berikutnya kami tempel di sini.</p>
    @endforelse
    <p class="tulis kosong" id="takAda" role="status" hidden>Nggak ada foto dengan nama itu.</p>
</section>
@endsection

@push('kotak')
@include('partials.kotak-foto')
@endpush

@push('akhir')
<script>
document.getElementById('cariFoto')?.addEventListener('input', (e) => {
    const kata = e.target.value.trim().toLowerCase();
    let ada = 0;
    document.querySelectorAll('[data-cari]').forEach((f) => { f.hidden = !f.dataset.cari.includes(kata); ada += !f.hidden; });
    document.getElementById('lembar').classList.toggle('disaring', kata !== '');
    document.getElementById('takAda').hidden = ada > 0;
});
</script>
@endpush
