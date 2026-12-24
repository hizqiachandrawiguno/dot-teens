@extends('layouts.pengurus', ['seoTitle' => 'Anggota baru | DOT Teens'])

@section('isi')
<h1 class="judul merah">Anggota baru</h1>
<p class="tulis">ajak mereka ke Fire Cell yang pas</p>
<div class="baris" style="margin: 12px 0 8px">
    @foreach (['belum' => 'Belum diajak', 'sudah' => 'Sudah diajak', 'masuk' => 'Sudah masuk'] as $kunci => $nama)
        <a class="tautan" href="?status={{ $kunci }}" @if ($pilih === $kunci) aria-current="page" @endif>{{ $nama }} ({{ $daftar[$kunci]->count() }})</a>
    @endforeach
</div>

@if ($anggota->isEmpty())
    <p>{{ ['belum' => 'Semua anggota baru sudah diajak.', 'sudah' => 'Belum ada yang menunggu jawaban.', 'masuk' => 'Belum ada yang ditandai masuk Fire Cell.'][$pilih] }}</p>
@else
<ul class="daftar">
    @foreach ($anggota as $m)
        @php
            $lahir = $m->tanggal_lahir;
            $cocok = $lahir ? \App\Support\FireCell::cocok($lahir->year) : '';
        @endphp
        <li>
            <div>
                <p class="info">{{ $m->name }}</p>
                <p>@if ($lahir)Lahir {{ $lahir->year }}. @endif @if ($m->fire_cell)Fire Cell: {{ $m->fire_cell }}@elseif ($cocok)Cocok: {{ $cocok }}@endif</p>
            </div>
            <div class="baris">
                <form action="/admin/update-status/{{ $m->id }}" method="POST">@csrf<button class="tautan" aria-label="{{ $m->is_joined ? 'Batalkan sudah masuk' : 'Tandai sudah masuk' }}: {{ $m->name }}">{{ $m->is_joined ? 'Batalkan' : 'Sudah masuk' }}</button></form>
                @if ($m->is_joined)
                    <a class="tombol" href="https://wa.me/{{ \App\Support\Wa::nomor($m->phone_number) }}" target="_blank" rel="noopener">Chat WhatsApp</a>
                @else
                    {{-- Alamat ini mencatat "sudah diajak", lalu membuka WhatsApp dengan pesan undangan --}}
                    <a class="tombol" href="/admin/member/invite/{{ $m->id }}" target="_blank" rel="noopener nofollow" data-ajak>{{ $m->is_invited ? 'Ajak lagi' : 'Ajak di WhatsApp' }}</a>
                @endif
            </div>
            @include('admin.rincian')
        </li>
    @endforeach
</ul>
@endif
@endsection

@push('akhir')
<script>
// Setelah kembali dari WhatsApp, orang yang baru diajak pindah ke "Sudah diajak"
let diajak = false;
document.querySelectorAll('[data-ajak]').forEach((a) => a.addEventListener('click', () => { diajak = true; }));
document.addEventListener('visibilitychange', () => { if (diajak && !document.hidden) location.reload(); });
</script>
@endpush
