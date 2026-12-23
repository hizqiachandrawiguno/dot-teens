{{-- Halaman yang dibaca tenang: Orang Tua dan Kebijakan Privasi. --}}
<style>
    .baca { padding-bottom: 110px; }
    .pembuka { display: grid; grid-template-columns: 6fr 5fr; gap: 70px; align-items: end; padding: 60px 0 70px; }
    .pembuka.satu { display: block; max-width: 780px; }
    .pembuka .tulis { font-size: 38px; margin-top: 26px; }
    .pembuka p:last-child { margin-bottom: 0; }
    .pembuka .foto-potong { margin: 0; }
    .bab { display: grid; grid-template-columns: 4fr 7fr; gap: 70px; border-top: 2.5px solid var(--tinta); padding: 34px 0 40px; }
    .bab h2 { font-size: 31px; }
    .bab > div { max-width: 700px; min-width: 0; }
    .bab > div > :first-child { margin-top: 0; }
    .bab > div > :last-child { margin-bottom: 0; }
    .bab ul { padding-left: 1.1em; }
    .bab li { margin-bottom: 10px; }
    .bab li::marker { color: var(--merah); }
    .bab .tombol { margin-top: 6px; }
    .bab > .pesan { grid-column: 1 / -1; margin: 0; }
    .draf { outline: 3px dashed var(--merah); outline-offset: 14px; border-top: 0; margin: 40px 0; }
    @media (max-width: 820px) {
        .baca { padding-bottom: 80px; }
        .pembuka, .bab { display: block; }
        .pembuka { padding: 24px 0 50px; }
        .pembuka .foto-potong { margin-top: 30px; }
        .bab > div { margin-top: 14px; }
        .bab > .pesan { margin-bottom: 20px; }
        .draf { outline-offset: 8px; }
    }
</style>
