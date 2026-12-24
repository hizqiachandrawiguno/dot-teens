@extends('layouts.pengurus', ['seoTitle' => 'Uang kas anak | DOT Teens', 'menuKini' => '/admin/kas'])
@php
    use App\Support\Uang;
    $lunas = $aktif->where('sisa', 0)->count();
    $bayar = old('kotak') === 'bayar';
@endphp

@section('isi')
<h1 class="judul merah">Uang kas</h1>
<p class="tulis">lima ribu seminggu, dari kita untuk kita</p>
@include('admin.kas.tab')

<p class="info" style="margin: 18px 0 8px; font-size: 22px">{{ $lunas }} dari {{ $aktif->count() }} orang sudah lunas. Belum dibayar {{ Uang::rp($aktif->sum('sisa')) }}.</p>
<div class="baris">
    <button type="button" class="tombol" data-bayar>Catat uang kas</button>
    <button type="button" class="tautan" data-orang>Tambah orang</button>
    <a class="tautan" href="{{ route('admin.kas.export') }}">Unduh untuk Excel</a>
    <form action="{{ route('admin.kas.sync_members') }}" method="POST" data-yakin="Masukkan semua nama di data jemaat yang belum ada di daftar ini?">@csrf<button class="tautan">Ambil dari data jemaat</button></form>
</div>

<form method="GET" class="baris saring">
    <div class="isi cari"><label for="sCari">Cari</label><input id="sCari" type="search" name="cari" value="{{ $saring['cari'] }}" placeholder="Nama atau nomor"></div>
    <div class="isi"><label for="sStatus">Status</label><select id="sStatus" name="status"><option value="">Semua</option>@foreach (['belum' => 'Masih ada sisa', 'sebagian' => 'Baru sebagian', 'lunas' => 'Lunas', 'nonaktif' => 'Tidak aktif'] as $k => $nama)<option value="{{ $k }}" @selected($saring['status'] === $k)>{{ $nama }}</option>@endforeach</select></div>
    <div class="isi"><label for="sKelompok">Kelompok</label><select id="sKelompok" name="kelompok"><option value="">Semua</option>@foreach ($kelompok as $k)<option @selected($saring['kelompok'] === $k)>{{ $k }}</option>@endforeach</select></div>
    <button class="tombol">Cari</button>
    @if ($disaring)<a class="tautan" href="{{ route('admin.kas.anak') }}">Tampilkan semua</a>@endif
</form>

<ul class="daftar">
    @forelse ($orang as $v)
        <li>
            <div>
                <p class="info">{{ $v->name }}</p>
                <p>{{ $v->division }}{{ $v->is_active ? '' : ', tidak aktif' }}</p>
                @if ($v->sisa)
                    <p><strong class="merah">Sisa {{ Uang::rp($v->sisa) }}.</strong> {{ $v->belum }}.</p>
                @else
                    <p><strong class="hijau">Lunas</strong></p>
                @endif
                @if ($v->notes && ! str_starts_with($v->notes, 'Akun Kas') && ! str_starts_with($v->notes, 'Sinkronisasi'))<p>Catatan: {{ $v->notes }}</p>@endif
                <div class="baris">
                    @if ($v->sisa && $v->is_active && $v->punya_nomor)<a class="tautan" href="{{ route('admin.kas.send_wa', $v->id) }}" target="_blank" rel="noopener" aria-label="Ingatkan {{ $v->name }} lewat WhatsApp">Ingatkan lewat WA</a>@endif
                    @if (! $v->punya_nomor)<span>Nomor WhatsApp belum ada</span>@endif
                    <button type="button" class="tautan" aria-label="Ubah data {{ $v->name }}" data-orang="{{ json_encode(['id' => $v->id, 'name' => $v->name, 'phone' => $v->punya_nomor ? $v->phone : '', 'division' => $v->division, 'notes' => $v->notes, 'is_active' => (int) $v->is_active]) }}">Ubah</button>
                    @if (! $v->payments->sum('amount_paid'))<form action="{{ route('admin.kas.volunteer.delete', $v->id) }}" method="POST" data-yakin="Hapus {{ $v->name }} dari daftar uang kas?">@csrf<button class="tautan" aria-label="Hapus {{ $v->name }}">Hapus</button></form>@endif
                </div>
            </div>
            @if ($v->sisa && $v->is_active)<button type="button" class="tombol" data-bayar="{{ $v->id }}" aria-label="Catat bayar {{ $v->name }}">Catat bayar</button>@endif
        </li>
    @empty
        <li><span>{{ $disaring ? 'Tidak ada yang cocok.' : 'Belum ada nama. Pilih "Ambil dari data jemaat".' }}</span></li>
    @endforelse
