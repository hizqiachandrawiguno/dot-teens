@extends('layouts.pengurus', ['seoTitle' => 'Kas | DOT Teens', 'menuKini' => '/admin/kas'])
@php
    use App\Models\{CashExpense, CashInflow};
    use App\Support\Uang;
    // Isian lama hanya dikembalikan ke kotak yang tadi dikirim
    $lama = fn ($kotak, $nama, $awal = '') => old('kotak') === $kotak ? old($nama, $awal) : $awal;
    $metode = ['cash' => 'tunai', 'transfer' => 'transfer', 'qris' => 'QRIS'];
@endphp

@push('gaya')
    <style>
        .saldo { font: 400 50px/1.1 'Contrail One', sans-serif; margin: 2px 0 10px; }
        .buku .uang { text-align: right; }
        .buku .uang small { display: block; font: 500 15px/1.4 Karla, sans-serif; }
        .buku li { flex-wrap: nowrap; align-items: flex-start; }
        @media (max-width: 820px) { .saldo { font-size: 42px; } .buku li { gap: 12px; } .daftar.buku li > :first-child { flex-basis: 0; } }
    </style>
@endpush

@section('isi')
<h1 class="judul merah">Kas</h1>
<p class="tulis">setiap rupiah ada catatannya</p>
@include('admin.kas.tab')

<section class="kertas" aria-label="Saldo">
    <p style="margin: 0">Saldo kas sekarang</p>
    <p class="saldo" id="saldo" data-isi="{{ Uang::rp($saldo) }}">{{ Uang::rp($saldo) }}</p>
    <p style="margin: 0">Bulan ini masuk <strong>{{ Uang::rp($bulanMasuk) }}</strong>, keluar <strong>{{ Uang::rp($bulanKeluar) }}</strong>.</p>
    <div class="baris" style="margin-top: 10px">
        <button type="button" class="tombol" data-buka="kotakMasuk">Catat masuk</button>
        <button type="button" class="tombol" data-buka="kotakKeluar">Catat keluar</button>
        <button type="button" class="tautan" id="tutupSaldo" aria-pressed="false">Sembunyikan saldo</button>
    </div>
    <details class="rincian">
        <summary>Uangnya dari mana dan ke mana</summary>
        <div class="kolom">
            @foreach ([1 => 'Masuk', 0 => 'Keluar'] as $arah => $nama)
                <dl style="display: block">
                    <div style="display: flex; justify-content: space-between; gap: 16px"><dt style="font-size: 17px">Semua uang {{ strtolower($nama) }}</dt><dd>{{ Uang::rp($sumber->get($arah)?->sum()) }}</dd></div>
                    @foreach ($sumber->get($arah, []) as $kategori => $jumlah)
                        <div style="display: flex; justify-content: space-between; gap: 16px; padding-left: 16px"><dt style="font-size: 17px">{{ $kategori }}</dt><dd style="font-weight: 500">{{ Uang::rp($jumlah) }}</dd></div>
                    @endforeach
                </dl>
            @endforeach
        </div>
    </details>
</section>

<div class="atas" style="flex-wrap: wrap; gap: 0 26px; align-items: baseline">
    <h2 style="margin-bottom: 0">Buku kas</h2>
    <a class="tautan" href="{{ route('admin.kas.export_cashflow') }}">Unduh untuk Excel</a>
</div>
<form method="GET" class="baris saring">
    <div class="isi cari"><label for="sCari">Cari</label><input id="sCari" type="search" name="cari" value="{{ $saring['cari'] }}" placeholder="Nama, keperluan, catatan"></div>
    <div class="isi"><label for="sJenis">Jenis</label><select id="sJenis" name="jenis">
        <option value="">Semua</option>
        @foreach ([1 => ['masuk', 'Uang masuk'], 0 => ['keluar', 'Uang keluar']] as $arah => [$nilai, $nama])
            <optgroup label="{{ $nama }}">
                <option value="{{ $nilai }}" @selected($saring['jenis'] === $nilai)>Semua {{ strtolower($nama) }}</option>
                @foreach ($jenisAda->get($arah, []) as $j)<option value="{{ $j->jenis }}" @selected($saring['jenis'] === $j->jenis)>{{ $j->kategori }}</option>@endforeach
            </optgroup>
        @endforeach
    </select></div>
    <div class="isi"><label for="sBulan">Bulan</label><input id="sBulan" type="month" name="bulan" value="{{ $saring['bulan'] }}"></div>
    <button class="tombol">Cari</button>
    @if ($disaring)<a class="tautan" href="{{ route('admin.kas') }}">Tampilkan semua</a>@endif
