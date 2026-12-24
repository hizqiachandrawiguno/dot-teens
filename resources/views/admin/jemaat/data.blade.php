@extends('layouts.pengurus', ['seoTitle' => 'Data jemaat | DOT Teens', 'menuKini' => '/admin/pastoral'])

@push('gaya')
    <style>.saring { margin: 18px 0 6px !important; } .saring .isi { margin: 0; flex: 1 1 150px; }</style>
@endpush

@section('isi')
<h1 class="judul merah">Data jemaat</h1>
<p class="tulis">jaga baik-baik, ini data pribadi mereka</p>
@include('admin.jemaat.tab')

@php use App\Support\FormJemaat; @endphp
@if ($kurang)<p style="margin: 16px 0 0"><strong>{{ $kurang }} orang datanya belum lengkap.</strong> <a href="?status=kurang">Lihat</a>. Mereka diminta melengkapi saat absen berikutnya.</p>@endif
<form method="GET" class="baris saring">
    <div class="isi" style="flex-basis: 230px"><label for="cari">Cari nama</label><input id="cari" type="search" name="cari" value="{{ $saring['cari'] }}"></div>
    @foreach ([
        'kelas' => ['Kelas', FormJemaat::KELAS], 'sekolah' => ['Sekolah', $sekolah->combine($sekolah)], 'kecamatan' => ['Kecamatan', $kecamatan->combine($kecamatan)],
        'cell' => ['Fire Cell', ['belum' => 'Belum punya'] + $cell->combine($cell)->all()], 'minat' => ['Minat pelayanan', FormJemaat::MINAT], 'status' => ['Status', ['kurang' => 'Data belum lengkap', 'nonaktif' => 'Tidak aktif']],
    ] as $n => [$nama, $pilihan])
        <div class="isi"><label for="s{{ $n }}">{{ $nama }}</label><select id="s{{ $n }}" name="{{ $n }}"><option value="">Semua</option>@foreach ($pilihan as $k => $v)<option value="{{ $k }}" @selected($saring[$n] === (string) $k)>{{ $v }}</option>@endforeach</select></div>
    @endforeach
    <button class="tombol">Cari</button>
    @if ($disaring)<a href="{{ route('admin.jemaat') }}" class="tautan">Tampilkan semua</a>@endif
</form>

<div class="atas" style="flex-wrap: wrap; align-items: baseline; gap: 0 26px"><h2 style="margin-top: 26px">{{ $jemaat->total() }} orang{{ $disaring ? ' yang cocok' : '' }}</h2><a class="tautan" href="{{ route('admin.jemaat.unduh', array_filter($saring)) }}">Unduh untuk Excel</a></div>
<ul class="daftar">
    @forelse ($jemaat as $m)
        <li>
            <div>
                <p class="info">{{ $m->name }}</p>
                <p>{{ $m->grade ? $m->nama_kelas . '. ' : '' }}{{ $m->fire_cell ?: 'Belum masuk Fire Cell' }}. {{ $m->attendances_max_attendance_date ? 'Terakhir datang ' . \Carbon\Carbon::parse($m->attendances_max_attendance_date)->locale('id')->translatedFormat('j F Y') : 'Belum pernah diabsen' }}</p>
            </div>
            <a class="tautan" href="{{ route('admin.jemaat.ubah', $m->id) }}" aria-label="Ubah data {{ $m->name }}">Ubah</a>
            @include('admin.rincian')
        </li>
    @empty
        <li><span>{{ ! $disaring ? 'Belum ada data.' : 'Tidak ada nama yang cocok.' }}</span></li>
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

@if (auth()->user()->role === 'super_admin')
    <p style="margin-top: 34px"><a class="tautan" href="{{ route('admin.kosongkan') }}">Cadangkan dan kosongkan data jemaat</a></p>
@endif
@endsection
