# Absen QR dan Data Jemaat Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Anak memindai satu QR cetak yang tetap untuk absen, dan yang pertama kali mengisi data lengkap dulu di tempat.

**Architecture:** Satu kelas aturan jemaat (`FormJemaat`) dipakai form QR, form Gabung, dan form Fire Cell. `HadirController` menangani anak, `PintuController` menangani usher dan QR, `JemaatController` tetap menangani data pastoral. Kode QR tetap, dihitung dari kunci aplikasi dan nomor versi di `storage/app/qr_versi.txt`, jadi tidak perlu tabel baru; HP dikenali lewat cookie terenkripsi berisi kode acak.

**Tech Stack:** Laravel 12, Blade, JavaScript biasa, PHPUnit, Playwright untuk cek tampilan. Pustaka baru hanya `qrcode-generator` (MIT), satu berkas di `public/js`.

**Spec:** `docs/superpowers/specs/2026-12-25-absen-qr-dan-data-jemaat-design.md`

## Global Constraints
- Teks layar berbahasa Indonesia sederhana, gaya "Cetak Tangan", tanpa emoji, tanpa CDN baru.
- Halaman anak memakai `layouts.cetak`; halaman pengurus memakai `layouts.pengurus`.
- Absen dibuka hari Minggu 10.30 sampai 14.00 waktu Asia/Jakarta; ibadah jam 12.00.
- Yang boleh kosong hanya Instagram, dan nama sekolah kalau sudah lulus.
- Halaman anak tidak pernah menampilkan alamat, nomor, atau data orang tua yang tersimpan.
- Alamat dan nomor orang tua hanya untuk `div_pastoral` dan `super_admin`.
- Tidak menambah paket Composer. Kolom baru dipastikan ada lewat `Member::pastikanKolom()`, karena server mungkin belum menjalankan migrasi.
- Tidak ada data lama yang dihapus selama pengerjaan. Pengosongan hanya lewat tombol Super Admin.
- Semua tes: `php artisan test`. Commit di `claude/relaxed-euler-6f4ec1`.

## Review Focus
1. **Satu WiFi gereja:** puluhan anak punya alamat IP yang sama; pembatasan percobaan tidak boleh memblokir mereka (Task 4).
2. **Anak kembar** dengan WA dan tanggal lahir sama harus bisa terdaftar dua-duanya (Task 3).
3. **Tombol ditekan dua kali** saat internet lambat hanya mencatat satu absen (Task 3).
4. **HP pinjaman** tidak boleh mengingat anak yang meminjam (Task 3).
5. **Form dimulai jam 13.59 dan dikirim jam 14.03** tetap diterima; toleransi kirim 15 menit (Task 3).

## Berkas
| Berkas | Tugas |
|---|---|
| `app/Support/Hadir.php` (baru) | jam buka, kode QR tetap |
| `app/Support/FormJemaat.php` (baru) | aturan isian, pencarian data dobel, penyimpanan |
| `app/Http/Controllers/HadirController.php` (baru) | alur anak |
| `app/Http/Controllers/PintuController.php` (baru) | QR dan meja usher |
| `app/Models/Member.php`, `Attendance.php` | kolom baru, kelas, kelengkapan, catat hadir |
| `resources/views/hadir/{scan,form,cari,sudah,tutup}.blade.php` (baru) | layar anak |
| `resources/views/partials/isian-jemaat.blade.php` (baru) | isian bersama |
| `resources/views/admin/pintu/{index,qr}.blade.php` (baru) | layar usher |
| `resources/views/admin/jemaat/{data,ubah,kosongkan}.blade.php` | data pastoral |

---

### Task 1: Data jemaat dan kelas

**Files:** Modify `app/Models/Member.php`, `app/Models/Attendance.php`; Create `database/migrations/2026_12_25_000000_add_pendataan_to_members_table.php`; Test `tests/Feature/DataJemaatTest.php`

**Interfaces — Produces:**
- Kolom `members`: `nickname`, `district`, `grade` (7 sampai 12, 13 = sudah lulus), `grade_year`, `interests` (JSON), `fire_cell_ragu` (boolean), `device_token` (unik, boleh kosong), `inactive_at`
- `Member::pastikanKolom(): void`
- `Member::tahunAjaran(?CarbonInterface $hari = null): int` (Juli sampai Juni, memakai tahun awal)
- `$member->kelas_kini: ?int`, `$member->nama_kelas: string` ("Kelas 9" / "Sudah lulus" / "-")
- `Member::scopeKelas($q, int $kelas)`, `Member::scopeAktif($q)`
- `$member->kurang(): array` (nama isian wajib yang kosong), `$member->panggilan: string`
- `Attendance::catat(Member $m, string $tanggal): bool` (true kalau baru dicatat)