</form>
@if ($disaring)<p><strong>{{ $baris->total() }} catatan.</strong> Masuk {{ Uang::rp($cocokMasuk) }}, keluar {{ Uang::rp($cocokKeluar) }}.</p>@endif

<ul class="daftar buku">
    @forelse ($baris as $b)
        <li>
            <div>
                <p class="info">{{ $b->judul }}</p>
                <p>{{ \Carbon\Carbon::parse($b->tanggal)->locale('id')->translatedFormat('j M Y') }}, {{ $b->kategori }}@if ($b->masuk), {{ $metode[$b->metode] ?? $b->metode }}@endif</p>
                @if ($b->orang && $b->jenis !== 'kas')<p>Dari {{ $b->orang }}</p>@endif
                @if ($b->catatan)<p>{{ $b->catatan }}</p>@endif
                <div class="baris">
                    <span style="font-size: 15px">Dicatat {{ $b->oleh ?: 'Bendahara' }}</span>
                    @if ($b->bukti)<a class="tautan" href="{{ $b->bukti }}" target="_blank" rel="noopener" aria-label="Lihat bukti {{ $b->judul }}">Lihat bukti</a>@endif
                    <form action="{{ $b->hapus }}" method="POST" data-yakin="Hapus catatan {{ $b->judul }} ({{ Uang::rp($b->jumlah) }})? Saldonya ikut berubah.">@csrf<button class="tautan" aria-label="Hapus {{ $b->judul }}">Hapus</button></form>
                </div>
            </div>
            <span class="uang {{ $b->masuk ? 'hijau' : 'merah' }}">{{ $b->masuk ? '+' : '-' }}{{ Uang::rp($b->jumlah) }}<small style="color: var(--tinta)">Saldo {{ Uang::rp($b->saldo) }}</small></span>
        </li>
    @empty
        <li><span>{{ $disaring ? 'Tidak ada catatan yang cocok.' : 'Belum ada catatan.' }}</span></li>
    @endforelse
</ul>
@include('admin.halaman', ['isi' => $baris])
@endsection

@push('kotak')
<dialog id="kotakMasuk" aria-labelledby="jMasuk">
    <form method="dialog" class="tutup"><button class="tautan">Tutup</button></form>
    <h2 id="jMasuk" class="judul">Uang masuk</h2>
    <p>Uang kas anak dicatat di <a href="{{ route('admin.kas.anak') }}">Uang kas anak</a>.</p>
    <form action="{{ route('admin.kas.inflow.store') }}" method="POST" enctype="multipart/form-data">
        @csrf <input type="hidden" name="kotak" value="masuk">
        <div class="isi"><label for="mJumlah">Jumlah (Rp)</label><input id="mJumlah" name="amount" value="{{ $lama('masuk', 'amount') }}" inputmode="numeric" autocomplete="off" data-uang required></div>
        <div class="isi"><label for="mKategori">Dari</label><select id="mKategori" name="category">@foreach (CashInflow::KATEGORI as $k => $nama)<option value="{{ $k }}" @selected($lama('masuk', 'category') === $k)>{{ $nama }}</option>@endforeach</select></div>
        <div class="isi"><label for="mJudul">Keterangan</label><input id="mJudul" name="title" value="{{ $lama('masuk', 'title') }}" maxlength="255" placeholder="Jualan risol hari Sabtu" required></div>
        <div class="isi"><label for="mTanggal">Tanggal diterima</label><input id="mTanggal" type="date" name="received_date" value="{{ $lama('masuk', 'received_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
        <div class="isi"><label for="mCara">Cara bayar</label><select id="mCara" name="payment_method">@foreach (['transfer' => 'Transfer', 'cash' => 'Tunai', 'qris' => 'QRIS'] as $k => $nama)<option value="{{ $k }}" @selected($lama('masuk', 'payment_method') === $k)>{{ $nama }}</option>@endforeach</select></div>
        <div class="isi"><label for="mNama">Nama pemberi atau penanggung jawab <span class="opsional">(boleh kosong)</span></label><input id="mNama" name="payer_name" value="{{ $lama('masuk', 'payer_name') }}" maxlength="255" autocomplete="off"></div>
        <div class="isi"><label for="mWa">WhatsApp <span class="opsional">(boleh kosong)</span></label><input id="mWa" type="tel" name="phone" value="{{ $lama('masuk', 'phone') }}" maxlength="30" autocomplete="off"></div>
        <div class="isi"><label for="mFoto">Foto bukti <span class="opsional">(boleh kosong)</span></label><input id="mFoto" type="file" name="proof_image" accept="image/jpeg,image/png,image/webp"><small>Paling besar {{ \App\Support\Unggah::batasMb() }} MB.</small></div>
        <div class="isi"><label for="mCatatan">Catatan <span class="opsional">(boleh kosong)</span></label><input id="mCatatan" name="notes" value="{{ $lama('masuk', 'notes') }}" maxlength="2000"></div>
        <button class="tombol">Simpan</button>
    </form>
