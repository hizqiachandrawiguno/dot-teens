<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Member;
use App\Support\Csv;
use App\Support\FormJemaat;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/** Ruang pastoral: absen, siapa yang perlu disapa, rekap, dan data jemaat. */
class JemaatController extends Controller
{
    public function __construct()
    {
        Member::pastikanKolom();
    }

    public function absen(Request $request)
    {
        $tanggal = $this->tanggal($request->query('tanggal')) ?? now()->toDateString();

        $hadir = Attendance::whereDate('attendance_date', $tanggal)->pluck('member_id')->flip();

        return view('admin.jemaat.absen', [
            'tanggal' => $tanggal,
            // Yang tidak aktif tetap tampil di tanggal saat dia hadir
            'jemaat' => Member::orderBy('name')->get(['id', 'name', 'fire_cell', 'inactive_at'])->filter(fn ($m) => ! $m->inactive_at || $hadir->has($m->id)),
            'hadir' => $hadir,
        ]);
    }

    /** Hanya menyimpan yang berubah, supaya dua orang bisa mengabsen bersamaan tanpa saling menghapus. */
    public function simpanAbsen(Request $request)
    {
        $data = $request->validate([
            'tanggal' => 'required|date_format:Y-m-d|before_or_equal:today',
            'hadir' => 'array', 'hadir.*' => 'integer',
            'semula' => 'array', 'semula.*' => 'integer',
        ], ['tanggal.*' => 'Tanggal absen belum benar, atau belum lewat.']);

        $hadir = collect($data['hadir'] ?? [])->map(fn ($id) => (int) $id)->unique();
        $dibatalkan = collect($data['semula'] ?? [])->map(fn ($id) => (int) $id)->diff($hadir);
        if ($hadir->isEmpty() && $dibatalkan->isEmpty()) return back()->with('error', 'Centang dulu siapa saja yang hadir.');

        DB::transaction(function () use ($data, $hadir, $dibatalkan) {
            $tercatat = fn () => Attendance::whereDate('attendance_date', $data['tanggal']);
            $tercatat()->whereIn('member_id', $dibatalkan)->delete();
            $sudah = $tercatat()->pluck('member_id');
            Member::whereIn('id', $hadir->diff($sudah))->pluck('id')->each(fn ($id) => Attendance::create([
                'member_id' => $id, 'attendance_date' => $data['tanggal'], 'status' => 'hadir',
            ]));
        });

        $jumlah = Attendance::whereDate('attendance_date', $data['tanggal'])->distinct()->count('member_id');

        return redirect('/admin/pastoral?tanggal=' . $data['tanggal'])->with('success', "Absen tersimpan. {$jumlah} orang hadir pada " . $this->indo($data['tanggal']) . '.');
    }

    public function sapa()
    {
        $jemaat = Member::aktif()->withMax('attendances', 'attendance_date')->orderBy('name')->get();
        $hariIni = Carbon::today();

        $ulangTahun = $jemaat->filter(fn ($m) => $m->tanggal_lahir)->map(function ($m) use ($hariIni) {
            $hari = $m->tanggal_lahir->copy()->year($hariIni->year);
            if ($hari->lt($hariIni)) $hari = $m->tanggal_lahir->copy()->year($hariIni->year + 1);

            return ['orang' => $m, 'hari' => $hari, 'umur' => $hari->year - $m->tanggal_lahir->year];
        })->filter(fn ($u) => $hariIni->diffInDays($u['hari']) <= 7)->sortBy('hari')->values();

        return view('admin.jemaat.sapa', [
            'ulangTahun' => $ulangTahun,
            'lama' => $jemaat->filter(fn ($m) => $m->attendances_max_attendance_date && Carbon::parse($m->attendances_max_attendance_date)->lte($hariIni->copy()->subWeeks(3)))
                ->sortBy('attendances_max_attendance_date'),
            'belumPernah' => $jemaat->whereNull('attendances_max_attendance_date'),
        ]);
    }

    public function rekap(Request $request)
    {
        $tanggal = Attendance::selectRaw('attendance_date, count(distinct member_id) as jumlah')
            ->groupBy('attendance_date')->orderByDesc('attendance_date')->get()
            ->mapWithKeys(fn ($a) => [substr($a->attendance_date, 0, 10) => $a->jumlah]);
        $pilih = $this->tanggal($request->query('filter_date')) ?? $tanggal->keys()->first();

        return view('admin.jemaat.rekap', [
            'tanggal' => $tanggal,
            'pilih' => $pilih,
            'hadir' => $pilih ? Member::whereHas('attendances', fn ($q) => $q->whereDate('attendance_date', $pilih))->orderBy('name')->get() : collect(),
        ]);
    }

