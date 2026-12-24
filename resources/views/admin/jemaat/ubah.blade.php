@extends('layouts.pengurus', ['seoTitle' => 'Ubah data jemaat | DOT Teens', 'menuKini' => '/admin/pastoral'])
@php
    use App\Support\FormJemaat;
    $data = $m->only(['name', 'nickname', 'instagram', 'address', 'district', 'school', 'parent_name', 'parent_phone', 'interests']) + [
        'phone_number' => $m->phone_number === '-' ? '' : $m->phone_number,
        'birth_date' => $m->tanggal_lahir?->format('Y-m-d'),
        'grade' => $m->kelas_kini,
        'fire_cell' => $m->fire_cell ?: match ($m->fire_cell_ragu) { true => 'tidak-tahu', false => 'belum', null => '' },
    ];
@endphp

@section('isi')
<h1 class="judul merah">{{ $m->panggilan }}</h1>
<p class="tulis">{{ $m->inactive_at ? 'sedang tidak aktif' : 'perbaiki yang salah' }}</p>
<a class="tautan" href="{{ route('admin.jemaat') }}">Kembali ke data jemaat</a>
@if ($m->fire_cell && ! in_array($m->fire_cell, FormJemaat::fireCell(), true))<p>Fire Cell yang dulu diketik: <strong>{{ $m->fire_cell }}</strong>. Pilih yang benar di bawah.</p>@endif

<form action="{{ route('admin.jemaat.ubah', $m->id) }}" method="POST" novalidate style="max-width: 620px; margin-top: 16px">
    @csrf @method('PUT')
    @include('partials.isian-jemaat', ['awal' => 'u', 'data' => $data, 'hanya' => array_diff(array_merge(...FormJemaat::LANGKAH), ['consent'])])
    <button class="tombol">Simpan</button>
</form>

<h2>Lainnya</h2>
<div class="baris">
    <form action="{{ route('admin.jemaat.aksi', $m->id) }}" method="POST" @unless ($m->inactive_at) data-yakin="Tandai {{ $m->name }} tidak aktif? Datanya tetap ada, dan aktif lagi kalau dia absen." @endunless>@csrf<input type="hidden" name="aksi" value="{{ $m->inactive_at ? 'aktif' : 'nonaktif' }}"><button class="tautan">{{ $m->inactive_at ? 'Aktifkan lagi' : 'Tandai tidak aktif' }}</button></form>
    @if ($m->device_token)<form action="{{ route('admin.jemaat.aksi', $m->id) }}" method="POST" data-yakin="Putuskan HP {{ $m->name }}? Absen berikutnya dia harus memasukkan nomor WhatsApp dan tanggal lahir.">@csrf<input type="hidden" name="aksi" value="putuskan"><button class="tautan">HP hilang, putuskan</button></form>@endif
    <form action="{{ route('admin.pastoral.member.delete', $m->id) }}" method="POST" data-yakin="Hapus data {{ $m->name }} beserta semua absennya? Ini tidak bisa dibatalkan.">@csrf @method('DELETE')<button class="tautan">Hapus data</button></form>
</div>
@endsection
