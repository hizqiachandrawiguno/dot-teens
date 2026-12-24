@extends('layouts.cetak', ['seoTitle' => 'E-Ticket: ' . $registration->name . ' | ' . $registration->event->title])

@php
    $event = $registration->event;
    $waText = rawurlencode("Halo! Saya {$registration->name} sudah terdaftar untuk {$event->title} di DOT Teens Sawangan. Ini kode tiket saya: {$registration->ticket_code}\n" . url()->current());
@endphp

@push('kepala')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
@endpush

@push('gaya')
    <style>
        .tiket { display: grid; grid-template-columns: 1fr 340px; max-width: 980px; margin: 30px auto 0; background: #FFFBF0; clip-path: polygon(0 .8%, 99.6% 0, 100% 99.2%, .4% 100%); }
        .tiket > div { padding: 46px 50px 50px; }
        .tiket h1 { font-size: 64px; overflow-wrap: anywhere; }
        .tiket dl { display: grid; grid-template-columns: 1fr 1fr; gap: 22px 30px; margin: 36px 0 0; }
        .tiket dt { font: 400 18px/1.3 'Contrail One', sans-serif; color: var(--merah); }
        .tiket dd { margin: 2px 0 0; overflow-wrap: anywhere; }
        .tiket .potong { background: var(--merah); color: var(--putih); text-align: center; padding: 46px 30px 40px; border-left: 3px dashed #FFFBF0; }
        #qrcode { background: #fff; padding: 16px; width: 242px; min-height: 242px; margin: 0 auto 18px; }
        #qrcode img, #qrcode canvas { margin: 0 auto; }
        .tiket .kode { font-size: 29px; }
        .aksi { max-width: 980px; margin: 0 auto; padding: 26px 0 100px; }
        @media (max-width: 820px) {
            .tiket { display: flex; flex-direction: column-reverse; margin-top: 10px; }
            .tiket > div { padding: 32px 24px 38px; }
            .tiket .potong { border-left: 0; border-bottom: 3px dashed #FFFBF0; }
            .tiket h1 { font-size: min(10.6vw, 60px); }
        }
        @media print {
            .kepala, .kaki, .aksi, .lompat { display: none !important; }
            body { background: #fff; }
            .tiket { border: 2px solid #000; clip-path: none; }
            .tiket .potong { background: #fff; color: #000; border-left: 3px dashed #000; }
        }
    </style>
@endpush

@section('content')
<div class="w">
    <div class="tiket">
        <div>
            <h1 class="judul merah">{{ $event->title }}</h1>
            <dl>
                <div><dt>Nama</dt><dd>{{ $registration->name }}</dd></div>
                <div><dt>Kategori</dt><dd>{{ $registration->category }}</dd></div>
                <div><dt>Kapan</dt><dd>{{ \Carbon\Carbon::parse($event->event_date)->locale('id')->translatedFormat('l, d F Y') }}<br>Jam {{ $event->time_formatted }} WIB</dd></div>
                <div><dt>Di mana</dt><dd>{{ $event->location }}</dd></div>
                <div><dt>Dari</dt><dd>{{ $registration->origin ?? 'Umum' }}</dd></div>
            </dl>
        </div>
        <div class="potong">
            <div id="qrcode"></div>
            <p class="info kode">{{ $registration->ticket_code }}</p>
            @if ($registration->status === 'attended')
                <p style="margin-bottom: 0"><strong>Sudah check-in</strong>@if ($registration->attended_at)<br>jam {{ $registration->attended_at->timezone('Asia/Jakarta')->format('H.i') }} WIB @endif</p>
            @else
                <p style="margin-bottom: 0">Tunjukkan QR ini ke panitia di pintu masuk.</p>
            @endif
        </div>
    </div>
    <div class="baris aksi">
        <button type="button" class="tombol" onclick="print()">Simpan atau cetak</button>
        <a href="https://wa.me/?text={{ $waText }}" target="_blank" rel="noopener" class="tautan">Kirim ke WhatsApp</a>
        @include('partials.simpan-kalender', ['kalender' => \App\Support\Kalender::acara($event)])
    </div>
</div>
@endsection

@push('akhir')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const qr = document.getElementById('qrcode');
    // Kalau pustaka QR gagal dimuat, kode tiket tetap bisa dibaca panitia.
    if (window.QRCode) new QRCode(qr, { text: @json($registration->ticket_code), width: 210, height: 210, colorDark: '#1C1916', colorLight: '#FFFFFF', correctLevel: QRCode.CorrectLevel.M });
    else qr.hidden = true;
});
</script>
@endpush
