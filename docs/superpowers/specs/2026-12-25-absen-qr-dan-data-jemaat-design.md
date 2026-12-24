# Absen QR dan data jemaat baru

Status: menunggu persetujuan. Belum ada yang dibuat.

## Tujuan
Mulai awal 2027 data jemaat DOT dikumpulkan ulang dari nol. Anak memindai satu QR sebelum masuk ruang ibadah. Pemindaian itu mencatat kehadiran dan, untuk yang pertama kali, sekaligus mengisi data lengkap.

Berhasil kalau: setiap anak yang hadir punya satu data yang lengkap, dan absen Minggu berikutnya cukup beberapa detik.

## Keputusan pemilik website
- QR disediakan di tempat ibadah; absen dilakukan sebelum masuk ruang ibadah.
- Kebanyakan anak membawa HP, jadi anak mengisi sendiri.
- Alamat, nomor orang tua, dan minat pelayanan wajib diisi di tempat. Tidak ada yang ditunda ke rumah.
- Data lama kemungkinan dihapus.
- QR sama setiap minggu, karena akan dicetak.

## Cara yang dipertimbangkan
1. **Satu QR di tempat ibadah, dipindai HP anak (dipilih).** Data dan absen jadi satu langkah. Kekurangannya: QR bisa difoto, dan sebagian anak tetap perlu dibantu.
2. **Setiap anak punya kartu QR, dipindai usher.** Lebih sulit dicurangi, tetapi kartu harus dicetak, bisa hilang, dan datanya tetap harus dikumpulkan dengan cara lain.
3. **Usher mencatat semua di satu perangkat.** Paling sederhana, tetapi antre dan membebani usher.

## Alur anak
**Pertama kali.** Pindai QR, isi form tiga langkah, tekan Kirim. Kehadiran baru tercatat setelah semua yang wajib terisi. Lalu muncul layar hijau besar "Sudah hadir", berisi nama panggilan, tanggal, dan jam, untuk ditunjukkan ke usher di pintu.

**Minggu berikutnya.** HP mengenali anak itu: "Hai Maureen!", satu tombol "Saya hadir", lalu layar hijau. Ada pilihan "Bukan saya" untuk HP yang dipakai kakak dan adik.

**Ganti HP atau pinjam HP.** Masukkan nomor WhatsApp dan tanggal lahir. Kalau cocok, hanya nama panggilan yang ditampilkan.

**Tanpa HP.** Usher mencari namanya dan mencatat hadir, atau membukakan form di HP usher.

**Data belum lengkap.** Kalau ada isian wajib yang kosong, form itu muncul dulu sebelum bisa absen.

## Isi form
| Langkah | Isian | Wajib |
|---|---|---|
| 1. Kamu | Nama lengkap, nama panggilan, tanggal lahir, WhatsApp | Ya |
| | Instagram | Tidak |
| 2. Rumah dan sekolah | Alamat, kecamatan | Ya |
| | Kelas: 7 sampai 12, atau sudah lulus | Ya |
| | Nama sekolah (tidak ditanyakan kalau sudah lulus) | Ya |
| 3. DOT dan orang tua | Fire Cell: pilih dari daftar, "belum punya", atau "tidak tahu" | Ya |
| | Minat pelayanan, boleh lebih dari satu: musik, sosmed dan multimedia, usher, doa, acara, Fire Cell, belum tahu | Ya |
| | Nama dan WhatsApp orang tua atau wali | Ya |
| | Persetujuan Kebijakan Privasi | Ya |

- Nomor orang tua tidak boleh sama dengan nomor anak. Petunjuknya: "Lihat di kontak HP kamu".
- Isian tersimpan sementara di HP, jadi tidak hilang kalau halaman tertutup atau internet terputus. Isian itu dihapus setelah terkirim.
- Kelas disimpan bersama tahun ajarannya dan naik sendiri setiap Juli.

