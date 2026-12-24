@extends('layouts.pengurus', ['seoTitle' => 'Aktivitas pengurus | DOT Teens', 'menuKini' => '/admin/dashboard'])

@section('isi')
<h1 class="judul merah">Aktivitas</h1>
<p class="tulis">siapa mengerjakan apa (CCTV)</p>
<form method="GET" class="baris" style="margin: 20px 0 26px">
    <div class="isi" style="margin: 0; flex: 0 1 340px"><label for="cari">Cari nama atau kegiatan</label><input id="cari" type="search" name="cari" value="{{ $cari }}"></div>
    <button class="tombol">Cari</button>
    @if ($cari !== '')<a href="{{ route('admin.aktivitas') }}" class="tautan">Tampilkan semua</a>@endif
</form>
<ul class="daftar">
    @forelse ($log as $l)
        <li>
            <div><p><strong>{{ $l->description }}</strong></p><p>{{ \App\Support\MenuPengurus::PERAN[$l->role] ?? $l->role }}, {{ Str::lower($l->action) }}</p></div>
            <span>{{ $l->created_at->locale('id')->translatedFormat('j M, H.i') }}</span>
        </li>
    @empty
        <li><span>{{ $cari === '' ? 'Belum ada catatan.' : 'Tidak ada yang cocok.' }}</span></li>
    @endforelse
</ul>
<p>Yang tampil paling banyak 100 catatan terbaru.</p>
@endsection
