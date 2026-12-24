@extends('layouts.pengurus', ['seoTitle' => 'Dashboard | DOT Teens'])

@push('gaya')
    <style>
        .daftar.tugas li { flex-wrap: nowrap; }
        .tugas .banyak { flex: 0 0 auto !important; min-width: 46px; font: 400 40px/1 'Contrail One', sans-serif; color: var(--merah); }
        .tugas li > div { flex: 1; min-width: 0; }
        .daftar.ringkas li > :first-child { flex: 1 1 0; }
        .daftar.ringkas li { flex-wrap: nowrap; }
        .ringkas strong { flex: none; }
        @media (max-width: 820px) { .atas .tombol { display: none; } .daftar.tugas li { gap: 12px; } .tugas .banyak { min-width: 28px; font-size: 32px; } .tugas .info { font-size: 19px; } }
    </style>
@endpush

@section('isi')
<div class="atas">
    <div>
        <h1 class="judul merah">Halo, {{ Str::words($user->name, 2, '') }}!</h1>
        <p class="tulis">{{ $sapaan }}</p>
    </div>
    <a href="{{ route('admin.events.scan') }}" class="tombol" style="background: var(--tinta); flex: none">Scan tiket</a>
</div>

<section class="kertas">
    <h2>Yang perlu dikerjakan</h2>
    @if ($tugas)
        <ul class="daftar tugas">
            @foreach ($tugas as [$banyak, $apa, $ket, $ke, $tombol])
                <li>
                    <span class="banyak">{{ $banyak }}</span>
                    <div><p class="info">{{ $apa }}</p><p>{{ $ket }}</p></div>
                    <a href="{{ $ke }}" class="tombol" aria-label="{{ $tombol }}: {{ $apa }}">{{ $tombol }}</a>
                </li>
            @endforeach
        </ul>
    @else
        <p style="margin-top: 0">Semua beres. Nggak ada yang menunggu.</p>
    @endif
</section>

<div class="kolom">
    @if ($angka)
        <section>
            <h2 style="margin-top: 0">7 hari terakhir</h2>
            <ul class="daftar ringkas">
                @foreach ($angka as $nama => $n)
                    <li><span>{{ $nama }}</span><strong>{{ is_int($n) ? number_format($n, 0, ',', '.') : $n }}</strong></li>
                @endforeach
            </ul>
            <a href="{{ route('admin.statistik') }}" class="tautan" style="display: inline-block; margin-bottom: 30px">Lihat statistik</a>
        </section>
    @endif

    @if ($aktivitas)
        <section>
            <h2 style="margin-top: 0">Terakhir dikerjakan</h2>
            <ul class="daftar ringkas">
                @forelse ($aktivitas as $a)
                    <li><p>{{ $a->description }}</p><strong>{{ $a->created_at->isToday() ? $a->created_at->format('H.i') : $a->created_at->locale('id')->translatedFormat('j M') }}</strong></li>
                @empty
                    <li><span>Belum ada catatan.</span></li>
                @endforelse
            </ul>
            <a href="{{ route('admin.aktivitas') }}" class="tautan" style="display: inline-block; margin-bottom: 30px">Lihat semua aktivitas</a>
        </section>
    @endif

    <section>
        <h2 style="margin-top: 0">Acara terdekat</h2>
        <ul class="daftar ringkas">
            @forelse ($acara as $a)
                <li><p>{{ $a->title }}@if ($a->is_popup)<br>Tampil sebagai pop-up di beranda website @endif</p><strong>{{ \Carbon\Carbon::parse($a->event_date)->locale('id')->translatedFormat('j M') }}</strong></li>
            @empty
                <li><span>Belum ada acara yang dijadwalkan.</span></li>
            @endforelse
        </ul>
        @if (in_array($user->role, ['super_admin', 'div_acara']))
            <a href="/admin/events" class="tautan">Kelola acara</a>
        @endif
    </section>
</div>
@endsection