- [ ] **Step 1: Tulis tes yang gagal**
  - `test_grade_goes_up_every_july`: grade 9, grade_year 2026 → 9 pada 2027-06-30, 10 pada 2027-07-01, 13 pada 2031-08-01; `Member::kelas(10)` menemukan anak itu pada 2027-07-01.
  - `test_missing_answers_are_listed`: anak tanpa alamat dan `birth_date` = `TANGGAL_KOSONG` → `kurang()` memuat `address` dan `birth_date`; anak `grade` 13 tanpa sekolah tidak dianggap kurang.
  - `test_attendance_is_saved_once`: `catat()` dua kali → true lalu false, satu baris; `inactive_at` menjadi null.
  - `test_columns_are_added_without_migration`: kolom dihapus, `pastikanKolom()` dipanggil dua kali → semua kolom ada.
- [ ] **Step 2:** `php artisan test --filter=DataJemaatTest` → FAIL
- [ ] **Step 3: Implementasi.** Saringan kelas memakai `grade_year - grade = tahunAjaran - kelas` (urutan ini mencegah galat angka negatif di MySQL), dan `<=` untuk 13. `catat()` memakai transaksi dengan `lockForUpdate` pada baris jemaat. Migrasi memanggil `pastikanKolom()`.
- [ ] **Step 4:** tes yang sama → PASS. **Step 5:** commit `Data jemaat: kelas, kecamatan, minat pelayanan`

### Task 2: QR tetap dan jam buka

**Files:** Create `app/Support/Hadir.php`, `app/Http/Controllers/PintuController.php` (method `qr`), `resources/views/admin/pintu/qr.blade.php`, `public/js/qrcode.js`; Modify `routes/web.php`; Test `tests/Feature/HadirTest.php`

**Interfaces — Produces:**
- `Hadir::MULAI = '10:30'`, `Hadir::SELESAI = '14:00'`, `Hadir::TOLERANSI = 15` (menit)
- `Hadir::hari(): CarbonImmutable` (Minggu ini, atau Minggu berikutnya kalau absen sudah ditutup)
- `Hadir::kode(): string` (12 huruf dari HMAC nomor versi dengan `app.key`; sama setiap minggu)
- `Hadir::gantiKode(): void` (menaikkan nomor versi; berkas tidak ada berarti versi 1)
- `Hadir::cek(string $kode, bool $mengirim = false): string` → `buka` | `belum` | `selesai` | `diganti`
- Rute `hadir` = `GET /hadir/{kode?}`, `admin.pintu.qr` = `GET /admin/pintu/qr` (semua pengurus), `admin.pintu.qr.ganti` = `POST /admin/pintu/qr/ganti` (`super_admin`)

- [ ] **Step 1: Tes yang gagal** (`travelTo`): 2027-01-03 10.29 → `belum`; 10.30 dan 14.00 → `buka`; 14.01 → `selesai`; 14.10 dengan `$mengirim` → `buka`; 14.16 dengan `$mengirim` → `selesai`; kode pada 2027-01-03 sama dengan 2027-01-10 dan 2028-01-02; setelah `gantiKode()` kode lama → `diganti`; hari Senin → `belum`; selain Super Admin tidak bisa mengganti (403); mengganti tercatat di log; halaman QR berisi `route('hadir', $kode)`, tanpa tanggal, dan tidak memuat `cdn`.
- [ ] **Step 2:** `php artisan test --filter=HadirTest` → FAIL
- [ ] **Step 3: Implementasi.** `qrcode-generator` diambil dari registry npm dan disimpan lokal. Halaman QR: QR besar, "Scan untuk absen", alamat singkat, tombol Cetak (satu halaman A4), tombol Layar penuh, dan "Ganti QR" dengan konfirmasi bahwa cetakan lama tidak berlaku lagi.
- [ ] **Step 4:** PASS, lalu baca QR dari tangkapan layar dengan pembaca di `public/js/html5-qrcode.min.js` untuk memastikan alamatnya benar. **Step 5:** commit `QR absen`

### Task 3: Form dan absen anak

**Files:** Create `app/Support/FormJemaat.php`, `app/Http/Controllers/HadirController.php`, `resources/views/hadir/{scan,form,sudah,tutup}.blade.php`, `resources/views/partials/isian-jemaat.blade.php`; Modify `routes/web.php`; Test `tests/Feature/HadirTest.php`

