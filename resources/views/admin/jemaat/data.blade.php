@extends('layouts.pengurus', ['seoTitle' => 'Data jemaat | DOT Teens', 'menuKini' => '/admin/pastoral'])

@section('isi')
<h1 class="judul merah">Data jemaat</h1>
<p class="tulis">jaga baik-baik, ini data pribadi mereka</p>
@include('admin.jemaat.tab')

<form method="GET" class="baris" style="margin: 18px 0 20px">
    <div class="isi" style="margin: 0; flex: 0 1 340px"><label for="cari">Cari nama</label><input id="cari" type="search" name="cari" value="{{ $cari }}"></div>
    <button class="tombol">Cari</button>
    @if ($cari !== '')<a href="{{ route('admin.jemaat') }}" class="tautan">Tampilkan semua</a>@endif
</form>

<h2>{{ $jemaat->total() }} orang{{ $cari !== '' ? ' yang cocok' : '' }}</h2>
<ul class="daftar">
    @forelse ($jemaat as $m)
        <li>
            <div>
                <p class="info">{{ $m->name }}</p>
                <p>{{ $m->fire_cell ?: 'Belum masuk Fire Cell' }}. {{ $m->attendances_max_attendance_date ? 'Terakhir datang ' . \Carbon\Carbon::parse($m->attendances_max_attendance_date)->locale('id')->translatedFormat('j F Y') : 'Belum pernah diabsen' }}</p>
            </div>
            <form action="{{ route('admin.pastoral.member.delete', $m->id) }}" method="POST" data-yakin="Hapus data {{ $m->name }} beserta semua absennya? Ini tidak bisa dibatalkan.">@csrf @method('DELETE')<button class="tautan" aria-label="Hapus {{ $m->name }}">Hapus</button></form>
            @include('admin.rincian')
        </li>
    @empty
        <li><span>{{ $cari === '' ? 'Belum ada data.' : 'Tidak ada nama yang cocok.' }}</span></li>
    @endforelse
</ul>
@include('admin.halaman', ['isi' => $jemaat])

<div class="kolom" style="margin-top: 20px">
    <section class="kertas">
        <h2>Form Gabung di website</h2>
        <p style="margin-top: 0">Sekarang <strong>{{ $formBuka ? 'dibuka' : 'ditutup' }}</strong>.</p>
        <form action="/admin/toggle-form" method="POST" data-yakin="{{ $formBuka ? 'Tutup form Gabung di website?' : 'Buka form Gabung di website?' }}">@csrf<button class="tombol" style="margin-bottom: 14px">{{ $formBuka ? 'Tutup form' : 'Buka form' }}</button></form>
    </section>
    <section class="kertas">
        <h2>Masukkan dari Excel</h2>
        <form action="/admin/pastoral/import" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="isi">
                <label for="csv">File CSV</label><input id="csv" type="file" name="csv_file" accept=".csv,.txt" required>
                <small>Di Excel pilih Simpan Sebagai, lalu CSV. Baris pertama dianggap judul kolom. Urutannya: nama, WhatsApp, tanggal lahir, alamat, Fire Cell, hobi, Instagram, email, nama orang tua, WhatsApp orang tua, sekolah.</small>
                <small>Nama yang sama akan diperbarui, bukan dibuat dua kali.</small>
            </div>
            <button class="tombol" style="margin-bottom: 14px">Masukkan</button>
        </form>
    </section>
</div>
@endsection