    public function hapusRekap(Request $request)
    {
        $tanggal = $request->validate(['reset_date' => 'required|date_format:Y-m-d'])['reset_date'];
        $jumlah = Attendance::whereDate('attendance_date', $tanggal)->delete();
        ActivityLog::catat('HAPUS ABSENSI', "menghapus {$jumlah} absen tanggal " . $this->indo($tanggal));

        return redirect('/admin/pastoral/recap')->with('success', 'Absen tanggal ' . $this->indo($tanggal) . ' sudah dihapus.');
    }

    public function data(Request $request)
    {
        [$saring, $jemaat] = $this->saring($request);
        $hal = LengthAwarePaginator::resolveCurrentPage();
        $pilihan = fn ($kolom) => Member::aktif()->whereNotNull($kolom)->where($kolom, '!=', '')->distinct()->orderBy($kolom)->pluck($kolom);

        return view('admin.jemaat.data', [
            'saring' => $saring,
            'disaring' => (bool) array_filter($saring),
            'jemaat' => new LengthAwarePaginator($jemaat->forPage($hal, 50)->values(), $jemaat->count(), 50, $hal, ['path' => $request->url(), 'query' => array_filter($saring)]),
            'sekolah' => $pilihan('school'),
            'kecamatan' => $pilihan('district'),
            'cell' => $pilihan('fire_cell'),
            'kurang' => Member::aktif()->get()->filter(fn ($m) => $m->kurang())->count(),
            'formBuka' => $this->formBuka(),
        ]);
    }

    public function unduh(Request $request)
    {
        ActivityLog::catat('UNDUH JEMAAT', 'mengunduh data jemaat');

        return Csv::unduh('jemaat-dot-' . now()->toDateString() . '.csv', $this->barisJemaat($this->saring($request)[1]));
    }

    public function ubah(Member $member)
    {
        return view('admin.jemaat.ubah', ['m' => $member]);
    }

    public function simpanUbah(Request $request, Member $member)
    {
        FormJemaat::simpan(FormJemaat::periksa($request, $member, null, true), $member);
        ActivityLog::catat('UBAH JEMAAT', "mengubah data jemaat {$member->name}");

        return back()->with('success', "Data {$member->name} sudah disimpan.");
    }

    public function aksi(Request $request, Member $member)
    {
        $aksi = $request->validate(['aksi' => 'required|in:aktif,nonaktif,putuskan'])['aksi'];
        $member->forceFill(match ($aksi) {
            'aktif' => ['inactive_at' => null], 'nonaktif' => ['inactive_at' => now()], 'putuskan' => ['device_token' => null],
        })->save();
        $ket = match ($aksi) {
            'aktif' => 'aktif lagi', 'nonaktif' => 'ditandai tidak aktif', 'putuskan' => 'tidak lagi diingat oleh HP mana pun',
        };
        ActivityLog::catat('UBAH JEMAAT', "mengubah {$member->name}: {$ket}");

        return back()->with('success', "{$member->name} {$ket}.");
    }

    public function kosongkan()
    {
        return view('admin.jemaat.kosongkan', ['jemaat' => Member::count(), 'absen' => Attendance::count(), 'sudah' => array_filter(['jemaat' => $this->cadanganSah('jemaat'), 'absen' => $this->cadanganSah('absen')])]);
    }

    public function cadangan(string $jenis)
    {
        session(["cadangan.{$jenis}" => now()->timestamp]);
        ActivityLog::catat('CADANGKAN JEMAAT', "mengunduh cadangan {$jenis}");

        return Csv::unduh("cadangan-{$jenis}-dot-" . now()->toDateString() . '.csv',
            $jenis === 'jemaat' ? $this->barisJemaat(Member::withMax('attendances', 'attendance_date')->orderBy('name')->get()) : $this->barisAbsen());
    }

