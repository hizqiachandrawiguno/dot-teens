@extends('layouts.cetak', [
    'seoTitle' => 'Ajak Teman ke DOT Teens GBI ERC Sawangan',
    'seoDescription' => 'Bikin undangan pakai namamu, lalu kirim ke teman lewat WhatsApp. Kita ketemu hari Minggu jam 12.00 di GBI ERC Sawangan, Depok.',
    'seoPath' => '/ajak',
])
@include('partials.gaya-akun')

@section('content')
<div class="w akun">
    <div>
        <h1 class="judul merah">Ajak<br> temanmu</h1>
        <p class="tulis">satu chat dari kamu udah cukup</p>
        <img class="merpati" src="{{ asset('images/cetak/merpati.webp') }}" alt="" width="420" height="369">
    </div>
    <div class="lembar">
        <form id="formAjak" action="{{ route('datang') }}">
            <div class="isi">
                <label for="ajak">Nama panggilanmu</label>
                <input id="ajak" name="ajak" value="{{ $nama }}" maxlength="30" autocomplete="given-name" required>
            </div>
            <p class="info" style="font-size: 20px; margin-bottom: 6px">Isi chatnya</p>
            <p id="isiChat" style="margin: 0 0 18px; overflow-wrap: anywhere">Eh, Minggu ini ikut aku ke DOT yuk. Jam 12.00 di GBI ERC Sawangan. Isi ini dulu ya biar ada yang nyambut:<br><span id="linkAjak">{{ route('datang') }}</span></p>
            <button type="submit" class="tombol">Kirim lewat WhatsApp</button>
        </form>
        <button type="button" class="tautan" id="salinAjak">Salin link saja</button>
        <p class="kaki-lembar" style="margin-top: 0">Kalau temanmu mengisi, dia dan kakak penyambut bisa lihat dia diajak kamu.</p>
    </div>
</div>
@endsection

@push('akhir')
<script>
(() => {
    const nama = document.getElementById('ajak'), tampil = document.getElementById('linkAjak'), salin = document.getElementById('salinAjak'), form = document.getElementById('formAjak');
    const link = () => form.action + (nama.value.trim() ? '?ajak=' + encodeURIComponent(nama.value.trim()) : '');
    const segarkan = () => { tampil.textContent = link(); salin.textContent = 'Salin link saja'; };
    nama.addEventListener('input', segarkan); segarkan();
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const teks = document.getElementById('isiChat').innerText;
        window.open('https://wa.me/?text=' + encodeURIComponent(teks), '_blank', 'noopener');
    });
    salin.addEventListener('click', async () => {
        if (!form.reportValidity()) return;
        try { await navigator.clipboard.writeText(link()); salin.textContent = 'Link sudah disalin'; }
        catch { prompt('Salin link ini:', link()); }
    });
})();
</script>
@endpush
