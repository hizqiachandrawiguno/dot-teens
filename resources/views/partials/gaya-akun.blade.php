{{-- Tampilan bersama halaman masuk dan daftar pengurus --}}
@push('gaya')
    <style>
        .akun { display: grid; grid-template-columns: minmax(0, 6fr) minmax(0, 5fr); gap: 80px; align-items: start; padding-top: 14px; padding-bottom: 60px; }
        .akun .judul { font-size: min(8vw, 108px); }
        .akun .tulis { font-size: 38px; margin-top: 22px; }
        .akun .merpati { display: block; width: 230px; margin: 14px 0 0 60px; }
        .lembar { background: #FFFBF0; padding: 28px 40px 26px; clip-path: polygon(0 .7%, 34% 0, 67% .9%, 100% .2%, 99.3% 48%, 100% 99.4%, 58% 100%, 24% 99.2%, .6% 100%); }
        .lembar .isi { margin-bottom: 14px; }
        .lembar .isi input, .lembar .isi select { min-height: 44px; padding: 5px 2px; }
        .lembar .tombol { width: 100%; padding: 12px 24px 13px; }
        .lembar input:focus-visible, .lembar select:focus-visible { outline: 0; border-bottom-color: var(--merah); box-shadow: 0 2.5px 0 var(--merah); }
        .lembar .ingat input:focus-visible { outline: 3px solid var(--tinta); box-shadow: none; }
        .lembar .kaki-lembar { margin: 12px 0 0; font-size: 17px; }
        .lembar input:-webkit-autofill { -webkit-box-shadow: 0 0 0 1000px #FFFBF0 inset; -webkit-text-fill-color: var(--tinta); }
        .isi input[aria-invalid], .isi select[aria-invalid] { border-color: var(--merah); }
        .isi .salah { color: var(--merah); font-weight: 700; margin: 6px 0 0; font-size: 17px; }
        .sandi { position: relative; }
        .sandi input { padding-right: 126px; }
        .sandi button { position: absolute; right: 0; top: 0; height: 44px; padding: 0 2px 0 12px; border: 0; background: none; color: inherit; font: 700 16px Karla, sans-serif; text-decoration: underline; text-underline-offset: 4px; cursor: pointer; }
        .ingat { display: flex; gap: 12px; align-items: center; min-height: 44px; margin-bottom: 8px; cursor: pointer; }
        .ingat input { width: 24px; height: 24px; margin: 0; accent-color: var(--merah); }
        @media (max-width: 820px) {
            .akun { display: block; padding-top: 0; padding-bottom: 50px; }
            .akun .judul { font-size: 18vw; }
            .akun .tulis { font-size: 28px; margin: 10px 0 16px; }
            .akun .merpati { display: none; }
            .lembar { margin: 0 -8px; padding: 26px 24px 24px; }
        }
    </style>
@endpush

@push('akhir')
<script>
// Lihat atau sembunyikan password
document.querySelectorAll('[data-sandi]').forEach((tombol) => {
    const isian = document.getElementById(tombol.dataset.sandi);
    tombol.hidden = false;
    tombol.addEventListener('click', () => {
        const lihat = isian.type === 'password';
        isian.type = lihat ? 'text' : 'password';
        tombol.textContent = lihat ? 'Sembunyikan' : 'Lihat';
        tombol.setAttribute('aria-label', lihat ? 'Sembunyikan password' : 'Lihat password');
    });
});
// Jaga sesi tetap hidup kalau halaman dibiarkan terbuka lama
setInterval(() => fetch(location.pathname).catch(() => {}), 10 * 60 * 1000);
</script>
@endpush