    /** Hanya jemaat dan absennya. Kas, acara, peserta, tamu, foto, doa, dan akun pengurus tidak disentuh. */
    public function hapusSemua(Request $request)
    {
        if (! $this->cadanganSah('jemaat') || ! $this->cadanganSah('absen')) {
            return back()->with('error', 'Unduh dulu kedua cadangan yang terbaru. Cadangan berlaku satu jam, dan harus diulang kalau ada data yang berubah.');
        }
        $request->validate(['kata' => 'required|in:HAPUS SEMUA', 'periksa' => 'accepted'], ['kata.*' => 'Ketik HAPUS SEMUA dengan huruf besar.', 'periksa.*' => 'Buka dulu kedua berkas cadangannya, lalu centang.']);

        [$jemaat, $absen] = DB::transaction(function () {
            $jumlah = [Member::count(), Attendance::count()];
            Attendance::query()->delete();
            Member::query()->delete();

            return $jumlah;
        });
        session()->forget('cadangan');
        ActivityLog::catat('KOSONGKAN JEMAAT', "mengosongkan {$jemaat} jemaat dan {$absen} catatan absen");

        return redirect()->route('admin.kosongkan')->with('success', "{$jemaat} jemaat dan {$absen} catatan absen sudah dihapus. Simpan baik-baik kedua berkas cadangannya.");
    }

    /** Diunduh paling lama satu jam lalu, dan belum ada data yang berubah sesudahnya. */
    private function cadanganSah(string $jenis): bool
    {
        $saat = session("cadangan.{$jenis}");
        if (! $saat || now()->timestamp - $saat > 3600) return false;
        $terakhir = ($jenis === 'jemaat' ? Member::class : Attendance::class)::max('updated_at');

        return ! $terakhir || strtotime($terakhir) <= $saat;
    }

    private function barisAbsen(): iterable
    {
        yield ['Tanggal', 'Nama Lengkap', 'WhatsApp', 'Dicatat'];
        foreach (Attendance::with('member')->orderBy('attendance_date')->orderBy('id')->lazy() as $a) {
            yield [substr($a->attendance_date, 0, 10), $a->member?->name, $a->member?->phone_number, $a->created_at?->format('Y-m-d H:i')];
        }
    }

    /** Saringan halaman data jemaat: [isi saringan, orang yang cocok]. */
    private function saring(Request $request): array
    {
        $saring = array_map(fn ($isi) => is_string($isi) ? trim($isi) : '',
            array_merge(array_fill_keys(['cari', 'kelas', 'sekolah', 'kecamatan', 'cell', 'minat', 'status'], ''), $request->only(['cari', 'kelas', 'sekolah', 'kecamatan', 'cell', 'minat', 'status'])));

        $jemaat = Member::withMax('attendances', 'attendance_date')->orderBy('name')
            ->when($saring['status'] === 'nonaktif', fn ($q) => $q->whereNotNull('inactive_at'), fn ($q) => $q->aktif())
            ->when($saring['cari'] !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$saring['cari']}%")->orWhere('nickname', 'like', "%{$saring['cari']}%")))
            ->when(isset(FormJemaat::KELAS[$saring['kelas']]), fn ($q) => $q->kelas((int) $saring['kelas']))
            ->when($saring['sekolah'] !== '', fn ($q) => $q->where('school', $saring['sekolah']))
            ->when($saring['kecamatan'] !== '', fn ($q) => $q->where('district', $saring['kecamatan']))
            ->when($saring['cell'] === 'belum', fn ($q) => $q->where(fn ($q) => $q->whereNull('fire_cell')->orWhere('fire_cell', '')))
            ->when(! in_array($saring['cell'], ['', 'belum'], true), fn ($q) => $q->where('fire_cell', $saring['cell']))
            ->when(isset(FormJemaat::MINAT[$saring['minat']]), fn ($q) => $q->where('interests', 'like', "%\"{$saring['minat']}\"%"))
            ->get();

        return [$saring, $saring['status'] === 'kurang' ? $jemaat->filter(fn ($m) => $m->kurang())->values() : $jemaat];
    }

