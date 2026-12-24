@once
    @push('gaya')
        <style>
            .uang { font: 400 21px/1.2 'Contrail One', sans-serif; white-space: nowrap; }
            .hijau { color: #2C5A3C; }
            .saring { margin: 22px 0 18px !important; }
            .saring .isi { margin: 0; flex: 1 1 130px; }
            .saring .cari { flex-basis: 240px; }
        </style>
    @endpush
    @push('akhir')
        <script>
        // Titik ribuan muncul sambil mengetik: 20000 menjadi 20.000
        document.querySelectorAll('[data-uang]').forEach((i) => {
            const rapi = () => { const n = i.value.replace(/\D/g, '').slice(0, 10); i.value = n ? Number(n).toLocaleString('id-ID') : ''; };
            i.addEventListener('input', rapi); rapi();
        });
        // Tombol simpan yang ditekan dua kali tidak mencatat uangnya dua kali
        document.querySelectorAll('dialog form[method="POST"]').forEach((f) => f.addEventListener('submit', () => { f.querySelector('.tombol').disabled = true; }));
        addEventListener('pageshow', () => document.querySelectorAll('dialog .tombol').forEach((b) => { b.disabled = false; }));
        </script>
    @endpush
@endonce
<nav class="baris" style="margin: 12px 0 8px; gap: 4px 18px" aria-label="Kas">
    @foreach (['admin.kas' => 'Buku kas', 'admin.kas.anak' => 'Uang kas anak', 'admin.kas.atur' => 'Atur'] as $rute => $nama)
        <a class="tautan" href="{{ route($rute) }}" @if (request()->routeIs($rute)) aria-current="page" @endif>{{ $nama }}</a>
    @endforeach
</nav>