</dialog>
<dialog id="kotakKeluar" aria-labelledby="jKeluar">
    <form method="dialog" class="tutup"><button class="tautan">Tutup</button></form>
    <h2 id="jKeluar" class="judul">Uang keluar</h2>
    <form action="{{ route('admin.kas.expense.store') }}" method="POST" enctype="multipart/form-data">
        @csrf <input type="hidden" name="kotak" value="keluar">
        <div class="isi"><label for="kJumlah">Jumlah (Rp)</label><input id="kJumlah" name="amount" value="{{ $lama('keluar', 'amount') }}" inputmode="numeric" autocomplete="off" data-uang required></div>
        <div class="isi"><label for="kJudul">Untuk apa</label><input id="kJudul" name="title" value="{{ $lama('keluar', 'title') }}" maxlength="255" placeholder="Nasi kotak rapat pengurus" required></div>
        <div class="isi"><label for="kKategori">Kategori</label><select id="kKategori" name="category">@foreach (CashExpense::KATEGORI as $k)<option @selected($lama('keluar', 'category') === $k)>{{ $k }}</option>@endforeach</select></div>
        <div class="isi"><label for="kTanggal">Tanggal</label><input id="kTanggal" type="date" name="expense_date" value="{{ $lama('keluar', 'expense_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
        <div class="isi"><label for="kFoto">Foto nota <span class="opsional">(boleh kosong)</span></label><input id="kFoto" type="file" name="receipt_image" accept="image/jpeg,image/png,image/webp"><small>Paling besar {{ \App\Support\Unggah::batasMb() }} MB.</small></div>
        <div class="isi"><label for="kCatatan">Catatan <span class="opsional">(boleh kosong)</span></label><input id="kCatatan" name="notes" value="{{ $lama('keluar', 'notes') }}" maxlength="2000" placeholder="10 porsi, 15.000 per porsi"></div>
        <button class="tombol">Simpan</button>
    </form>
</dialog>
@endpush

@push('akhir')
<script>
// Saldo bisa ditutup kalau ada orang di sebelah. HP ini mengingat pilihannya.
const saldo = document.getElementById('saldo'), tutupSaldo = document.getElementById('tutupSaldo');
const aturSaldo = (tutup) => {
    saldo.textContent = tutup ? 'Rp ...' : saldo.dataset.isi;
    tutupSaldo.textContent = tutup ? 'Tampilkan saldo' : 'Sembunyikan saldo';
    tutupSaldo.setAttribute('aria-pressed', tutup);
};
let saldoTutup = false;
try { saldoTutup = localStorage.saldoTutup === '1'; } catch {}
aturSaldo(saldoTutup);
tutupSaldo.addEventListener('click', () => { aturSaldo(saldoTutup = !saldoTutup); try { localStorage.saldoTutup = saldoTutup ? '1' : ''; } catch {} });
</script>
@endpush