    /** 11 kolom pertama mengikuti urutan "Masukkan dari Excel", jadi berkasnya bisa dimasukkan lagi. */
    private function barisJemaat($jemaat): iterable
    {
        yield ['Nama Lengkap', 'WhatsApp', 'Tanggal lahir', 'Alamat', 'Fire Cell', 'Hobi', 'Instagram', 'Email', 'Nama orang tua', 'WhatsApp orang tua', 'Sekolah',
            'Panggilan', 'Kecamatan', 'Kelas', 'Minat pelayanan', 'Status', 'Terakhir datang', 'Mendaftar'];
        foreach ($jemaat as $m) {
            yield [$m->name, $m->phone_number, $m->tanggal_lahir?->format('Y-m-d'), $m->address, $m->fire_cell, $m->hobby, $m->instagram, $m->email, $m->parent_name, $m->parent_phone, $m->school,
                $m->nickname, $m->district, $m->nama_kelas, $m->nama_minat, $m->inactive_at ? 'Tidak aktif' : 'Aktif', substr((string) $m->attendances_max_attendance_date, 0, 10), $m->created_at?->format('Y-m-d')];
        }
    }

    public function hapus($id)
    {
        $member = Member::findOrFail($id);
        ActivityLog::catat('HAPUS JEMAAT', 'menghapus data jemaat bernama: ' . $member->name);
        $member->delete();

        return redirect()->route('admin.jemaat')->with('success', "Data {$member->name} sudah dihapus.");
    }

    /** Saklar form Gabung di website. */
    public function ubahForm()
    {
        $buka = ! $this->formBuka();
        file_put_contents(storage_path('app/form_status.txt'), $buka ? '1' : '0');

        return back()->with('success', $buka ? 'Form Gabung di website sekarang dibuka.' : 'Form Gabung di website sekarang ditutup.');
    }

    /** Kolom: nama, WhatsApp, tanggal lahir, alamat, Fire Cell, hobi, Instagram, email, orang tua, WhatsApp orang tua, sekolah. */
    public function import(Request $request)
    {
        $request->validate(['csv_file' => 'required|file|mimes:csv,txt'], ['csv_file.*' => 'Pilih file CSV dulu.']);

        $berkas = fopen($request->file('csv_file')->getRealPath(), 'r');
        $kepala = (string) fgets($berkas);
        // Excel berbahasa Indonesia memisahkan kolom dengan titik koma
        $pemisah = substr_count($kepala, ';') > substr_count($kepala, ',') ? ';' : ',';
        $jumlah = 0;
        $tanpaTanggal = 0;

        while (($baris = fgetcsv($berkas, 0, $pemisah, '"', '')) !== false) {
            $baris = array_map(fn ($v) => trim((string) $v), array_pad($baris, 11, ''));
            [$nama, $wa, $lahir, $alamat, $cell, $hobi, $ig, $email, $ortu, $waOrtu, $sekolah] = $baris;
            if ($nama === '' || $nama === 'Nama Lengkap') continue;

            $waktu = $lahir !== '' ? strtotime(str_replace('/', '-', $lahir)) : false;
            if (! $waktu) $tanpaTanggal++;

            // Kolom yang kosong di file tidak menimpa data yang sudah ada
            $isi = array_filter([
                'phone_number' => $wa, 'birth_date' => $waktu ? date('Y-m-d', $waktu) : '', 'address' => $alamat,
                'fire_cell' => $cell, 'hobby' => $hobi, 'instagram' => $ig, 'email' => $email,
                'parent_name' => $ortu, 'parent_phone' => $waOrtu, 'school' => $sekolah,
            ], fn ($v) => $v !== '');
            if ($cell !== '') $isi['is_joined'] = true;

            $member = Member::firstOrNew(['name' => $nama], ['phone_number' => '-', 'birth_date' => Member::TANGGAL_KOSONG, 'is_joined' => false]);
            $member->fill($isi)->save();
            $jumlah++;
        }
        fclose($berkas);
        ActivityLog::catat('IMPORT JEMAAT', "memasukkan {$jumlah} data jemaat dari file");

        return back()->with('success', "{$jumlah} data jemaat masuk." . ($tanpaTanggal ? " {$tanpaTanggal} baris tanpa tanggal lahir yang benar." : ''));
    }

    private function formBuka(): bool
    {
        $berkas = storage_path('app/form_status.txt');

        return ! file_exists($berkas) || trim(file_get_contents($berkas)) === '1';
    }

    private function tanggal(mixed $isi): ?string
    {
        return is_string($isi) && preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $isi, $t) && checkdate($t[2], $t[3], $t[1]) ? $isi : null;
    }

    private function indo(string $tanggal): string
    {
        return Carbon::parse($tanggal)->locale('id')->translatedFormat('j F Y');
    }
}
