@extends('layouts.pengurus', ['seoTitle' => 'Kosongkan data jemaat | DOT Teens', 'menuKini' => '/admin/pastoral'])

@section('isi')
<h1 class="judul merah">Mulai dari nol</h1>
<p class="tulis">pelan-pelan, ini tidak bisa dibatalkan</p>
<a class="tautan" href="{{ route('admin.jemaat') }}">Kembali ke data jemaat</a>

<p><strong>Yang dihapus:</strong> {{ $jemaat }} jemaat dan {{ $absen }} catatan absen.<br>
<strong>Yang tetap ada:</strong> kas, acara, peserta acara, tamu, foto, pokok doa, dan akun pengurus.</p>

<h2>1. Unduh dua cadangan</h2>
<ul class="daftar">
    @foreach (['jemaat' => 'Data jemaat', 'absen' => 'Catatan absen'] as $jenis => $nama)
        <li><div><p class="info">{{ $nama }}</p><p>{{ isset($sudah[$jenis]) ? 'Sudah diunduh' : 'Belum diunduh, atau sudah lewat satu jam' }}</p></div>
            <a class="tautan" href="{{ route('admin.cadangan', $jenis) }}">Unduh</a></li>
    @endforeach
</ul>
<p>Setelah keduanya terunduh, <a href="{{ route('admin.kosongkan') }}">muat ulang halaman ini</a>.</p>

<h2>2. Hapus</h2>
<form action="{{ route('admin.kosongkan') }}" method="POST" style="max-width: 460px" data-yakin="Hapus {{ $jemaat }} jemaat dan {{ $absen }} catatan absen sekarang? Ini tidak bisa dibatalkan.">
    @csrf @method('DELETE')
    <div class="isi"><label for="kata">Ketik HAPUS SEMUA</label><input id="kata" name="kata" autocomplete="off" autocapitalize="characters" required @disabled(count($sudah) < 2)></div>
    <label class="pilihan" style="margin-bottom: 18px"><input type="checkbox" name="periksa" value="1" required @disabled(count($sudah) < 2)> <span>Saya sudah membuka kedua berkasnya, dan isinya benar</span></label>
    <button class="tombol" @disabled(count($sudah) < 2)>Hapus data jemaat</button>
    @if (count($sudah) < 2)<p>Tombolnya aktif setelah kedua cadangan diunduh.</p>@endif
</form>
@endsection
@include('partials.gaya-isian')
