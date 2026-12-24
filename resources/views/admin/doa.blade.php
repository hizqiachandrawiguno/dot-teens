@extends('layouts.pengurus', ['seoTitle' => 'Pokok doa | DOT Teens'])
@php
    $status = \App\Http\Controllers\DoaController::STATUS;
    $langkah = [
        'menunggu' => [['didoakan', 'Mulai doakan', true]],
        'didoakan' => [['menunggu', 'Kembalikan', false], ['terjawab', 'Sudah terjawab', true]],
        'terjawab' => [['didoakan', 'Doakan lagi', false]],
    ][$pilih];
@endphp

@section('isi')
<h1 class="judul merah">Pokok doa</h1>
<p class="tulis">doa orang benar besar kuasanya</p>
<nav class="baris" style="margin: 12px 0 8px" aria-label="Status doa">
    @foreach ($status as $kunci => $nama)
        <a class="tautan" href="{{ route('admin.doa', ['status' => $kunci] + $rentang) }}" @if ($pilih === $kunci) aria-current="page" @endif>{{ $nama }} ({{ $jumlah[$kunci] ?? 0 }})</a>
    @endforeach
</nav>

<ul class="daftar">
    @forelse ($doa as $d)
        <li>
            <div>
                <p class="info">{{ $d->name ?: 'Tanpa nama' }}</p>
                <p style="white-space: pre-line; max-width: 62ch">{{ $d->topic }}</p>
                <p><small>{{ $d->created_at?->locale('id')->translatedFormat('l, j F Y') }}</small></p>
            </div>
            <div class="baris">
                @foreach ($langkah as [$ke, $nama, $utama])
                    <form action="{{ route('admin.doa.status', [$d->id, $ke]) }}" method="POST">@csrf<button class="{{ $utama ? 'tombol' : 'tautan' }}" aria-label="{{ $nama }}: doa {{ $d->name ?: 'tanpa nama' }}">{{ $nama }}</button></form>
                @endforeach
            </div>
        </li>
    @empty
        <li><span>{{ ['menunggu' => 'Semua pokok doa sudah mulai didoakan.', 'didoakan' => 'Belum ada yang sedang didoakan.', 'terjawab' => 'Belum ada yang ditandai terjawab.'][$pilih] }}</span></li>
    @endforelse
</ul>

<details class="rincian" style="margin-top: 26px" @if ($rentang) open @endif>
    <summary>Pilih tanggal, unduh, atau hapus</summary>
    <form method="GET" class="baris" style="margin: 10px 0 14px">
        <input type="hidden" name="status" value="{{ $pilih }}">
        <div class="isi" style="margin: 0"><label for="dari">Dari</label><input id="dari" type="date" name="start_date" value="{{ $rentang['start_date'] ?? '' }}"></div>
        <div class="isi" style="margin: 0"><label for="sampai">Sampai</label><input id="sampai" type="date" name="end_date" value="{{ $rentang['end_date'] ?? '' }}"></div>
        <button class="tombol">Tampilkan</button>
        @if ($rentang)<a href="{{ route('admin.doa', ['status' => $pilih]) }}" class="tautan">Semua tanggal</a>@endif
    </form>
    <div class="baris">
        <a class="tautan" href="/admin/prayer/download{{ $rentang ? '?' . http_build_query($rentang) : '' }}">Unduh untuk Excel{{ $rentang ? ' (tanggal ini)' : '' }}</a>
        <form action="/admin/prayer/reset" method="POST" data-yakin="Hapus SEMUA pokok doa, dari semua tanggal dan status? Unduh dulu kalau masih perlu. Ini tidak bisa dibatalkan.">@csrf<button class="tautan">Hapus semua pokok doa</button></form>
    </div>
</details>
@endsection
