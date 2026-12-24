@extends('layouts.cetak', [
    'seoTitle' => 'Kebijakan Privasi - DOT Teens GBI ERC Sawangan',
    'seoDescription' => 'Bagaimana DRP Outstanding Teens (DOT) GBI ERC Sawangan mengumpulkan, memakai, dan menjaga data pribadi anggota, pendaftar acara, dan orang tua.',
    'seoPath' => '/privasi',
])

{{--
    Kebijakan Privasi DOT Teens.
    Ubah teks di file ini bila praktik pengelolaan data berubah, lalu perbarui tanggal di bawah judul.
--}}

@push('gaya') @include('partials.gaya-baca') @endpush

@section('content')
<div class="w baca">
    <header class="pembuka satu">
        <h1 class="judul merah">Data kamu<br>kami jaga</h1>
        <p>
            Ini Kebijakan Privasi kami: data apa saja yang dikumpulkan website DRP Outstanding Teens (DOT) GBI ERC Sawangan,
            untuk apa dipakai, dan bagaimana kamu atau orang tuamu bisa meminta data itu diubah atau dihapus.
        </p>
        <p>Terakhir diperbarui: 25 Desember 2026</p>
    </header>

    <section class="bab">
        <h2 class="info">Data yang kami kumpulkan</h2>
        <div>
            <ul>
                <li><strong>Form gabung, form Fire Cell, dan absen pertama kali:</strong> nama, nama panggilan, tanggal lahir, nomor WhatsApp,
                    alamat dan kecamatan, kelas dan nama sekolah, Fire Cell, minat pelayanan, nama dan nomor WhatsApp orang tua/wali,
                    serta Instagram kalau diisi.</li>
                <li><strong>Form "Pertama kali?":</strong> nama, nomor WhatsApp, dan tahun lahir, supaya kamu bisa disambut saat datang.
                    Kalau kamu membuka link undangan teman, nama panggilan temanmu ikut tercatat.</li>
                <li><strong>Jumlah kunjungan:</strong> kami menghitung berapa kali halaman dibuka dan asalnya (misalnya Instagram), tanpa mencatat siapa kamu.</li>
                <li><strong>Pendaftaran acara (e-tiket):</strong> nama, nomor WhatsApp, kategori peserta, dan bila diisi: email, asal, dan catatan.</li>
                <li><strong>Pokok doa:</strong> isi doa dan nama (boleh dikosongkan).</li>
                <li><strong>Kehadiran:</strong> tanggal dan jam saat kamu absen lewat QR di pintu, dicatat pengurus, atau tiketmu dipindai di acara.</li>
                <li><strong>HP yang kamu pakai absen:</strong> kami menyimpan kode acak di HP itu paling lama satu tahun, supaya minggu berikutnya kamu
                    tinggal menekan satu tombol. Isian yang belum terkirim juga tersimpan di HP itu sampai kamu selesai. Centang "HP pinjaman" kalau tidak mau diingat.</li>
            </ul>
            <p>
                Foto yang kamu pakai di halaman Twibbon diproses di HP/laptopmu sendiri dan tidak dikirim ke server kami.
            </p>
        </div>
    </section>

    <section class="bab">
        <h2 class="info">Untuk apa data dipakai</h2>
        <div>
            <ul>
                <li>Menghubungi dan menyambut kamu, lalu memasukkan kamu ke Fire Cell yang sesuai usia.</li>
                <li>Pendampingan rohani (misalnya mengunjungi atau menyapa teman yang lama tidak hadir) dan mendoakan pokok doa.</li>
                <li>Mengirim e-tiket, mencatat kehadiran, dan memberi info acara DOT.</li>
                <li>Menghubungi orang tua/wali bila perlu, misalnya untuk izin kegiatan atau keadaan darurat.</li>
            </ul>
            <p>Data <strong>tidak dijual</strong> dan <strong>tidak dibagikan</strong> ke pihak luar, dan tidak dipakai untuk iklan.</p>
        </div>
    </section>

    <section class="bab">
        <h2 class="info">Siapa yang bisa melihat</h2>
        <div>
            <p>
                Hanya pengurus DOT yang bertugas (tim penyambut, tim pastoral, ketua Fire Cell, tim acara, dan bendahara sesuai tugasnya)
                yang bisa membuka data, melalui halaman admin yang memakai login.
            </p>
            <p>
                Alamat dan data orang tua/wali hanya bisa dibuka tim pastoral dan penanggung jawab website.
                Tim penyambut di pintu hanya melihat nama, kelas, dan jam kamu datang.
            </p>
        </div>
    </section>

    <section class="bab">
        <h2 class="info">Pendaftar di bawah 18 tahun</h2>
        <div>
            <p>
                Sebagian besar anggota DOT masih SMP–SMA. Saat mendaftar, pendaftar di bawah 18 tahun menyatakan bahwa orang tua/wali
                sudah tahu dan mengizinkan. Orang tua/wali boleh kapan saja meminta melihat, mengubah, atau menghapus data anaknya.
                Info lebih lengkap untuk orang tua ada di halaman <a href="/orang-tua">Untuk Orang Tua</a>.
            </p>
        </div>
    </section>

    <section class="bab">
        <h2 class="info">Hak kamu</h2>
        <div>
            <p>Sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi, kamu (atau orang tua/wali) berhak:</p>
            <ul>
                <li>meminta salinan data yang kami simpan;</li>
                <li>memperbaiki data yang salah;</li>
                <li>meminta data dihapus atau berhenti dihubungi;</li>
                <li>menarik kembali persetujuan kapan saja.</li>
            </ul>
            <p>
                Data disimpan selama kamu aktif di DOT. Bila kamu meminta berhenti atau data dihapus, kami hapus paling lambat
                3 x 24 jam setelah permintaan diterima, kecuali catatan yang wajib disimpan untuk laporan keuangan gereja.
            </p>
        </div>
    </section>

    <section class="bab">
        <h2 class="info">Hubungi kami</h2>
        <div>
            <p>Untuk pertanyaan atau permintaan soal data, hubungi pengurus DOT:</p>
            <a class="tombol" href="https://wa.me/6285173280626?text=Halo%20kak,%20aku%20mau%20tanya%20soal%20data%20pribadi%20di%20DOT" target="_blank" rel="noopener">WhatsApp DOT <span style="white-space: nowrap">0851-7328-0626</span></a>
        </div>
    </section>
</div>
@endsection
