@extends('layouts.pengurus', ['seoTitle' => 'Akun pengurus | DOT Teens'])
@php $peran = \App\Support\MenuPengurus::PERAN; @endphp

@push('gaya')
    <style>
        .ubah-peran { display: flex; align-items: center; gap: 12px; }
        .ubah-peran select { min-height: 44px; border: 0; border-bottom: 2.5px solid var(--tinta); border-radius: 0; background: transparent; color: inherit; font: 500 17px Karla, sans-serif; max-width: 190px; }
    </style>
@endpush

@section('isi')
<h1 class="judul merah">Akun pengurus</h1>
<p class="tulis">siapa yang boleh masuk, dan ke ruang mana</p>

<section class="kertas">
    <h2>Menunggu persetujuan</h2>
    @if ($menunggu->isEmpty())
        <p style="margin-top: 0">Tidak ada yang menunggu.</p>
    @else
        <ul class="daftar">
            @foreach ($menunggu as $u)
                <li>
                    <div><p class="info">{{ $u->name }}</p><p>{{ $u->email }}, minta {{ $peran[$u->role] ?? $u->role }}</p></div>
                    <div class="baris">
                        <form action="/admin/user/reject/{{ $u->id }}" method="POST" data-yakin="Tolak dan hapus permintaan {{ $u->name }}?">@csrf<button class="tautan" aria-label="Tolak {{ $u->name }}">Tolak</button></form>
                        <form action="/admin/user/approve/{{ $u->id }}" method="POST" data-yakin="Beri {{ $u->name }} akses {{ $peran[$u->role] ?? $u->role }}?">@csrf<button class="tombol" aria-label="Terima {{ $u->name }}">Terima</button></form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>

@foreach ($pengurus as $kunci => $orang)
    <h2>{{ $peran[$kunci] ?? $kunci }} ({{ $orang->count() }})</h2>
    <ul class="daftar">
        @foreach ($orang as $u)
            <li>
                <div><p class="info">{{ $u->name }}{{ $u->is(auth()->user()) ? ' (kamu)' : '' }}</p><p>{{ $u->email }}</p></div>
                @unless ($u->is(auth()->user()))
                    <div class="baris">
                        <form action="/admin/user/role/{{ $u->id }}" method="POST" class="ubah-peran" data-yakin="Ubah peran {{ $u->name }}?">
                            @csrf
                            <select name="role" aria-label="Peran {{ $u->name }}">
                                @foreach ($peran as $k => $nama)<option value="{{ $k }}" @selected($k === $u->role)>{{ $nama }}</option>@endforeach
                            </select>
                            <button class="tautan">Ubah</button>
                        </form>
                        <form action="/admin/user/delete/{{ $u->id }}" method="POST" data-yakin="Cabut akses dan hapus akun {{ $u->name }}?">@csrf<button class="tautan" aria-label="Hapus akun {{ $u->name }}">Hapus</button></form>
                    </div>
                @endunless
            </li>
        @endforeach
    </ul>
@endforeach
@endsection