</ul>
@endsection

@push('kotak')
<dialog id="kotakBayar" aria-labelledby="jBayar">
    <form method="dialog" class="tutup"><button class="tautan">Tutup</button></form>
    <h2 id="jBayar" class="judul">Catat uang kas</h2>
    <form action="{{ route('admin.kas.payment.store') }}" method="POST" enctype="multipart/form-data">
        @csrf <input type="hidden" name="kotak" value="bayar">
        <div class="isi"><label for="bNama">Nama</label><select id="bNama" name="cash_volunteer_id" required><option value="">Pilih nama</option>
            @foreach ($aktif as $v)<option value="{{ $v->id }}" data-sisa="{{ json_encode($periode->mapWithKeys(fn ($p) => [$p->id => $v->getPeriodDetail($p)->remaining])) }}" @selected($bayar && old('cash_volunteer_id') == $v->id)>{{ $v->name }}</option>@endforeach
        </select></div>
        <div class="isi"><label for="bBulan">Untuk bulan</label><select id="bBulan" name="period_id"><option value="">Yang paling lama belum dibayar</option>@foreach ($periode as $p)<option value="{{ $p->id }}" @selected($bayar && old('period_id') == $p->id)>{{ $p->name }} ({{ Uang::rp($p->amount) }})</option>@endforeach</select></div>
        <div class="isi" style="margin-bottom: 0"><label for="bJumlah">Jumlah (Rp)</label><input id="bJumlah" name="amount" value="{{ $bayar ? old('amount') : '' }}" inputmode="numeric" autocomplete="off" data-uang required></div>
        <div class="baris" id="bCepat" style="margin-bottom: 14px"></div>
        <div class="isi"><label for="bTanggal">Tanggal bayar</label><input id="bTanggal" type="date" name="paid_at" value="{{ $bayar ? old('paid_at') : now()->toDateString() }}" max="{{ now()->toDateString() }}" required></div>
        <div class="isi"><label for="bCara">Cara bayar</label><select id="bCara" name="payment_method">@foreach (['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'] as $k => $nama)<option value="{{ $k }}" @selected($bayar && old('payment_method') === $k)>{{ $nama }}</option>@endforeach</select></div>
        <div class="isi"><label for="bFoto">Foto bukti <span class="opsional">(boleh kosong)</span></label><input id="bFoto" type="file" name="proof_image" accept="image/jpeg,image/png,image/webp"><small>Paling besar {{ \App\Support\Unggah::batasMb() }} MB.</small></div>
        <div class="isi"><label for="bCatatan">Catatan <span class="opsional">(boleh kosong)</span></label><input id="bCatatan" name="notes" value="{{ $bayar ? old('notes') : '' }}" maxlength="500" placeholder="Titip lewat Kak Rio"></div>
        <button class="tombol">Simpan</button>
    </form>
