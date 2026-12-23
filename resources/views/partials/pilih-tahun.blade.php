{{-- Tombol [data-tahun] menyaring kelompok [data-untuk]. Dipakai di beranda dan /cells. --}}
<script>
// Pilih tahun lahir
const tombolTahun = document.querySelectorAll('[data-tahun]');
tombolTahun.forEach((b) => b.addEventListener('click', () => {
    tombolTahun.forEach((x) => x.setAttribute('aria-pressed', x === b));
    document.querySelectorAll('[data-untuk]').forEach((g) => { g.hidden = b.dataset.tahun !== 'semua' && !g.dataset.untuk.split(' ').includes(b.dataset.tahun); });
}));
</script>