**Interfaces**
- Consumes: Task 1 dan 2
- Produces:
  - `FormJemaat::KELAS`, `FormJemaat::MINAT` (musik, sosmed dan multimedia, usher, doa, acara, Fire Cell, belum tahu)
  - `FormJemaat::periksa(Request $r): array` (data siap simpan)
  - `FormJemaat::kembar(array $data): ?Member` (nama + tanggal lahir, atau WA + tanggal lahir)
  - `FormJemaat::simpan(array $data, ?Member $lama = null): Member`
  - `HadirController::ingat(Member $m): Cookie`; cookie `hadir_hp`, daftar `device_token`, paling banyak 5, satu tahun
  - Rute: `hadir.isi` `GET|POST /hadir/{kode}/isi`, `hadir.saya` `POST /hadir/{kode}/saya`, `hadir.sudah` `GET /hadir/{kode}/sudah`

- [ ] **Step 1: Tes yang gagal**
  - `test_first_scan_requires_every_answer`: setiap isian wajib dikosongkan bergantian → galat pada isian itu, 0 jemaat, 0 absen.
  - `test_parent_number_must_differ`: `0812…` dan `+62812…` yang sama ditolak.
  - `test_first_scan_saves_and_marks_present`: 1 jemaat, 1 absen tanggal 2027-01-03, layar "Sudah hadir", tamu dengan WA sama mendapat `arrived_at`.
  - `test_next_week_is_one_tap`: cookie dipakai lagi 2027-01-10 → "Hai Maureen", satu POST, absen kedua; alamat dan nomor tidak ada di HTML.
  - `test_incomplete_member_must_finish_first`: anak tanpa alamat diarahkan ke form yang hanya berisi pertanyaan yang kosong.
  - `test_double_submit_is_one_attendance` dan `test_duplicate_is_sent_to_lookup`.
  - `test_twins_can_both_register`: WA dan tanggal lahir sama, nama lain → ditanya dulu; dengan `saudara=1` → 2 jemaat.
  - `test_borrowed_phone_is_not_remembered`: `pinjam=1` → tidak ada cookie `hadir_hp`.
  - `test_late_submit_has_grace`: buka 13.59, kirim 14.03 → tercatat; kirim 14.16 → ditolak dengan pesan minta bantuan usher.
  - Fire Cell "belum punya" → `is_joined` false; "tidak tahu" → `fire_cell_ragu` true; nama di luar `firecell.php` ditolak.
- [ ] **Step 2:** FAIL. **Step 3: Implementasi.** Tiga langkah seperti form Gabung; tanpa JavaScript semua isian tampil. Isian sementara di `localStorage`, dihapus setelah terkirim dan tidak dipakai saat `pinjam`. Layar hijau menampilkan jam yang berjalan, supaya tangkapan layar lama ketahuan.
- [ ] **Step 4:** PASS. **Step 5:** commit `Absen QR dan form data jemaat`

### Task 4: Ganti HP

**Files:** Create `resources/views/hadir/cari.blade.php`; Modify `HadirController.php`, `routes/web.php`; Test `tests/Feature/HadirTest.php`

**Interfaces — Produces:** rute `hadir.cari` `GET|POST /hadir/{kode}/cari` (WhatsApp dan tanggal lahir)

- [ ] **Step 1: Tes yang gagal:** cocok → hanya panggilan yang tampil, HP diingat; dua anak cocok → memilih nama; tidak cocok → pesan sama untuk nomor salah dan tanggal salah; percobaan ke-6 dalam semenit untuk satu nomor → ditolak; 60 nomor berbeda dari satu IP → semuanya dilayani.
- [ ] **Step 2:** FAIL. **Step 3:** `RateLimiter` per nomor (5 per menit) dan per IP (200 per menit). **Step 4:** PASS. **Step 5:** commit `Absen dari HP lain`

### Task 5: Meja usher

**Files:** Modify `PintuController.php`, `routes/web.php`, `app/Support/MenuPengurus.php`, `tests/Feature/DashboardTest.php`; Create `resources/views/admin/pintu/index.blade.php`; Test `tests/Feature/PintuTest.php`

**Interfaces — Produces:** `admin.pintu` `GET /admin/pintu` dan `admin.pintu.hadir` `POST /admin/pintu/{member}` (`volunteer`, `div_pastoral`); menu "Absen di pintu" dan "QR absen"

