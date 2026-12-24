{{-- Tampilan bersama halaman masuk dan daftar pengurus --}}
@push('gaya')
    <style>
        .akun { display: grid; grid-template-columns: minmax(0, 6fr) minmax(0, 5fr); gap: 80px; align-items: start; padding-top: 30px; padding-bottom: 110px; }
        .akun .judul { font-size: min(8.5vw, 122px); }
        .akun .tulis { font-size: 42px; margin-top: 30px; }
        .akun .merpati { display: block; width: 300px; margin: 26px 0 0 60px; }
        .lembar { background: #FFFBF0; padding: 42px 44px 38px; clip-path: polygon(0 .7%, 34% 0, 67% .9%, 100% .2%, 99.3% 48%, 100% 99.4%, 58% 100%, 24% 99.2%, .6% 100%); }
        .lembar .tombol { width: 100%; }
        .lembar input:focus-visible, .lembar select:focus-visible { outline: 0; border-bottom-color: var(--merah); box-shadow: 0 2.5px 0 var(--merah); }
        .lembar .ingat input:focus-visible { outline: 3px solid var(--tinta); box-shadow: none; }
        .lembar .kaki-lembar { margin: 20px 0 0; }
        .lembar input:-webkit-autofill { -webkit-box-shadow: 0 0 0 1000px #FFFBF0 inset; -webkit-text-fill-color: var(--tinta); }
        .isi input[aria-invalid], .isi select[aria-invalid] { border-color: var(--merah); }
        .isi .salah { color: var(--merah); font-weight: 700; margin: 6px 0 0; font-size: 17px; }
        .sandi { position: relative; }
        .sandi input { padding-right: 126px; }
        .sandi button { position: absolute; right: 0; top: 0; height: 48px; padding: 0 2px 0 12px; border: 0; background: none; color: inherit; font: 700 16px Karla, sans-serif; text-decoration: underline; text-underline-offset: 4px; cursor: pointer; }
        .ingat { display: flex; gap: 12px; align-items: center; min-height: 44px; margin-bottom: 16px; cursor: pointer; }
        .ingat input { width: 24px; height: 24px; margin: 0; accent-color: var(--merah); }
        @media (max-width: 820px) {
            .akun { display: block; padding-top: 10px; padding-bottom: 70px; }
            .akun .judul { font-size: 18vw; }
            .akun .tulis { font-size: 30px; margin: 14px 0 22px; }
            .akun .merpati { display: none; }
            .lembar { margin: 0 -8px; padding: 30px 24px 30px; }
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