## Aturan absen
- Absen dibuka hari Minggu jam 10.30 sampai 14.00 (ibadah jam 12.00).
- QR tetap sama setiap minggu, jadi cukup dicetak sekali. Kalau disalahgunakan, Super Admin bisa menekan "Ganti QR"; QR cetakan lama lalu menampilkan "QR ini sudah tidak berlaku".
- Satu anak tercatat satu kali per tanggal. Menekan dua kali tetap menampilkan "Sudah hadir".
- QR yang difoto bisa dipakai dari rumah, tetapi hanya hari Minggu pada jam absen. Pencegahannya: usher melihat layar hijau di pintu. Lokasi GPS tidak dipakai, karena sering meleset di dalam gedung dan meminta izin tambahan dari anak.

## Mencegah data dobel
Sebelum menyimpan, website mencari nama dan tanggal lahir yang sama, atau WhatsApp dan tanggal lahir yang sama. Kalau ada, anak diarahkan ke "Ganti HP" dan tidak dibuatkan data baru.

## Halaman pengurus
- **QR absen** (semua pengurus): QR besar siap cetak ukuran A4, atau ditampilkan di layar.
- **Kehadiran di pintu** (volunteer, pastoral): jumlah hadir, yang baru pertama datang, cari nama lalu catat hadir, batalkan.
- **Data jemaat** (pastoral): cari; saring kelas, sekolah, kecamatan, Fire Cell, minat pelayanan, dan data belum lengkap; ubah data; tandai tidak aktif; unduh untuk Excel.
- **Belum punya Fire Cell** (Divisi Cell): daftar anak, bisa langsung dipilihkan Fire Cell.
- Volunteer hanya melihat nama, kelas, dan status hadir. Alamat dan nomor orang tua hanya terlihat oleh Pastoral dan Super Admin.

## Bagian lama yang ikut berubah
- Form Gabung di beranda memakai isian dan pemeriksaan data dobel yang sama, tanpa mencatat hadir.
- Tamu dari halaman "Pertama kali datang" ditandai sudah datang kalau WhatsApp-nya sama.
- Absen manual, Perlu disapa, dan Rekap tetap ada dan membaca data yang sama.
- Kebijakan Privasi ditambah: kelas, kecamatan, minat pelayanan, dan absen lewat QR.

## Mengosongkan data lama
- Hanya Super Admin, dan hanya data jemaat beserta absennya. Kas, acara, tamu, foto, pokok doa, dan akun pengurus tidak disentuh.
- Urutannya: unduh cadangan data jemaat dan absen, lalu ketik kata konfirmasi, baru tombolnya aktif.
- Dilakukan pemilik website sendiri, setelah uji coba selesai.

## Keamanan
- HP dikenali dengan kode acak yang bisa dicabut, bukan nomor urut jemaat.
- Pencarian dengan WhatsApp dan tanggal lahir dibatasi jumlah percobaannya.
- Halaman anak tidak pernah menampilkan alamat, nomor, atau data orang tua yang sudah tersimpan.

## Bukan bagian dari ini
Aplikasi HP, akun login untuk anak, GPS, pengenalan wajah, dan pesan WhatsApp otomatis.

## Uji dan peluncuran
1. Tes otomatis: absen dobel, QR yang sudah diganti, di luar jam, data dobel, kenaikan kelas, hak akses, pengosongan data.
2. Uji di HP Android dan iPhone, termasuk saat internet lambat.
3. Uji coba satu Minggu dengan pengurus.
4. Kosongkan data lama, lalu mulai.
5. Minggu pertama: QR dipasang di beberapa titik dan anak diminta datang 15 sampai 20 menit lebih awal.

## Diserahkan ke pembuat
Bentuk tabel, cara membuat kode QR, dan susunan halaman, mengikuti gaya "Cetak Tangan" dan pola kode yang sudah ada. Server mungkin belum menjalankan migrasi, jadi kolom baru dipastikan ada seperti pada fitur tamu.
