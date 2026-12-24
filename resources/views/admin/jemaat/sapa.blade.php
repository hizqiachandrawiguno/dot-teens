@extends('layouts.pengurus', ['seoTitle' => 'Perlu disapa | DOT Teens', 'menuKini' => '/admin/pastoral'])
@php
    $chat = fn ($m, $pesan) => 'https://wa.me/' . \App\Support\Wa::nomor($m->phone_number) . '?text=' . rawurlencode($pesan);
    $punyaNomor = fn ($m) => strlen(preg_replace('/\D/', '', (string) $m->phone_number)) >= 8;
    $rindu = fn ($m) => "Halo {$m->name}! Kami dari Tim Pastoral DOT Teens kangen banget sama kamu. Gimana kabarnya? Semoga semuanya baik-baik saja ya. Minggu ini ada ibadah seru di DOT, kami tunggu kehadiranmu ya!";
@endphp

@section('isi')
<h1 class="judul merah">Perlu disapa</h1>
<p class="tulis">satu chat bisa berarti banyak</p>
@include('admin.jemaat.tab')

<section class="kertas">
    <h2>Ulang tahun 7 hari ke depan</h2>
    @if ($ulangTahun->isEmpty())
        <p style="margin-top: 0">Belum ada yang ulang tahun minggu ini.</p>
    @else
        <ul class="daftar">
            @foreach ($ulangTahun as ['orang' => $m, 'hari' => $hari, 'umur' => $umur])
                <li>
                    <div><p class="info">{{ $m->name }}</p><p>{{ $hari->isToday() ? 'Hari ini' : $hari->translatedFormat('l, j F') }}, ke-{{ $umur }}{{ $m->fire_cell ? ". {$m->fire_cell}" : '' }}</p></div>
                    @if ($punyaNomor($m))<a class="tombol" target="_blank" rel="noopener" aria-label="Kirim ucapan ke {{ $m->name }}" href="{{ $chat($m, "Halo {$m->name}! Selamat ulang tahun yang ke-{$umur} ya! Kami dari keluarga besar DOT Teens GBI ERC Sawangan mengucap syukur buat pertambahan usiamu. Kiranya Tuhan Yesus memberkati selalu, diberi hikmat, sukacita, dan menjadi terang di mana pun kamu berada. Have a blessed birthday!") }}">Kirim ucapan</a>@endif
                </li>
            @endforeach
        </ul>
    @endif
</section>

<h2>Sudah 3 minggu lebih tidak datang ({{ $lama->count() }})</h2>
<ul class="daftar">
    @forelse ($lama as $m)
        <li>
            <div><p class="info">{{ $m->name }}</p><p>Terakhir datang {{ \Carbon\Carbon::parse($m->attendances_max_attendance_date)->locale('id')->translatedFormat('j F Y') }}{{ $m->fire_cell ? ". {$m->fire_cell}" : '' }}</p></div>
            @if ($punyaNomor($m))<a class="tombol" target="_blank" rel="noopener" aria-label="Sapa {{ $m->name }}" href="{{ $chat($m, $rindu($m)) }}">Sapa</a>@else<span>Tidak ada nomor</span>@endif
        </li>
    @empty
        <li><span>Semua masih rajin datang.</span></li>
    @endforelse
</ul>

@if ($belumPernah->isNotEmpty())
    <details class="rincian" style="margin-top: 30px">
        <summary>Belum pernah tercatat hadir ({{ $belumPernah->count() }})</summary>
        <ul class="daftar">
            @foreach ($belumPernah as $m)
                <li>
                    <div><p class="info">{{ $m->name }}</p><p>Mendaftar {{ $m->created_at?->locale('id')->translatedFormat('j F Y') ?? '-' }}{{ $m->fire_cell ? ". {$m->fire_cell}" : '' }}</p></div>
                    @if ($punyaNomor($m))<a class="tautan" target="_blank" rel="noopener" aria-label="Sapa {{ $m->name }}" href="{{ $chat($m, $rindu($m)) }}">Sapa</a>@else<span>Tidak ada nomor</span>@endif
                </li>
            @endforeach
        </ul>
    </details>
@endif
@endsection
