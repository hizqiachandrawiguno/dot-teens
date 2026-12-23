@extends('layouts.simple', [
    'seoTitle' => 'Kebijakan Privasi - DOT Teens GBI ERC Sawangan',
    'seoDescription' => 'Bagaimana DRP Outstanding Teens (DOT) GBI ERC Sawangan mengumpulkan, memakai, dan menjaga data pribadi anggota, pendaftar acara, dan orang tua.',
    'seoPath' => '/privasi',
])

{{--
    Kebijakan Privasi DOT Teens.
    Ubah teks di file ini bila praktik pengelolaan data berubah, lalu perbarui tanggal di bawah judul.
--}}

@section('content')
    <p class="page-eyebrow mb-2">Kebijakan Privasi</p>
    <h1 class="fw-bold mb-3">Data kamu kami jaga</h1>
    <p class="page-lead">
        Halaman ini menjelaskan data apa saja yang dikumpulkan website DRP Outstanding Teens (DOT) GBI ERC Sawangan,
        untuk apa dipakai, dan bagaimana kamu atau orang tuamu bisa meminta data itu diubah atau dihapus.
    </p>
    <p class="muted small mb-4">Terakhir diperbarui: 23 Desember 2026</p>

    <section class="info-card">
        <h2><i class="fa-solid fa-list-check" aria-hidden="true"></i> Data yang kami kumpulkan</h2>
        <ul>
            <li><strong>Form "Daftar Anggota Baru" dan form Fire Cell:</strong> nama, nomor WhatsApp, tanggal lahir, alamat,
                dan bila diisi: email, Instagram, hobi, asal sekolah, Fire Cell, serta nama dan nomor orang tua/wali.</li>
            <li><strong>Pendaftaran acara (e-tiket):</strong> nama, nomor WhatsApp, kategori peserta, dan bila diisi: email, asal, dan catatan.</li>
            <li><strong>Pokok doa:</strong> isi doa dan nama (boleh dikosongkan).</li>
            <li><strong>Kehadiran:</strong> catatan saat tiket atau kehadiranmu dipindai di ibadah atau acara.</li>
        </ul>
        <p class="mt-3 muted small">
            Foto yang kamu pakai di halaman Twibbon diproses di HP/laptopmu sendiri dan tidak dikirim ke server kami.
        </p>
    </section>

    <section class="info-card">
        <h2><i class="fa-solid fa-bullseye" aria-hidden="true"></i> Untuk apa data dipakai</h2>
        <ul>
            <li>Menghubungi dan menyambut kamu, lalu memasukkan kamu ke Fire Cell yang sesuai usia.</li>
            <li>Pendampingan rohani (misalnya mengunjungi atau menyapa teman yang lama tidak hadir) dan mendoakan pokok doa.</li>
            <li>Mengirim e-tiket, mencatat kehadiran, dan memberi info acara DOT.</li>
            <li>Menghubungi orang tua/wali bila perlu, misalnya untuk izin kegiatan atau keadaan darurat.</li>
        </ul>
        <p class="mt-3">Data <strong>tidak dijual</strong> dan <strong>tidak dibagikan</strong> ke pihak luar, dan tidak dipakai untuk iklan.</p>
    </section>

    <section class="info-card">
        <h2><i class="fa-solid fa-user-lock" aria-hidden="true"></i> Siapa yang bisa melihat</h2>
        <p>
            Hanya pengurus DOT yang bertugas (tim pastoral, ketua Fire Cell, tim acara, dan bendahara sesuai tugasnya)
            yang bisa membuka data, melalui halaman admin yang memakai login.
        </p>
    </section>

    <section class="info-card">
        <h2><i class="fa-solid fa-children" aria-hidden="true"></i> Pendaftar di bawah 18 tahun</h2>
        <p>
            Sebagian besar anggota DOT masih SMP–SMA. Saat mendaftar, pendaftar di bawah 18 tahun menyatakan bahwa orang tua/wali
            sudah tahu dan mengizinkan. Orang tua/wali boleh kapan saja meminta melihat, mengubah, atau menghapus data anaknya.
            Info lebih lengkap untuk orang tua ada di halaman <a href="/orang-tua">Untuk Orang Tua</a>.
        </p>
    </section>

    <section class="info-card">
        <h2><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Hak kamu</h2>
        <p>Sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi, kamu (atau orang tua/wali) berhak:</p>
        <ul>
            <li>meminta salinan data yang kami simpan;</li>
            <li>memperbaiki data yang salah;</li>
            <li>meminta data dihapus atau berhenti dihubungi;</li>
            <li>menarik kembali persetujuan kapan saja.</li>
        </ul>
        <p class="mt-3">
            Data disimpan selama kamu aktif di DOT. Bila kamu meminta berhenti atau data dihapus, kami hapus paling lambat
            3 x 24 jam setelah permintaan diterima, kecuali catatan yang wajib disimpan untuk laporan keuangan gereja.
        </p>
    </section>

    <section class="info-card">
        <h2><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Hubungi kami</h2>
        <p>Untuk pertanyaan atau permintaan soal data, hubungi pengurus DOT:</p>
        <a class="btn-wa mt-1" href="https://wa.me/6285173280626?text=Halo%20kak,%20aku%20mau%20tanya%20soal%20data%20pribadi%20di%20DOT" target="_blank" rel="noopener">
            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WhatsApp DOT 0851-7328-0626
        </a>
    </section>
@endsection
