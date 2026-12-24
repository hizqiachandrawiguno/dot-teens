{{-- Pemberitahuan form pendaftaran. Rinciannya ada di bawah tiap isian (partials/isian-jemaat). --}}
@if ($errors->hasAny(array_merge(...\App\Support\FormJemaat::LANGKAH)))
    <div class="pesan merah" role="alert" data-pesan>Pendaftaran belum terkirim. Cek isian yang bertanda merah.</div>
@endif
