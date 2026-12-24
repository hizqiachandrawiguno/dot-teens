@extends('layouts.pengurus', ['seoTitle' => 'Jadwal Fire Cell | DOT Teens', 'menuKini' => '/admin/jadwal-cell'])

@section('isi')
<h1 class="judul merah">{{ $ubah ? 'Ubah jadwal' : 'Jadwal Fire Cell' }}</h1>
<p class="tulis">tampil di beranda dan halaman Fire Cell</p>

<section class="kertas" style="max-width: 640px">
    <h2>{{ $ubah ? $ubah->cell_group_name : 'Tambah jadwal' }}</h2>
    <form action="{{ $ubah ? "/admin/cell-schedule/update/{$ubah->id}" : '/admin/cell-schedule/add' }}" method="POST">
        @csrf
        <div class="isi"><label for="jNama">Fire Cell</label><input id="jNama" name="cell_group_name" list="namaCell" value="{{ old('cell_group_name', $ubah?->cell_group_name) }}" maxlength="255" autocomplete="off" required></div>
        <datalist id="namaCell">@foreach ($fireCells as $c)<option value="{{ $c['nama'] }}">@endforeach</datalist>
        <div class="kolom" style="display: grid; gap: 0 24px">
            <div class="isi"><label for="jTanggal">Tanggal</label><input id="jTanggal" type="date" name="meeting_date" value="{{ old('meeting_date', $ubah ? substr($ubah->meeting_date, 0, 10) : '') }}" required></div>
            <div class="isi"><label for="jJam">Jam</label><input id="jJam" type="time" name="meeting_time" value="{{ old('meeting_time', $ubah ? date('H:i', strtotime($ubah->meeting_time)) : '') }}" required></div>
        </div>
        <div class="isi"><label for="jTempat">Tempat</label><input id="jTempat" name="location" value="{{ old('location', $ubah?->location) }}" maxlength="255" required></div>
        <div class="isi"><label for="jWa">WhatsApp ketua</label><input id="jWa" type="tel" name="leader_phone" value="{{ old('leader_phone', $ubah?->leader_phone) }}" maxlength="20" placeholder="0812..." required><small>Dipakai untuk tombol "Tanya kakaknya" di website.</small></div>
        <div class="baris">
            <button class="tombol">{{ $ubah ? 'Simpan perubahan' : 'Pasang jadwal' }}</button>
            @if ($ubah)<a href="{{ route('admin.jadwal') }}" class="tautan">Batal</a>@endif
        </div>
    </form>
</section>

@unless ($ubah)
    @foreach (['Berikutnya' => $nanti, 'Sudah lewat, tidak tampil lagi di website' => $lewat] as $judul => $isi)
        @if ($isi->isNotEmpty() || $loop->first)
            <h2>{{ $judul }}</h2>
            <ul class="daftar">
                @forelse ($isi as $j)
                    <li>
                        <div>
                            <p class="info">{{ $j->cell_group_name }}</p>
                            <p>{{ \Carbon\Carbon::parse($j->meeting_date)->locale('id')->translatedFormat('l, j F') }}, jam {{ date('H.i', strtotime($j->meeting_time)) }}, {{ $j->location }}</p>
                        </div>
                        <div class="baris">
                            <a href="/admin/cell-schedule/edit/{{ $j->id }}" class="tautan" aria-label="Ubah jadwal {{ $j->cell_group_name }}">Ubah</a>
                            <form action="/admin/cell-schedule/delete/{{ $j->id }}" method="POST" data-yakin="Hapus jadwal {{ $j->cell_group_name }}?">@csrf<button class="tautan" aria-label="Hapus jadwal {{ $j->cell_group_name }}">Hapus</button></form>
                        </div>
                    </li>
                @empty
                    <li><span>Belum ada jadwal.</span></li>
                @endforelse
            </ul>
        @endif
    @endforeach
@endunless
@endsection
