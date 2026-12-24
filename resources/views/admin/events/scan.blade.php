@extends('layouts.pengurus', ['seoTitle' => 'Scan tiket | DOT Teens', 'menuKini' => '/admin/events/scan'])
@php $tanggal = fn ($e, $bentuk) => \Carbon\Carbon::parse($e->event_date)->locale('id')->translatedFormat($bentuk); @endphp

@push('gaya')
    <style>
        .pindai { display: grid; grid-template-columns: minmax(0, 6fr) minmax(0, 5fr); gap: 10px 54px; align-items: start; margin-top: 20px; }
        .kamera { position: relative; overflow: hidden; background: var(--tinta); color: var(--putih); min-height: 300px; display: flex; align-items: center; justify-content: center; text-align: center; }
        .kamera > .baris { justify-content: center; padding: 24px; }
        .kamera .tautan { color: var(--putih); }
        #qr-reader { position: absolute; inset: 0; border: 0 !important; }
        .kamera.nyala { height: min(62vh, 520px); }
        .kamera.nyala #qr-reader, .kamera.nyala #qr-reader__scan_region { width: 100%; height: 100%; }
        #qr-reader__scan_region { min-height: 0 !important; }
        #qr-reader video { width: 100% !important; height: 100% !important; object-fit: cover; display: block; }
        .bidik { position: absolute; left: 50%; top: 50%; height: 76%; aspect-ratio: 1; transform: translate(-50%, -50%); border: 4px solid var(--putih); pointer-events: none; }
        .hasil { padding: 16px 20px 18px; margin: 14px 0; background: #FFFBF0; min-height: 100px; }
        .hasil .info { font-size: 31px; overflow-wrap: anywhere; }
        .hasil p { margin: 0; }
        .hasil.ok { background: #2C5A3C; color: var(--putih); }
        .hasil.sudah { background: var(--tinta); color: var(--putih); }
        .hasil.gagal { background: var(--merah); color: var(--putih); }
        .kendali { gap: 0 22px; }
        .kendali [aria-pressed="true"] { color: var(--merah); text-decoration-thickness: 3px; }
        @media (max-width: 820px) { .pindai { display: block; } .meja .judul.pendek { font-size: 44px; } .kamera { margin: 0 -20px; min-height: 230px; } .kamera.nyala { height: 42vh; } }
    </style>
@endpush

@section('isi')
<h1 class="judul merah pendek">{{ $event->title }}</h1>
<p class="tulis">{{ $tanggal($event, 'l, j F Y') }}, jam {{ str_replace(':', '.', $event->time_formatted) }}</p>
<p class="info" style="margin: 12px 0 0; font-size: 22px"><span id="nHadir">{{ $hadir->count() }}</span> hadir dari {{ $peserta->count() }} yang mendaftar</p>

<div class="pindai">
    <section aria-label="Kamera">
        <div class="kamera" id="kamera">
            <div id="qr-reader"></div>
            <div class="bidik" id="bidik" hidden></div>
            <div class="baris" id="awal">
                <button type="button" class="tombol" id="buka">Buka kamera</button>
                <button type="button" class="tautan" data-foto>Pilih foto QR</button>
            </div>
        </div>
        <div class="hasil" id="hasil" role="status" aria-live="assertive"><p class="info">Siap</p><p>Arahkan QR tiket ke dalam kotak, kira-kira sejengkal dari kamera.</p></div>
        <div class="baris kendali" id="kendali" hidden>
            @foreach ([1, 1.5, 2] as $z)<button type="button" class="tautan" data-zoom="{{ $z }}" aria-pressed="{{ $z === 1 ? 'true' : 'false' }}" aria-label="Perbesar {{ $z }} kali">{{ str_replace('.', ',', $z) }}x</button>@endforeach
            <button type="button" class="tautan" id="senter" aria-pressed="false" hidden>Senter</button>
            <button type="button" class="tautan" data-foto>Pilih foto QR</button>
            <button type="button" class="tautan" id="tutup">Tutup kamera</button>
        </div>
        <input type="file" id="foto" accept="image/*" aria-label="Foto QR tiket" hidden>
        <div class="isi" id="pilihKamera" style="margin-top: 10px" hidden><label for="kameraMana">Kamera</label><select id="kameraMana"></select></div>
        <form id="formKode" class="baris" style="flex-wrap: nowrap; align-items: flex-end">
            <div class="isi" style="flex: 1; margin: 0"><label for="kode">Kode tiket</label><input id="kode" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="DRN-8K4P2" required></div>
            <button class="tombol">Catat</button>
        </form>
    </section>

    <section>
        <h2 style="margin-top: 22px">Tidak bawa tiket</h2>
        <div class="isi" style="margin-bottom: 8px"><label for="cari">Cari nama</label><input id="cari" type="search" autocomplete="off"></div>
        <ul class="daftar" id="ketemu" hidden>
            @foreach ($peserta as $p)
                <li hidden data-id="{{ $p->id }}" data-cari="{{ mb_strtolower("{$p->name} {$p->ticket_code} {$p->origin} " . preg_replace('/\D/', '', $p->phone)) }}">
                    <div><p class="info">{{ $p->name }}</p><p>{{ $p->category }}{{ $p->origin ? ", {$p->origin}" : '' }}</p></div>
                    <button type="button" class="tombol {{ $p->status === 'attended' ? 'sudah' : '' }}" data-kode="{{ $p->ticket_code }}" @disabled($p->status === 'attended') aria-label="Catat hadir {{ $p->name }}">{{ $p->status === 'attended' ? 'Sudah hadir' : 'Catat hadir' }}</button>
                </li>
            @endforeach
        </ul>
        <p id="takAda" style="margin: 8px 0" hidden>Tidak ketemu. Catat lewat <a href="{{ route('admin.events.participants', $event->id) }}">Semua peserta</a>.</p>

        <h2>Baru datang</h2>
        <ul class="daftar" id="baru">
            @forelse ($hadir->take(10) as $p)
                <li style="flex-wrap: nowrap"><p class="info" style="flex: 1 1 0">{{ $p->name }}</p><span>{{ $p->attended_at?->format('H.i') }}</span></li>
            @empty
                <li id="kosong"><span>Belum ada yang datang.</span></li>
            @endforelse
        </ul>
        <div class="baris" style="margin-top: 6px">
            <a class="tautan" href="{{ route('admin.events.participants', $event->id) }}">Semua peserta, batalkan, unduh</a>
        </div>
        <div class="isi" style="margin-top: 18px"><label for="ganti">Ganti acara</label><select id="ganti">@foreach ($events as $e)<option value="{{ route('admin.events.scan', $e->id) }}" @selected($e->id === $event->id)>{{ $e->title }} ({{ $tanggal($e, 'j M Y') }})</option>@endforeach</select></div>
    </section>
</div>
@endsection

@push('akhir')
<script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
<script>
const id = (x) => document.getElementById(x);
const Pembaca = window.Html5Qrcode || window.__Html5QrcodeLibrary__?.Html5Qrcode;
const teks = (tag, isi, kelas = '') => Object.assign(document.createElement(tag), { textContent: isi, className: kelas });

/* Hasil: semua tulisan lewat textContent, karena nama peserta diisi orang luar */
function tampil(jenis, judul, ...baris) {
    id('hasil').className = 'hasil ' + jenis;
    id('hasil').replaceChildren(teks('p', judul, 'info'), ...baris.filter(Boolean).map((b) => teks('p', b)));
}

let suara;
function bunyi(berhasil) {
    try { navigator.vibrate?.(berhasil ? 80 : [90, 60, 90]); } catch {}
    try {
        suara ??= new (window.AudioContext || window.webkitAudioContext)();
        suara.resume();
        const t = suara.currentTime, o = suara.createOscillator(), g = suara.createGain();
        o.type = berhasil ? 'sine' : 'triangle';
        o.frequency.setValueAtTime(berhasil ? 587 : 220, t);
        o.frequency.exponentialRampToValueAtTime(berhasil ? 880 : 170, t + .15);
        g.gain.setValueAtTime(.35, t);
        g.gain.exponentialRampToValueAtTime(.01, t + .35);
        o.connect(g).connect(suara.destination);
        o.start(t); o.stop(t + .35);
    } catch {}
}

/* Kirim satu kode ke server */
let sibuk = false;
async function catat(kode) {
    if (sibuk) return;
    sibuk = true;
    tampil('', 'Sebentar...');
    try {
        const r = await fetch(@json(route('admin.events.scan.process')), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
            body: JSON.stringify({ ticket_code: kode, event_id: {{ $event->id }} }),
            signal: AbortSignal.timeout?.(15000),
        });
        if (r.status === 419 || r.status === 401) { tampil('gagal', 'Belum tercatat', 'Waktu masuknya habis. Muat ulang halaman ini, lalu masuk lagi.'); bunyi(false); return; }
        const d = await r.json(), p = d.participant;
        if (d.success) {
            tampil('ok', p.name, d.message, [p.category, p.origin].filter(Boolean).join(', '));
            datang(p);
        } else if (p) {
            tampil('sudah', p.name, d.message);
            tandai(p.id);
        } else {
            tampil('gagal', d.status ? 'Tidak bisa masuk' : 'Belum tercatat', d.status ? d.message : 'Ada masalah di server. Coba sekali lagi.');
        }
        bunyi(d.success);
    } catch {
        tampil('gagal', 'Belum tercatat', 'Internetnya terputus. Coba sekali lagi.');
        bunyi(false);
    } finally { sibuk = false; }
}
function tandai(nomor) {
    const b = document.querySelector(`#ketemu li[data-id="${Number(nomor)}"] button`);
    if (b) { b.disabled = true; b.textContent = 'Sudah hadir'; b.classList.add('sudah'); }
}
function datang(p) {
    id('nHadir').textContent = Number(id('nHadir').textContent) + 1;
    tandai(p.id);
    id('kosong')?.remove();
    const li = document.createElement('li'), nama = teks('p', p.name, 'info');
    li.style.flexWrap = 'nowrap'; nama.style.flex = '1 1 0';
    li.append(nama, teks('span', p.attended_at));
    id('baru').prepend(li);
    if (id('baru').children.length > 10) id('baru').lastElementChild.remove();
}

/* Tanpa kamera: ketik kode atau cari nama */
id('formKode').addEventListener('submit', (e) => { e.preventDefault(); catat(id('kode').value.trim()); id('kode').value = ''; });
id('cari').addEventListener('input', () => {
    const kata = id('cari').value.trim().toLowerCase();
    let ada = 0;
    document.querySelectorAll('#ketemu li').forEach((li) => { li.hidden = !kata || !li.dataset.cari.includes(kata) || ++ada > 8; });
    id('ketemu').hidden = !ada;
    id('takAda').hidden = !kata || ada > 0;
});
id('ketemu').addEventListener('click', (e) => { if (e.target.dataset.kode) catat(e.target.dataset.kode); });
id('ganti').addEventListener('change', (e) => { location.href = e.target.value; });

/* Kamera */
let pembaca, putaran, kameraPilihan, terakhir = { kode: '', waktu: 0 }, membuka = false;
const jalur = () => document.querySelector('#qr-reader video')?.srcObject?.getVideoTracks()[0];
const bisa = () => jalur()?.getCapabilities?.() ?? {};

function terbaca(kode) {
    // QR yang masih di depan kamera tidak dikirim lagi, supaya "Selamat datang" tidak tertimpa "Sudah masuk"
    const kini = Date.now(), sama = kode === terakhir.kode && kini - terakhir.waktu < 3000;
    if (sama) { terakhir.waktu = kini; return; }
    if (sibuk) return;
    terakhir = { kode, waktu: kini };
    catat(kode);
}

async function buka() {
    if (membuka) return;
    membuka = true;
    id('buka').disabled = true;
    tampil('', 'Membuka kamera...', 'Kalau HP bertanya, pilih Izinkan.');
    try {
        if (!isSecureContext || !navigator.mediaDevices?.getUserMedia) throw { name: 'TidakAman' };
        if (!Pembaca) throw { name: 'TanpaPembaca' };
        await matikan();
        id('kamera').classList.add('nyala');
        id('awal').hidden = true;
        const mulai = async (mana) => {
            pembaca = new Pembaca('qr-reader', { verbose: false });
            await pembaca.start(mana, { fps: 20 }, terbaca, () => {});
        };
        try { await mulai(kameraPilihan || { facingMode: 'environment' }); }
        catch (e) {
            if (/NotAllowed|Permission/.test(e?.name + e)) throw e;
            await mulai({ facingMode: 'user' }); // laptop atau HP tanpa kamera belakang
        }
        id('bidik').hidden = id('kendali').hidden = false;
        id('senter').hidden = !bisa().torch;
        if (bisa().focusMode?.includes('continuous')) jalur().applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
        // Pembaca bawaan HP lebih cepat, jadi dipakai juga kalau ada
        if ('BarcodeDetector' in window) {
            const cepat = new BarcodeDetector({ formats: ['qr_code'] });
            putaran = setInterval(async () => {
                const v = document.querySelector('#qr-reader video');
                if (!v || v.readyState < 2 || sibuk) return;
                try { const [q] = await cepat.detect(v); if (q?.rawValue) terbaca(q.rawValue); } catch {}
            }, 120);
        }
        tampil('', 'Siap', 'Arahkan QR tiket ke dalam kotak.');
        daftarKamera();
    } catch (e) {
        await matikan();
        const n = String(e?.name) + String(e);
        tampil('gagal', 'Kamera tidak terbuka',
            /TidakAman/.test(n) ? 'Buka halaman ini lewat https://dotsawangan.com di Chrome atau Safari.'
            : /NotAllowed|Permission/.test(n) ? 'Kameranya belum diizinkan. Buka pengaturan situs ini di browser, izinkan Kamera, lalu coba lagi.'
            : /NotReadable|TrackStart/.test(n) ? 'Kameranya sedang dipakai aplikasi lain. Tutup dulu, lalu coba lagi.'
            : /NotFound|DevicesNotFound/.test(n) ? 'Perangkat ini tidak punya kamera.'
            : 'Coba sekali lagi.', 'Sementara itu bisa pilih foto QR, ketik kode tiket, atau cari nama.');
    } finally { membuka = false; id('buka').disabled = false; }
}
async function matikan() {
    clearInterval(putaran);
    if (pembaca) { try { if (pembaca.isScanning) await pembaca.stop(); pembaca.clear(); } catch {} pembaca = null; }
    id('kamera').classList.remove('nyala');
    id('awal').hidden = false;
    id('bidik').hidden = id('kendali').hidden = true;
    perbesarTombol(1);
    id('senter').setAttribute('aria-pressed', 'false');
}
async function daftarKamera() {
    try {
        const semua = await Pembaca.getCameras(), kini = jalur()?.getSettings?.().deviceId;
        id('kameraMana').replaceChildren(...semua.map((k, i) => new Option(k.label || `Kamera ${i + 1}`, k.id, false, k.id === kini)));
        id('pilihKamera').hidden = semua.length < 2;
    } catch {}
}
const perbesarTombol = (z) => document.querySelectorAll('[data-zoom]').forEach((b) => b.setAttribute('aria-pressed', Number(b.dataset.zoom) === z));

id('buka').addEventListener('click', buka);
id('tutup').addEventListener('click', async () => { await matikan(); tampil('', 'Siap', 'Kamera ditutup.'); });
id('kameraMana').addEventListener('change', (e) => { kameraPilihan = e.target.value; buka(); });
document.querySelectorAll('[data-zoom]').forEach((b) => b.addEventListener('click', async () => {
    const z = Number(b.dataset.zoom), video = document.querySelector('#qr-reader video'), batas = bisa().zoom;
    perbesarTombol(z);
    let lensa = false;
    if (batas && batas.max >= z) {
        try { await jalur().applyConstraints({ advanced: [{ zoom: Math.max(batas.min, z) }] }); lensa = true; } catch {}
    }
    if (video) video.style.transform = lensa ? '' : `scale(${z})`;
}));
id('senter').addEventListener('click', async () => {
    const nyala = id('senter').getAttribute('aria-pressed') !== 'true';
    try { await jalur().applyConstraints({ advanced: [{ torch: nyala }] }); id('senter').setAttribute('aria-pressed', nyala); } catch {}
});
// Ketuk gambar kamera untuk memfokuskan ulang
id('kamera').addEventListener('click', async () => {
    if (!bisa().focusMode?.includes('manual')) return;
    try { await jalur().applyConstraints({ advanced: [{ focusMode: 'manual' }] }); } catch {}
    setTimeout(() => jalur()?.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {}), 120);
});
document.querySelectorAll('[data-foto]').forEach((b) => b.addEventListener('click', () => id('foto').click()));
id('foto').addEventListener('change', async (e) => {
    const berkas = e.target.files[0];
    e.target.value = '';
    if (!berkas) return;
    await matikan();
    tampil('', 'Membaca foto...');
    let kode;
    try { const p = new Pembaca('qr-reader', { verbose: false }); kode = await p.scanFile(berkas, false); p.clear(); } catch {}
    if (kode) catat(kode);
    else { tampil('gagal', 'QR tidak terbaca', 'Coba foto yang lebih jelas, atau ketik kode tiketnya.'); bunyi(false); }
});
</script>
@endpush
