@extends('layouts.cetak', ['seoTitle' => 'Statistik | DOT Teens'])

@push('gaya')
    <style>
        .statistik { padding-top: 14px; padding-bottom: 80px; }
        .statistik .judul { font-size: min(15vw, 108px); }
        .statistik .angka { display: flex; flex-wrap: wrap; gap: 20px 70px; margin: 26px 0 50px; padding: 0; }
        .statistik .angka div { display: flex; flex-direction: column-reverse; justify-content: flex-end; }
        .statistik .angka dt { max-width: 210px; line-height: 1.3; }
        .statistik .angka dd { margin: 0; font: 400 62px/1.1 'Contrail One', sans-serif; }
        .statistik .tiga { display: grid; grid-template-columns: repeat(3, 1fr); gap: 44px 50px; align-items: start; }
        .statistik table { width: 100%; border-collapse: collapse; }
        .statistik caption { text-align: left; font: 400 28px/1.2 'Contrail One', sans-serif; padding-bottom: 12px; }
        .statistik th, .statistik td { border-top: 2px solid var(--tinta); padding: 9px 0; font-weight: 500; text-align: left; }
        .statistik td { text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; }
        .statistik .baris [aria-current] { text-decoration-thickness: 3px; color: var(--merah); }
        @media (max-width: 820px) { .statistik { padding-top: 0; } .statistik .tiga { display: block; } .statistik table { margin-bottom: 44px; } .statistik .angka dd { font-size: 48px; } .statistik .angka { gap: 20px 40px; } }
    </style>
@endpush

@section('content')
<div class="w statistik">
    <h1 class="judul merah">Statistik</h1>
    <div class="baris" style="margin-top: 14px">
        <a class="tautan" href="?hari=7" @if ($lama === 7) aria-current="page" @endif>7 hari terakhir</a>
        <a class="tautan" href="?hari=30" @if ($lama === 30) aria-current="page" @endif>30 hari terakhir</a>
    </div>
    <dl class="angka">
        <div><dt>kunjungan</dt><dd>{{ number_format($kunjungan, 0, ',', '.') }}</dd></div>
        <div><dt>halaman dibuka</dt><dd>{{ number_format($dibuka, 0, ',', '.') }}</dd></div>
        <div><dt>orang mengisi "Pertama kali?"</dt><dd>{{ number_format($tamu, 0, ',', '.') }}</dd></div>
    </dl>
    <div class="tiga">
        @foreach (['Datang dari mana' => $asal, 'Halaman yang dibuka' => $halaman, 'Kunjungan per hari' => $harian] as $judul => $baris)
            <table>
                <caption>{{ $judul }}</caption>
                @forelse ($baris as $nama => $n)
                    <tr><th scope="row">{{ $nama }}</th><td>{{ number_format($n, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><th scope="row">Belum ada data</th></tr>
                @endforelse
            </table>
        @endforeach
    </div>
    <p style="margin-top: 44px; max-width: 680px">Orang yang sama dihitung sekali per hari di tiap HP. "Langsung" berarti mengetik alamatnya atau asalnya tidak terbaca, termasuk banyak klik dari WhatsApp. Supaya terbaca, pakai link berpenanda: <strong>dotsawangan.com/datang?dari=ig</strong>, <strong>?dari=wa</strong>, <strong>?dari=tiktok</strong>, atau <strong>?dari=poster</strong>.</p>
</div>
@endsection
