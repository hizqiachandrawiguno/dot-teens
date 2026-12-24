@extends('layouts.pengurus', ['seoTitle' => 'Acara dan tiket | DOT Teens'])
@php [$nanti, $lewat] = $events->partition(fn ($e) => substr($e->event_date, 0, 10) >= now()->toDateString()); @endphp

@push('gaya')
    <style>
        .acara li { flex-wrap: wrap; gap: 8px 20px; }
        .daftar.acara li > .poster { flex: none; width: 84px; height: 104px; object-fit: cover; background: #CFC6B0; display: grid; place-items: center; text-align: center; font-size: 14px; }
        .daftar.acara li > .ket { flex: 1 1 200px; min-width: 0; }
    </style>
@endpush

@section('isi')
<div class="atas" style="flex-wrap: wrap">
    <div><h1 class="judul merah">Acara dan tiket</h1><p class="tulis">yang tampil di kalender website</p></div>
    <a href="{{ route('events.create') }}" class="tombol">Tambah acara</a>
</div>

<section class="kertas">
    <h2>Pop-up di beranda website</h2>
    @if ($currentPopupEvent)
        <p style="margin-top: 0">Sekarang menampilkan <strong>{{ $currentPopupEvent->title }}</strong>.</p>
        <div class="baris" style="margin-bottom: 10px">
            <form action="{{ route('admin.events.toggle_popup', $currentPopupEvent->id) }}" method="POST" data-yakin="Matikan pop-up di beranda website?">@csrf<button class="tombol">Matikan</button></form>
            <a href="/" target="_blank" class="tautan">Lihat website</a>
        </div>
    @else
        <p style="margin-top: 0">Sedang mati. Pilih "Jadikan pop-up" di salah satu acara untuk menyalakannya.</p>
    @endif
</section>

@foreach (['Berikutnya' => $nanti->reverse(), 'Sudah lewat' => $lewat] as $judul => $isi)
    @if ($isi->isNotEmpty() || $loop->first)
        <h2>{{ $judul }}</h2>
        <ul class="daftar acara">
            @forelse ($isi as $e)
                <li>
                    @if ($e->image)<img class="poster" src="{{ asset('uploads/events/' . $e->image) }}" alt="" loading="lazy">@else<span class="poster">Belum ada poster</span>@endif
                    <div class="ket">
                        <p class="info">{{ $e->title }}</p>
                        <p>{{ \Carbon\Carbon::parse($e->event_date)->locale('id')->translatedFormat('l, j F Y') }}, jam {{ str_replace(':', '.', $e->time_formatted) }}<br>{{ $e->location }}</p>
                        <p><strong>{{ $e->total_registered }} mendaftar, {{ $e->total_attended }} hadir</strong></p>
                        <div class="baris">
                            <a class="tautan" href="{{ route('events.edit', $e->id) }}" aria-label="Ubah {{ $e->title }}">Ubah</a>
                            @unless ($e->is_popup)<form action="{{ route('admin.events.toggle_popup', $e->id) }}" method="POST">@csrf<button class="tautan" aria-label="Jadikan pop-up: {{ $e->title }}">Jadikan pop-up</button></form>@endunless
                            <a class="tautan" href="{{ route('admin.events.scan', $e->id) }}" aria-label="Scan tiket {{ $e->title }}">Scan tiket</a>
                            <form action="{{ route('events.destroy', $e->id) }}" method="POST" data-yakin="Hapus {{ $e->title }}?{{ $e->total_registered ? " Data {$e->total_registered} pendaftar ikut terhapus dan tidak bisa dikembalikan." : '' }}">@csrf @method('DELETE')<button class="tautan" aria-label="Hapus {{ $e->title }}">Hapus</button></form>
                        </div>
                    </div>
                    <a class="tombol" href="{{ route('admin.events.participants', $e->id) }}" aria-label="Lihat peserta {{ $e->title }}">Lihat peserta</a>
                </li>
            @empty
                <li><span>Belum ada acara yang dijadwalkan.</span></li>
            @endforelse
        </ul>
    @endif
@endforeach
@endsection