- [ ] **Step 1: Tes yang gagal:** jumlah hadir, tanda "baru pertama datang", mencatat dan membatalkan, pembatalan masuk log aktivitas; volunteer tidak menerima alamat atau nomor di HTML; peran lain 403; tautan "Isi data di HP ini" memakai `pinjam=1`.
- [ ] **Step 2:** FAIL. **Step 3:** cari nama di halaman seperti Scan tiket; angka diperbarui tiap 20 detik. **Step 4:** PASS. **Step 5:** commit `Absen di pintu untuk usher`

### Task 6: Data jemaat untuk pastoral dan Divisi Cell

**Files:** Modify `JemaatController.php`, `PengurusController.php`, `resources/views/admin/jemaat/data.blade.php`, `resources/views/admin/anggota.blade.php`, `resources/views/admin/rincian.blade.php`, `routes/web.php`; Create `resources/views/admin/jemaat/ubah.blade.php`; Test `tests/Feature/DataJemaatTest.php`

**Interfaces — Produces:** `admin.jemaat.ubah` `GET|PUT /admin/pastoral/jemaat/{member}`, `admin.jemaat.unduh`, `admin.anggota.cell` `POST /admin/anggota/{member}/cell`

- [ ] **Step 1: Tes yang gagal:** saringan kelas, sekolah, kecamatan, Fire Cell, minat, dan "belum lengkap" masing-masing; ubah data dan tandai tidak aktif; "Putuskan HP" mengosongkan `device_token`; yang tidak aktif hilang dari Absen dan Perlu disapa, tetapi absen lamanya tetap di Rekap; unduhan memuat semua kolom; Divisi Cell memilihkan Fire Cell dan tidak melihat alamat atau nomor orang tua.
- [ ] **Step 2:** FAIL. **Step 3:** implementasi. **Step 4:** PASS. **Step 5:** commit `Data jemaat bisa disaring dan diubah`

### Task 7: Form Gabung, form Fire Cell, dan Kebijakan Privasi

**Files:** Modify `PublicController.php`, `resources/views/welcome.blade.php`, `resources/views/cells.blade.php`, `resources/views/privasi.blade.php`, `resources/views/orang-tua.blade.php`; Test `tests/Feature/JoinConsentTest.php`, `HomepageTest.php`, `PublicPagesTest.php`

- [ ] **Step 1: Tes yang gagal:** `/join-us` dengan data lengkap menyimpan tanpa absen; mengisi dua kali tetap satu orang dan pesannya tidak membocorkan data; form ditutup tetap menolak; kebijakan privasi menyebut kelas, kecamatan, minat pelayanan, dan absen lewat QR.
- [ ] **Step 2:** FAIL. **Step 3:** kedua form memakai `partials.isian-jemaat` dan `FormJemaat`. **Step 4:** seluruh tes PASS. **Step 5:** commit `Form Gabung memakai data yang sama`

### Task 8: Cadangan dan pengosongan

**Files:** Modify `JemaatController.php`, `routes/web.php`; Create `resources/views/admin/jemaat/kosongkan.blade.php`; Test `tests/Feature/KosongkanTest.php`

**Interfaces — Produces:** `admin.kosongkan` `GET|DELETE /admin/pastoral/kosongkan`, `admin.cadangan` `GET /admin/pastoral/cadangan/{jenis}` (`jemaat` | `absen`); hanya `super_admin`

- [ ] **Step 1: Tes yang gagal:** pastoral 403; tanpa mengunduh kedua cadangan → ditolak; kata selain `HAPUS SEMUA` → ditolak; setelah benar → jemaat dan absen 0, sedangkan jumlah kas, acara, peserta, tamu, foto, doa, dan akun tidak berubah; ada catatan di log; cadangan jemaat bisa dimasukkan lagi lewat Impor (11 kolom pertama mengikuti urutan impor).
- [ ] **Step 2:** FAIL. **Step 3:** hapus dengan `delete()` dalam transaksi, bukan `truncate()`. Cadangan berlaku satu jam. **Step 4:** PASS. **Step 5:** commit `Cadangan dan pengosongan data jemaat`

### Task 9: Pemeriksaan akhir

- [ ] Seluruh tes PASS.
- [ ] Playwright di 360, 390, dan 1366: scan pertama, minggu berikutnya, ganti HP, HP pinjaman, meja usher, QR, data jemaat. Tanpa galat JavaScript dan tanpa geser ke samping.
- [ ] Internet lambat dan terputus saat mengirim: isian tidak hilang, absen tidak dobel.
- [ ] Tangkapan layar dilihat dan dikirim ke pemilik website.
- [ ] Yang harus dilakukan pemilik di HP asli: scan dengan kamera Android dan iPhone, lalu buka lagi Minggu berikutnya untuk memastikan HP masih dikenali.
