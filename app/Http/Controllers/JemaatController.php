<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Ruang pastoral: absen, siapa yang perlu disapa, rekap, dan data jemaat. */
class JemaatController extends Controller
{
    public function absen(Request $request)
    {
        $tanggal = $this->tanggal($request->query('tanggal')) ?? now()->toDateString();

        return view('admin.jemaat.absen', [
            'tanggal' => $tanggal,
            'jemaat' => Member::orderBy('name')->get(['id', 'name', 'fire_cell']),
            'hadir' => Attendance::whereDate('attendance_date', $tanggal)->pluck('member_id')->flip(),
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
        $jemaat = Member::withMax('attendances', 'attendance_date')->orderBy('name')->get();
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
        $cari = is_string($request->query('cari')) ? trim($request->query('cari')) : '';

        return view('admin.jemaat.data', [
            'cari' => $cari,
            'jemaat' => Member::withMax('attendances', 'attendance_date')->when($cari !== '', fn ($q) => $q->where('name', 'like', "%{$cari}%"))
                ->orderBy('name')->paginate(50)->withQueryString(),
            'formBuka' => $this->formBuka(),
        ]);
    }

    public function hapus($id)
    {
        $member = Member::findOrFail($id);
        ActivityLog::catat('HAPUS JEMAAT', 'menghapus data jemaat bernama: ' . $member->name);
        $member->delete();

        return back()->with('success', "Data {$member->name} sudah dihapus.");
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
