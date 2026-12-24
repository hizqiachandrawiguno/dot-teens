@extends('layouts.pengurus', ['seoTitle' => 'Absen di pintu | DOT Teens'])

@section('isi')
<h1 class="judul merah">Di pintu</h1>
<p class="tulis">{{ $minggu ? 'sambut mereka satu-satu' : 'siap-siap buat hari Minggu' }}</p>

@if (! $minggu)
    <p>Halaman ini dipakai hari Minggu. Absen berikutnya {{ $hari->locale('id')->translatedFormat('l, j F Y') }}, jam {{ str_replace(':', '.', \App\Support\Hadir::MULAI) }} sampai {{ str_replace(':', '.', \App\Support\Hadir::SELESAI) }}.</p>
    <a class="tombol" href="{{ route('admin.pintu.qr') }}">Buka QR absen</a>
@else
<p class="info" id="jumlah" style="font-size: 30px; margin: 18px 0" aria-live="polite">{{ $hadir->count() }} sudah hadir</p>
<div class="isi" style="max-width: 460px"><label for="cari">Tidak bawa HP? Cari namanya</label><input id="cari" type="search" autocomplete="off"></div>
<ul class="daftar" id="ketemu" hidden>
    @foreach ($orang as $m)
        <li hidden data-cari="{{ mb_strtolower("{$m->name} {$m->nickname}") }}">
            <div><p class="info">{{ $m->name }}</p><p>{{ $m->grade ? $m->nama_kelas : 'Kelas belum diisi' }}</p></div>
            <form action="{{ route('admin.pintu.hadir', $m->id) }}" method="POST">@csrf<input type="hidden" name="hadir" value="1">
                <button class="tombol {{ $hadir->has($m->id) ? 'sudah' : '' }}" @disabled($hadir->has($m->id)) aria-label="Catat hadir {{ $m->name }}">{{ $hadir->has($m->id) ? 'Sudah hadir' : 'Catat hadir' }}</button></form>
        </li>
    @endforeach
</ul>
<p id="takAda" hidden>Namanya belum ada.</p>
<a class="tautan" href="{{ route('hadir.isi', ['kode' => $kode, 'pinjam' => 1]) }}" target="_blank" rel="noopener">Isi data anak baru di HP ini</a>

<h2>Baru masuk</h2>
<ul class="daftar" id="datang">
    @forelse ($datang as $m)
        <li>
            <div><p class="info">{{ $m->name }}</p><p>{{ $m->grade ? $m->nama_kelas : 'Kelas belum diisi' }}, jam {{ $hadir[$m->id]->created_at->format('H.i') }}@if ($m->attendances_count === 1). <strong class="merah">Baru pertama datang</strong>@endif</p></div>
            <form action="{{ route('admin.pintu.hadir', $m->id) }}" method="POST" data-yakin="Batalkan kehadiran {{ $m->name }} hari ini?">@csrf<input type="hidden" name="hadir" value="0"><button class="tautan" aria-label="Batalkan kehadiran {{ $m->name }}">Batalkan</button></form>
        </li>
    @empty
        <li><span>Belum ada yang datang.</span></li>
    @endforelse
</ul>
@endif
@endsection

@if ($minggu)
@push('akhir')
<script>
const cari = document.getElementById('cari');
const saring = () => {
    const kata = cari.value.trim().toLowerCase();
    let ada = 0;
    document.querySelectorAll('#ketemu li').forEach((li) => { li.hidden = !kata || !li.dataset.cari.includes(kata) || ++ada > 8; });
    document.getElementById('ketemu').hidden = !ada;
    document.getElementById('takAda').hidden = !kata || ada > 0;
};
cari.addEventListener('input', saring);
// Angka dan daftar ikut bergerak saat anak-anak absen dari HP masing-masing
setInterval(async () => {
    if (document.hidden) return;
    try {
        const r = await fetch(location.href);
        if (!r.ok || r.redirected) return;
        const baru = new DOMParser().parseFromString(await r.text(), 'text/html');
        ['jumlah', 'ketemu', 'datang'].forEach((id) => {
            const lama = document.getElementById(id), isi = baru.getElementById(id);
            if (isi && !lama.contains(document.activeElement)) lama.innerHTML = isi.innerHTML;
        });
        saring();
    } catch {}
}, 20000);
</script>
@endpush
@endif