</dialog>
<dialog id="kotakOrang" aria-labelledby="jOrang">
    <form method="dialog" class="tutup"><button class="tautan">Tutup</button></form>
    <h2 id="jOrang" class="judul">Tambah orang</h2>
    <form action="{{ route('admin.kas.volunteer.store') }}" method="POST" data-tambah="{{ route('admin.kas.volunteer.store') }}" data-ubah="{{ route('admin.kas.volunteer.update', 0) }}">
        @csrf
        <div class="isi"><label for="oNama">Nama lengkap</label><input id="oNama" name="name" maxlength="255" autocomplete="off" required></div>
        <div class="isi"><label for="oWa">WhatsApp anak atau orang tua <span class="opsional">(boleh kosong)</span></label><input id="oWa" type="tel" name="phone" maxlength="30" autocomplete="off"></div>
        <div class="isi"><label for="oKelompok">Fire Cell atau kelompok</label><input id="oKelompok" name="division" maxlength="100" list="daftarKelompok" required><datalist id="daftarKelompok">@foreach ($kelompok as $k)<option value="{{ $k }}">@endforeach</datalist></div>
        <div class="isi" id="oStatus"><label for="oAktif">Status</label><select id="oAktif" name="is_active"><option value="1">Aktif, ditagih uang kas</option><option value="0">Tidak aktif, tidak ditagih</option></select></div>
        <div class="isi"><label for="oCatatan">Catatan <span class="opsional">(boleh kosong)</span></label><input id="oCatatan" name="notes" maxlength="2000"></div>
        <button class="tombol">Simpan</button>
    </form>
</dialog>
@endpush

@push('akhir')
<script>
const el = (id) => document.getElementById(id);
const rupiah = (n) => n.toLocaleString('id-ID');
const perMinggu = {{ \App\Models\CashPeriod::PER_MINGGU }};

// Pilihan jumlah cepat: satu minggu, dua minggu, atau langsung lunas
function isiCepat() {
    const sisa = JSON.parse(el('bNama').selectedOptions[0]?.dataset.sisa || '{}');
    const total = el('bBulan').value ? (sisa[el('bBulan').value] || 0) : Object.values(sisa).reduce((a, b) => a + b, 0);
    const pilihan = [[perMinggu, '1 minggu'], [perMinggu * 2, '2 minggu']].filter(([n]) => n < total);
    if (total) pilihan.push([total, 'Lunas']);
    el('bCepat').replaceChildren(...pilihan.map(([n, nama]) => {
        const b = Object.assign(document.createElement('button'), { type: 'button', className: 'tautan', textContent: `${nama}, ${rupiah(n)}` });
        b.addEventListener('click', () => { el('bJumlah').value = rupiah(n); });
        return b;
    }));
    if (el('bNama').value && !total) el('bCepat').textContent = 'Sudah lunas.';
}
['bNama', 'bBulan'].forEach((id) => el(id).addEventListener('change', () => { el('bJumlah').value = ''; isiCepat(); }));
isiCepat();
document.querySelectorAll('[data-bayar]').forEach((b) => b.addEventListener('click', () => {
    if (b.dataset.bayar) { el('bNama').value = b.dataset.bayar; el('bBulan').value = ''; el('bJumlah').value = ''; isiCepat(); }
    bukaKotak('kotakBayar');
}));

// Satu kotak untuk menambah dan mengubah orang
document.querySelectorAll('[data-orang]').forEach((b) => b.addEventListener('click', () => {
    const o = b.dataset.orang ? JSON.parse(b.dataset.orang) : null, f = el('kotakOrang').querySelector('form[data-tambah]');
    f.action = o ? f.dataset.ubah.replace(/0$/, o.id) : f.dataset.tambah;
    el('jOrang').textContent = o ? 'Ubah data' : 'Tambah orang';
    el('oNama').value = o?.name ?? ''; el('oWa').value = o?.phone ?? ''; el('oKelompok').value = o?.division ?? 'Remaja DOT';
    el('oCatatan').value = o?.notes ?? ''; el('oAktif').value = o?.is_active ?? 1; el('oStatus').hidden = !o;
    bukaKotak('kotakOrang');
}));
</script>
@endpush
