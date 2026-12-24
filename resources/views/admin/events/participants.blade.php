@php
    $peranku = auth()->user()->role;
    $kelola = in_array($peranku, ['super_admin', 'div_acara']);
    $nomorAsli = fn ($n) => strlen(preg_replace('/\D/', '', (string) $n)) >= 8 && $n !== '08123456789'; // nomor pengganti kalau tidak diisi
@endphp
@extends('layouts.pengurus', ['seoTitle' => "Peserta {$event->title} | DOT Teens", 'menuKini' => $kelola ? '/admin/events' : '/admin/events/scan'])

@section('isi')
<h1 class="judul merah">{{ $event->title }}</h1>
<p class="tulis">{{ \Carbon\Carbon::parse($event->event_date)->locale('id')->translatedFormat('l, j F Y') }}, jam {{ str_replace(':', '.', $event->time_formatted) }}</p>
<p class="info" style="margin: 14px 0 8px">{{ $totalRegistered }} mendaftar, {{ $totalAttended }} hadir, {{ $totalPending }} belum datang</p>
<div class="baris">
    <a class="tombol" href="{{ route('admin.events.scan', $event->id) }}">Scan tiket</a>
    <button type="button" class="tautan" data-buka="kotakHadir">Catat yang datang tanpa tiket</button>
    <a class="tautan" href="{{ route('admin.events.export', $event->id) }}">Unduh untuk Excel</a>
    <a class="tautan" href="{{ route('admin.events.export_pdf', ['event_id' => $event->id, 'scope' => request('status') ?: 'all', 'category' => request('category'), 'search' => request('search')]) }}" target="_blank">{{ request()->anyFilled(['search', 'status', 'category']) ? 'Unduh PDF hasil pencarian' : 'Unduh PDF' }}</a>
    @if ($kelola || $peranku === 'div_pastoral')
        <form action="{{ route('admin.events.participants.sync_pastoral', $event->id) }}" method="POST" data-yakin="Masukkan {{ $totalAttended }} peserta yang hadir ke data jemaat dan absen {{ \Carbon\Carbon::parse($event->event_date)->locale('id')->translatedFormat('j F Y') }}?">@csrf<button class="tautan">Masukkan ke absen jemaat</button></form>
    @endif
</div>

<form method="GET" class="baris" style="margin: 26px 0 22px">
    <div class="isi" style="margin: 0; flex: 1 1 220px"><label for="pCari">Cari</label><input id="pCari" type="search" name="search" value="{{ request('search') }}" placeholder="Nama, tiket, nomor, sekolah"></div>
    <div class="isi" style="margin: 0; flex: 1 1 130px"><label for="pStatus">Kehadiran</label><select id="pStatus" name="status"><option value="">Semua</option><option value="attended" @selected(request('status') === 'attended')>Sudah hadir</option><option value="registered" @selected(request('status') === 'registered')>Belum datang</option></select></div>
    <div class="isi" style="margin: 0; flex: 1 1 130px"><label for="pKategori">Kategori</label><select id="pKategori" name="category"><option value="">Semua</option>@foreach ($kategori as $k)<option value="{{ $k }}" @selected(request('category') === $k)>{{ $k }}</option>@endforeach</select></div>
    <button class="tombol">Cari</button>
    @if (request()->anyFilled(['search', 'status', 'category']))<a href="{{ route('admin.events.participants', $event->id) }}" class="tautan">Tampilkan semua</a>@endif
</form>

<ul class="daftar">
    @forelse ($participants as $p)
        @php $hadir = $p->status === 'attended'; @endphp
        <li>
            <div>
                <p class="info">{{ $p->name }}</p>
                <p>{{ $p->category }}{{ $p->origin ? ", {$p->origin}" : '' }}{{ $p->email ? ", {$p->email}" : '' }}</p>
                @if ($hadir)<p><strong>Hadir{{ $p->attended_at ? ' ' . $p->attended_at->locale('id')->translatedFormat('j M, H.i') : '' }}</strong>, dicatat {{ $p->scanned_by ?? 'panitia' }}</p>@endif
                @if ($p->notes)<p>Catatan: {{ $p->notes }}</p>@endif
                <div class="baris">
                    <a class="tautan" href="{{ route('event.ticket', $p->ticket_code) }}" target="_blank">Tiket {{ $p->ticket_code }}</a>
                    @if ($nomorAsli($p->phone))<a class="tautan" href="https://wa.me/{{ \App\Support\Wa::nomor($p->phone) }}" target="_blank" rel="noopener">Chat {{ $p->phone }}</a>@endif
                    @if ($kelola)<form action="{{ route('admin.events.participants.delete', $p->id) }}" method="POST" data-yakin="Hapus {{ $p->name }} dari daftar peserta?">@csrf @method('DELETE')<button class="tautan" aria-label="Hapus {{ $p->name }}">Hapus</button></form>@endif
                </div>
            </div>
            <form action="{{ route('admin.events.participants.toggle', $p->id) }}" method="POST" @if ($hadir) data-yakin="Batalkan kehadiran {{ $p->name }}?" @endif>@csrf<button class="tombol {{ $hadir ? 'sudah' : '' }}" aria-pressed="{{ $hadir ? 'true' : 'false' }}" aria-label="{{ $hadir ? 'Sudah hadir' : 'Tandai hadir' }}: {{ $p->name }}">{{ $hadir ? 'Sudah hadir' : 'Tandai hadir' }}</button></form>
        </li>
    @empty
        <li><span>{{ $totalRegistered ? 'Tidak ada peserta yang cocok.' : 'Belum ada yang mendaftar.' }}</span></li>
    @endforelse
</ul>
@include('admin.halaman', ['isi' => $participants])
@endsection

@push('kotak')
<dialog id="kotakHadir" aria-labelledby="judulHadir">
    <form method="dialog" class="tutup"><button class="tautan">Tutup</button></form>
    <h2 id="judulHadir" class="judul">Catat peserta</h2>
    <form action="{{ route('admin.events.participants.manual', $event->id) }}" method="POST">
        @csrf
        <div class="isi"><label for="hNama">Nama lengkap</label><input id="hNama" name="name" maxlength="150" autocomplete="off" required></div>
        <div class="isi"><label for="hWa">WhatsApp <span class="opsional">(boleh kosong)</span></label><input id="hWa" type="tel" name="phone" maxlength="30" autocomplete="off"></div>
        <div class="isi"><label for="hKategori">Kategori</label><select id="hKategori" name="category">@foreach (['SMP', 'SMA', 'Kuliah', 'Umum', 'Volunteer'] as $k)<option @selected($k === 'SMA')>{{ $k }}</option>@endforeach</select></div>
        <div class="isi"><label for="hStatus">Kehadiran</label><select id="hStatus" name="status"><option value="attended">Sudah hadir</option><option value="registered">Mendaftar saja</option></select></div>
        <div class="isi"><label for="hAsal">Sekolah, Fire Cell, atau gereja <span class="opsional">(boleh kosong)</span></label><input id="hAsal" name="origin" maxlength="150"></div>
        <div class="isi"><label for="hCatatan">Catatan <span class="opsional">(boleh kosong)</span></label><input id="hCatatan" name="notes" maxlength="500"></div>
        <button class="tombol">Simpan</button>
    </form>
</dialog>
@endpush
