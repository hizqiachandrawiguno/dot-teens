{{--
    Kerangka dashboard pengurus: menu di samping (di HP lewat tombol Menu), isi di kanan.
    Warna dan huruf ikut layouts/cetak. Isi menu diatur di app/Support/MenuPengurus.php.
--}}
@extends('layouts.cetak')

@push('gaya')
    <style>
        body { font-size: 17px; }
        .bilah { display: none; }
        .sisi { position: fixed; left: 0; top: 0; bottom: 0; width: 236px; overflow-y: auto; z-index: 20; background: var(--tinta); color: var(--kertas); padding: 4px 0 26px; }
        .sisi .cap { display: block; width: 118px; margin: 0 0 0 22px; }
        .sisi h2 { font: 500 15px/1.4 Karla, sans-serif; color: #B9AF9A; margin: 14px 26px 2px; }
        .sisi a, .sisi button { display: flex; justify-content: space-between; align-items: center; width: 100%; text-align: left; border: 0; background: none; color: inherit; cursor: pointer; text-decoration: none; font: 400 19px/1.2 'Contrail One', sans-serif; padding: 9px 20px 9px 26px; }
        .sisi a:hover, .sisi button:hover { color: #fff; text-decoration: underline; }
        .sisi a[aria-current] { background: var(--merah); color: #fff; clip-path: polygon(0 0, 97% 4%, 100% 96%, 0 100%); }
        .sisi :focus-visible { outline-offset: -4px; }
        .sisi .jumlah { font: 700 15px/1.3 Karla, sans-serif; background: var(--kertas); color: var(--tinta); min-width: 25px; text-align: center; padding: 2px 6px; }
        .sisi .akhir { margin-top: 16px; padding-top: 10px; border-top: 1px solid #5B5346; }
        #konten { margin-left: 236px; }
        .meja { max-width: 1130px; padding: 30px 48px 70px; }
        .meja .judul { font-size: 66px; line-height: .84; overflow-wrap: anywhere; }
        .meja .judul + .tulis { font-size: 32px; margin-top: 12px; }
        .meja h2 { font: 400 27px/1.15 'Contrail One', sans-serif; margin: 40px 0 12px; }
        .meja .tombol { font-size: 18px; padding: 10px 18px 11px; }
        .meja .tombol.sudah { background: #2C5A3C; }
        .meja .tautan { font-size: 17px; }
        .meja [aria-current] { color: var(--merah); text-decoration-thickness: 3px; }
        .meja .pesan { margin: 0 0 26px; }
        .meja form { margin: 0; }
        dialog h2.judul { margin-bottom: 18px; }
        .atas { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; }
        .kertas { background: #FFFBF0; padding: 26px 32px 14px; margin: 30px 0 40px; clip-path: polygon(0 .8%, 34% 0, 67% .9%, 100% .2%, 99.6% 48%, 100% 99.2%, 58% 100%, 24% 99.2%, .3% 100%); }
        .kertas h2 { margin-top: 0; }
        .daftar { list-style: none; margin: 0; padding: 0; border-bottom: 2px solid var(--tinta); }
        .kertas .daftar { border-bottom: 0; }
        .daftar li { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 4px 24px; border-top: 2px solid var(--tinta); padding: 12px 0; }
        .daftar p { margin: 0; overflow-wrap: anywhere; }
        .daftar .info { font-size: 21px; }
        .daftar li > :first-child { flex: 1 1 260px; min-width: 0; }
        .daftar .baris { gap: 4px 20px; }
        .rincian { flex: 1 0 100% !important; }
        .rincian summary { cursor: pointer; font-weight: 700; text-decoration: underline; text-underline-offset: 5px; padding: 8px 0; width: fit-content; }
        .rincian dl { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 14px 30px; margin: 8px 0 12px; }
        .rincian dt { font-size: 15px; }
        .rincian dd { margin: 0; font-weight: 700; overflow-wrap: anywhere; }
        .kolom { display: grid; grid-template-columns: 1fr 1fr; gap: 0 54px; align-items: start; }
        .meja .isi { margin-bottom: 16px; }
        .meja .isi input, .meja .isi select, .meja .isi textarea { min-height: 44px; font-size: 17px; }
        .meja .isi small { font-size: 15px; }
        @media (min-width: 1081px) and (max-height: 860px) {
            .sisi .cap, .sisi .cap img { width: 88px !important; height: auto; }
            .sisi h2 { margin-top: 7px; }
            .sisi a, .sisi button { font-size: 18px; padding-top: 5px; padding-bottom: 5px; }
            .sisi .jumlah { font-size: 14px; padding: 1px 5px; }
            .sisi .akhir { margin-top: 8px; padding-top: 6px; }
        }
        @media (max-width: 1080px) {
            .bilah { display: flex; justify-content: space-between; align-items: center; background: var(--tinta); color: var(--kertas); height: 66px; padding: 0 20px 0 12px; position: sticky; top: 0; z-index: 21; }
            .bilah img { display: block; width: 84px; height: 66px; object-fit: cover; }
            .bilah .buka-menu { margin: 0; }
            .sisi { display: none; top: 66px; width: 100%; }
            .sisi.terbuka { display: block; }
            .sisi .cap { display: none; }
            #konten { margin-left: 0; }
        }
        @media (max-width: 820px) {
            .meja { padding: 24px 20px 50px; }
            .meja .judul { font-size: 54px; }
            .meja .judul + .tulis { font-size: 28px; }
            .kertas { margin: 22px -8px 34px; padding: 24px 22px 10px; }
            .kolom { display: block; }
        }
    </style>
@endpush

@section('kepala-halaman')
<header class="bilah">
    <a href="/admin/dashboard"><img src="{{ asset('images/logo.png') }}" alt="Dashboard DOT Teens" width="84" height="84"></a>
    <button type="button" class="buka-menu" aria-expanded="false" aria-controls="menu">Menu</button>
</header>
<nav id="menu" class="sisi" aria-label="Menu pengurus">
    <a href="/admin/dashboard" class="cap" style="padding: 0; width: 118px"><img src="{{ asset('images/logo.png') }}" alt="Dashboard DOT Teens" width="118" height="118"></a>
    @foreach (\App\Support\MenuPengurus::untuk(auth()->user()) as $kelompok => $isi)
        @if ($kelompok)<h2>{{ $kelompok }}</h2>@endif
        @foreach ($isi as $m)
            <a href="{{ $m['alamat'] }}" @if (request()->is(ltrim($m['alamat'], '/')) || ($menuKini ?? '') === $m['alamat']) aria-current="page" @endif>{{ $m['nama'] }}@if ($m['jumlah'])<span class="jumlah">{{ $m['jumlah'] }}</span>@endif</a>
        @endforeach
    @endforeach
    <div class="akhir">
        <a href="/">Lihat website</a>
        <form action="{{ route('logout') }}" method="POST">@csrf<button type="submit">Keluar</button></form>
    </div>
</nav>
@endsection

@section('content')
<div class="meja">
    @if (session('success'))<p class="pesan" role="status">{{ session('success') }}</p>@endif
    @if (session('error'))<p class="pesan merah" role="alert">{{ session('error') }}</p>@endif
    @if ($errors->any())<div class="pesan merah" role="alert">@foreach (array_unique($errors->all()) as $salah)<div>{{ $salah }}</div>@endforeach</div>@endif
    @yield('isi')
</div>
@endsection

@section('kaki-halaman')@endsection

@push('akhir')
<script>
// Tanya dulu sebelum menghapus atau mengubah hal penting
document.addEventListener('submit', (e) => {
    const yakin = e.target.dataset.yakin;
    if (yakin && !confirm(yakin)) e.preventDefault();
});
// Tombol salin data ke WhatsApp
document.querySelectorAll('[data-salin]').forEach((b) => b.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(b.dataset.salin); b.textContent = 'Sudah disalin'; }
    catch { prompt('Salin data ini:', b.dataset.salin); }
}));
</script>
@endpush
