@extends('layouts.pengurus', ['seoTitle' => 'Foto dan twibbon | DOT Teens'])

@push('gaya')
    <style>
        .foto { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 28px 24px; list-style: none; margin: 0; padding: 0; }
        .foto img { display: block; width: 100%; aspect-ratio: 4 / 3; object-fit: cover; }
        .foto p { margin: 8px 0 0; font-weight: 700; overflow-wrap: anywhere; }
        .foto small { font-size: 15px; }
        .bingkai { display: block; width: 170px; height: auto; background: #CFC6B0; }
        @media (max-width: 820px) { .foto { grid-template-columns: 1fr 1fr; gap: 24px 16px; } }
    </style>
@endpush

@section('isi')
<h1 class="judul merah">Foto dan twibbon</h1>
<p class="tulis">yang dilihat orang di galeri website</p>

<div class="kolom">
    <section class="kertas">
        <h2>Tambah foto</h2>
        <form action="/admin/gallery/add" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="isi"><label for="fJudul">Judul</label><input id="fJudul" name="title" value="{{ old('title') }}" maxlength="255" required></div>
            <div class="isi"><label for="fFoto">Foto</label><input id="fFoto" type="file" name="image" accept="image/jpeg,image/png,image/webp" required><small>JPG, PNG, atau WEBP. Paling besar {{ $batasMb }} MB.</small></div>
            <div class="isi"><label for="fDrive">Link Google Drive <span class="opsional">(boleh kosong)</span></label><input id="fDrive" type="url" name="drive_link" value="{{ old('drive_link') }}" placeholder="https://drive.google.com/..."></div>
            <button class="tombol" style="margin-bottom: 14px">Pasang di galeri</button>
        </form>
    </section>

    <section class="kertas">
        <h2>Bingkai twibbon</h2>
        @if ($bingkai)
            <img class="bingkai" src="{{ $bingkai }}" alt="Bingkai yang sedang dipakai">
            <div class="baris">
                <a href="/twibbon" target="_blank" class="tautan">Lihat di website</a>
                <form action="{{ route('admin.twibbon.reset') }}" method="POST" data-yakin="Kembali ke bingkai bawaan? Bingkai yang sekarang akan dihapus.">@csrf<button class="tautan">Pakai bawaan</button></form>
            </div>
        @else
            <p style="margin-top: 0">Sekarang memakai bingkai bawaan. <a href="/twibbon" target="_blank">Lihat di website</a></p>
        @endif
        <form action="{{ route('admin.twibbon.upload') }}" method="POST" enctype="multipart/form-data" style="margin-top: 10px">
            @csrf
            <div class="isi"><label for="fBingkai">Ganti bingkai</label><input id="fBingkai" type="file" name="frame_image" accept="image/png,image/webp" required><small>PNG atau WEBP dengan bagian tengah transparan, ukuran 9:16. Paling besar {{ $batasMb }} MB.</small></div>
            <button class="tombol" style="margin-bottom: 14px">Pakai bingkai ini</button>
        </form>
    </section>
</div>

<h2 style="margin-top: 0">Di galeri sekarang: {{ $galleries->count() }} foto</h2>
@if ($galleries->isEmpty())
    <p>Belum ada foto. Website sementara menampilkan foto bawaan.</p>
@else
    <ul class="foto">
        @foreach ($galleries as $g)
            <li>
                <img src="{{ Str::startsWith($g->image, ['http://', 'https://']) ? $g->image : asset('uploads/gallery/' . $g->image) }}" alt="" loading="lazy">
                <p>{{ $g->title }}</p>
                <small>{{ $g->created_at?->locale('id')->translatedFormat('j F Y') }}</small>
                <div class="baris">
                    @if ($g->drive_link)<a href="{{ $g->drive_link }}" target="_blank" rel="noopener" class="tautan">Drive</a>@endif
                    <form action="/admin/gallery/delete/{{ $g->id }}" method="POST" data-yakin="Hapus foto {{ $g->title }} dari galeri?">@csrf<button class="tautan" aria-label="Hapus foto {{ $g->title }}">Hapus</button></form>
                </div>
            </li>
        @endforeach
    </ul>
@endif
@endsection
