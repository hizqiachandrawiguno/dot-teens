@extends('layouts.pengurus', ['seoTitle' => 'Absen | DOT Teens'])

@push('gaya')
    <style>
        .atur { display: flex; flex-wrap: wrap; gap: 0 30px; margin-top: 18px; }
        .atur .isi { flex: 1 1 240px; max-width: 340px; }
        .absen { list-style: none; margin: 0; padding: 0; columns: 2; column-gap: 54px; }
        .absen li { break-inside: avoid; border-top: 2px solid var(--tinta); }
        .absen li[hidden] { display: none; }
        .absen label { display: flex; align-items: center; gap: 16px; padding: 10px 0; min-height: 56px; cursor: pointer; }
        .absen input { flex: none; width: 28px; height: 28px; margin: 0; accent-color: #2C5A3C; }
        .absen .info { font-size: 20px; overflow-wrap: anywhere; }
        .absen small { display: block; font-size: 15px; }
        .simpan { position: sticky; bottom: 0; display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-top: 10px; padding: 12px 0; background: var(--kertas); border-top: 2px solid var(--tinta); }
        .simpan p { margin: 0; font-weight: 700; }
        .simpan .tombol { flex: none; }
        @media (max-width: 820px) { .absen { columns: 1; } }
    </style>
@endpush

@section('isi')
<h1 class="judul merah">Absen</h1>
<p class="tulis">centang yang hadir</p>
@include('admin.jemaat.tab')

<div class="atur">
    <form method="GET" class="isi">
        <label for="tanggal">Tanggal</label>
        <input id="tanggal" type="date" name="tanggal" value="{{ $tanggal }}" max="{{ now()->toDateString() }}" required>
        <noscript><button class="tautan">Buka tanggal ini</button></noscript>
    </form>
    <div class="isi"><label for="cari">Cari nama</label><input id="cari" type="search" autocomplete="off"></div>
</div>

@if ($jemaat->isEmpty())
    <p>Belum ada data jemaat. Masukkan lewat <a href="{{ route('admin.jemaat') }}">Data jemaat</a>.</p>
@else
<form action="/admin/pastoral/attendance" method="POST" id="absen">
    @csrf
    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
    <ul class="absen">
        @foreach ($jemaat as $m)
            <li data-nama="{{ Str::lower($m->name) }}">
                <label>
                    <input type="checkbox" name="hadir[]" value="{{ $m->id }}" autocomplete="off" @checked($hadir->has($m->id))>
                    <span class="info">{{ $m->name }}@if ($m->fire_cell)<small>{{ $m->fire_cell }}</small>@endif</span>
                </label>
                @if ($hadir->has($m->id))<input type="hidden" name="semula[]" value="{{ $m->id }}">@endif
            </li>
        @endforeach
    </ul>
    <p id="takAda" hidden>Tidak ada nama yang cocok.</p>
    <div class="simpan"><p id="jumlah" role="status">{{ $hadir->count() }} hadir</p><button class="tombol">Simpan absen</button></div>
</form>
@endif
@endsection

@push('akhir')
<script>
(() => {
    const form = document.getElementById('absen'), tanggal = document.getElementById('tanggal');
    let berubah = false;
    tanggal.addEventListener('change', () => {
        if (!tanggal.value) return;
        if (berubah && !confirm('Centang yang belum disimpan akan hilang. Tetap ganti tanggal?')) { tanggal.value = tanggal.defaultValue; return; }
        berubah = false;
        tanggal.form.submit();
    });
    if (!form) return;
    form.addEventListener('change', () => {
        berubah = true;
        document.getElementById('jumlah').textContent = form.querySelectorAll(':checked').length + ' hadir, belum disimpan';
    });
    form.addEventListener('submit', () => { berubah = false; });
    addEventListener('beforeunload', (e) => { if (berubah) e.preventDefault(); });
    document.getElementById('cari').addEventListener('input', (e) => {
        const kata = e.target.value.trim().toLowerCase();
        let ada = 0;
        form.querySelectorAll('li').forEach((li) => { li.hidden = !li.dataset.nama.includes(kata); ada += !li.hidden; });
        document.getElementById('takAda').hidden = ada > 0;
    });
})();
</script>
@endpush
