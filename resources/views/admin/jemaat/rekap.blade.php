@extends('layouts.pengurus', ['seoTitle' => 'Rekap absen | DOT Teens', 'menuKini' => '/admin/pastoral'])
@php $indo = fn ($t) => \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('l, j F Y'); @endphp

@section('isi')
<h1 class="judul merah">Rekap</h1>
<p class="tulis">siapa saja yang datang</p>
@include('admin.jemaat.tab')

@if (! $pilih)
    <p>Belum ada absen yang tersimpan.</p>
@else
    <form method="GET" class="isi" style="max-width: 420px; margin-top: 18px">
        <label for="filter">Tanggal</label>
        <select id="filter" name="filter_date" onchange="this.form.submit()">
            @unless ($tanggal->has($pilih))<option value="{{ $pilih }}" selected>{{ $indo($pilih) }} (0)</option>@endunless
            @foreach ($tanggal as $t => $jumlah)<option value="{{ $t }}" @selected($t === $pilih)>{{ $indo($t) }} ({{ $jumlah }})</option>@endforeach
        </select>
        <noscript><button class="tautan">Buka</button></noscript>
    </form>

    <h2>{{ $hadir->count() }} orang hadir, {{ $indo($pilih) }}</h2>
    <ul class="daftar">
        @forelse ($hadir as $m)
            <li><p class="info">{{ $m->name }}</p><span>{{ $m->fire_cell ?: 'Belum masuk Fire Cell' }}</span></li>
        @empty
            <li><span>Tidak ada absen di tanggal ini.</span></li>
        @endforelse
    </ul>
    <div class="baris" style="margin-top: 14px">
        <a class="tautan" href="{{ route('admin.absen', ['tanggal' => $pilih]) }}">Perbaiki absen tanggal ini</a>
        @if ($hadir->isNotEmpty())
            <form action="/admin/pastoral/recap/reset" method="POST" data-yakin="Hapus SEMUA absen {{ $indo($pilih) }}? Ini tidak bisa dibatalkan.">@csrf<input type="hidden" name="reset_date" value="{{ $pilih }}"><button class="tautan">Hapus absen tanggal ini</button></form>
        @endif
    </div>
@endif
@endsection
