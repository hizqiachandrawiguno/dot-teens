{{--
    Foto diperbesar. Tombol pembukanya: <button data-foto="url" data-judul="...">,
    boleh ditambah data-tanggal dan data-album (link Google Drive).
    "Sebelumnya" dan "Berikutnya" mengikuti foto lain di <section> yang sama.
--}}
<style>
    #kotakFoto { width: fit-content; max-width: calc(100vw - 24px); }
    #kotakFoto img { display: block; max-height: 66vh; width: auto; margin: 0 auto; }
</style>
<dialog id="kotakFoto" aria-label="Foto">
    <form method="dialog" class="tutup"><button class="tautan">Tutup</button></form>
    <img src="data:," alt="">
    <p class="tulis" id="fotoJudul" style="font-size: 32px; margin-top: 12px"></p>
    <p id="fotoTanggal" style="margin: 4px 0 0"></p>
    <div class="baris">
        <button type="button" class="tautan" id="fotoMundur">Sebelumnya</button>
        <button type="button" class="tautan" id="fotoMaju">Berikutnya</button>
        <a href="#" class="tautan" id="fotoAlbum" target="_blank" rel="noopener">Buka album di Google Drive</a>
    </div>
</dialog>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const $ = (id) => document.getElementById(id), kotak = $('kotakFoto'), img = kotak.querySelector('img');
    let deret = [], ke = 0;
    const tampil = (n) => {
        ke = (n + deret.length) % deret.length;
        const d = deret[ke].dataset;
        img.src = d.foto; img.alt = $('fotoJudul').textContent = d.judul;
        $('fotoTanggal').textContent = d.tanggal || '';
        $('fotoAlbum').hidden = !d.album; $('fotoAlbum').href = d.album || '#';
        $('fotoMundur').hidden = $('fotoMaju').hidden = deret.length < 2;
    };
    document.querySelectorAll('[data-foto]').forEach((b) => b.addEventListener('click', () => {
        deret = [...b.closest('section').querySelectorAll('[data-foto]')].filter((x) => x.offsetParent);
        tampil(deret.indexOf(b));
        bukaKotak('kotakFoto');
    }));
    $('fotoMundur').addEventListener('click', () => tampil(ke - 1));
    $('fotoMaju').addEventListener('click', () => tampil(ke + 1));
    kotak.addEventListener('keydown', (e) => {
        if (deret.length > 1 && e.key === 'ArrowLeft') tampil(ke - 1);
        if (deret.length > 1 && e.key === 'ArrowRight') tampil(ke + 1);
    });
});
</script>
