{{-- Form bertahap untuk partials/isian-jemaat. Tanpa JavaScript, semua isian tampil sekaligus. --}}
@once
@push('akhir')
<script>
document.querySelectorAll('form[data-langkah]').forEach((form) => {
    const langkah = [...form.querySelectorAll('.langkah')], kirim = form.querySelector('.tombol'), mundur = form.querySelector('[data-mundur]');
    const pinjam = form.querySelector('[data-pinjam]'), kelas = form.querySelector('[data-kelas]'), sekolah = form.querySelector('[data-sekolah]');
    const judul = Object.assign(document.createElement('p'), { className: 'tulis merah' });
    judul.style.cssText = 'font-size: 36px; margin-bottom: 20px'; judul.setAttribute('aria-live', 'polite');
    form.prepend(judul);
    form.noValidate = true;

    // Yang sudah lulus tidak ditanya sekolahnya
    const aturSekolah = () => {
        if (!sekolah || !kelas) return;
        sekolah.hidden = kelas.value === '13';
        sekolah.querySelector('input').disabled = sekolah.hidden;
    };
    // Minat pelayanan minimal satu
    const aturMinat = () => form.querySelectorAll('[data-minimal]').forEach((k) => {
        const kotak = k.querySelectorAll('input');
        kotak[0].setCustomValidity([...kotak].some((i) => i.checked) ? '' : 'Pilih minimal satu. Boleh "Belum tahu".');
    });

    // Isian disimpan di HP ini sampai terkirim, kecuali di HP pinjaman
    const kunci = form.dataset.draf, isian = () => [...form.elements].filter((i) => i.name && i.type !== 'hidden' && !['consent', 'saudara', 'pinjam'].includes(i.name));
    const buang = () => { try { localStorage.removeItem(kunci); } catch {} };
    const catat = () => {
        if (!kunci) return;
        if (pinjam?.checked) return buang();
        try { localStorage.setItem(kunci, JSON.stringify(isian().map((i) => [i.name, i.value, i.checked]))); } catch {}
    };
    if (kunci && !pinjam?.checked && !form.querySelector('.salah')) {
        try {
            const draf = JSON.parse(localStorage.getItem(kunci) || '[]');
            isian().forEach((i) => {
                const d = draf.find(([n, v]) => n === i.name && (i.type !== 'checkbox' || v === i.value));
                if (!d) return;
                if (i.type === 'checkbox') i.checked = d[2]; else if (!i.value) i.value = d[1];
            });
        } catch {}
    }

    let kini = 0;
    const ke = (n, fokus = true) => {
        kini = n;
        langkah.forEach((l, i) => { l.hidden = i !== n; });
        judul.textContent = langkah[n].dataset.judul;
        kirim.textContent = n < langkah.length - 1 ? 'Lanjut' : (form.dataset.kirim || 'Kirim');
        mundur.hidden = n === 0;
        if (fokus) { judul.scrollIntoView({ block: 'center', behavior: 'instant' }); langkah[n].querySelector('input, select, textarea').focus({ preventScroll: true }); }
    };
    form.addEventListener('input', () => { aturSekolah(); aturMinat(); catat(); });
    mundur.addEventListener('click', () => ke(kini - 1));
    form.addEventListener('submit', (e) => {
        const salah = langkah[kini].querySelector(':is(input, select, textarea):invalid');
        if (salah) { e.preventDefault(); salah.reportValidity(); return; }
        if (kini < langkah.length - 1) { e.preventDefault(); ke(kini + 1); return; }
        kirim.disabled = true; kirim.textContent = 'Mengirim...';
    });
    addEventListener('pageshow', () => { kirim.disabled = false; ke(kini, false); });
    aturSekolah(); aturMinat();
    ke(form.querySelector('[data-mulai]').dataset.mulai - 1, false);
});
</script>
@endpush
@endonce
