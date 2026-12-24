@extends('layouts.pengurus', ['seoTitle' => 'Bulan dan rekening kas | DOT Teens', 'menuKini' => '/admin/kas'])
@php use App\Support\Uang; @endphp

@section('isi')
<h1 class="judul merah">Atur kas</h1>
<p class="tulis">bulan yang ditagih dan rekeningnya</p>
@include('admin.kas.tab')

<div class="kolom">
    <section>
        <h2>Bulan yang ditagih</h2>
        <ul class="daftar">
            @foreach ($periode as $p)
                <li>
                    <div>
                        <p class="info">{{ $p->name }}</p>
                        <p>{{ $p->weeks_count }} minggu, {{ Uang::rp($p->amount) }} per orang. Terkumpul {{ Uang::rp($p->payments_sum_amount_paid) }}.</p>
                        @if ($p->due_date)<p>Paling lambat {{ $p->due_date->locale('id')->translatedFormat('j F Y') }}</p>@endif
                    </div>
                    @if (! $p->payments_sum_amount_paid)<form action="{{ route('admin.kas.period.delete', $p->id) }}" method="POST" data-yakin="Hapus {{ $p->name }}?">@csrf<button class="tautan" aria-label="Hapus {{ $p->name }}">Hapus</button></form>@endif
                </li>
            @endforeach
        </ul>
        <h2>Buka bulan baru</h2>
        <form action="{{ route('admin.kas.period.store') }}" method="POST" data-yakin="Buka bulan ini? Semua orang yang aktif langsung ditagih.">
            @csrf
            <div class="isi"><label for="pNama">Nama</label><input id="pNama" name="name" maxlength="100" value="{{ old('name') }}" placeholder="Kas Januari 2027" required></div>
            <div class="isi"><label for="pMinggu">Jumlah minggu</label><select id="pMinggu" name="weeks_count">@foreach ([4, 5] as $m)<option value="{{ $m }}" @selected(old('weeks_count') == $m)>{{ $m }} minggu, {{ Uang::rp($m * \App\Models\CashPeriod::PER_MINGGU) }}</option>@endforeach</select></div>
            <div class="isi"><label for="pBatas">Paling lambat dibayar <span class="opsional">(boleh kosong)</span></label><input id="pBatas" type="date" name="due_date" value="{{ old('due_date') }}"></div>
            <button class="tombol">Buka bulan</button>
        </form>
    </section>
    <section>
        <h2>Rekening kas</h2>
        <p style="margin-top: 0">Ditulis di pesan WhatsApp untuk mengingatkan uang kas.</p>
        <form action="{{ route('admin.kas.settings.update') }}" method="POST">
            @csrf
            <div class="isi"><label for="rIsi">Bank, nomor, dan nama pemilik</label><input id="rIsi" name="bank_info" maxlength="255" value="{{ old('bank_info', $rekening) }}" required></div>
            <div class="baris"><button class="tombol">Simpan</button><button type="button" class="tautan" data-salin="{{ $rekening }}">Salin rekening</button></div>
        </form>
        <h2>Riwayat</h2>
        <ul class="daftar">
            @forelse ($riwayat as $r)
                <li style="display: block"><p>{{ $r->description }}</p><p style="font-size: 15px">{{ $r->created_at->locale('id')->translatedFormat('j M Y, H.i') }}</p></li>
            @empty
                <li><span>Belum ada.</span></li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
