<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Member;
use App\Support\Hadir;
use App\Support\Kalender;
use Illuminate\Http\Request;

/** Meja usher: QR absen dan daftar yang sudah datang. */
class PintuController extends Controller
{
    public function index()
    {
        Member::pastikanKolom();
        $orang = Member::aktif()->withCount('attendances')->orderBy('name')->get();
        $hadir = Attendance::whereDate('attendance_date', now()->toDateString())->latest()->get()->keyBy('member_id');

        return view('admin.pintu.index', [
            'minggu' => $this->minggu(), 'orang' => $orang, 'hadir' => $hadir,
            'datang' => $orang->whereIn('id', $hadir->keys())->sortByDesc(fn ($m) => $hadir[$m->id]->created_at),
            'kode' => Hadir::kode(), 'hari' => Hadir::hari(),
        ]);
    }

    public function catat(Request $request, Member $member)
    {
        if (! $this->minggu()) return back()->with('error', 'Absen di pintu hanya untuk hari Minggu. Untuk hari lain, minta Divisi Pastoral lewat halaman Absen.');
        $tanggal = now()->toDateString();

        if ($request->boolean('hadir')) {
            Attendance::catat($member, $tanggal);

            return back()->with('success', "{$member->name} sudah dicatat hadir.");
        }
        if ($member->attendances()->whereDate('attendance_date', $tanggal)->delete()) ActivityLog::catat('BATAL HADIR', "membatalkan kehadiran {$member->name} tanggal {$tanggal}");

        return back()->with('success', "Kehadiran {$member->name} dibatalkan.");
    }

    private function minggu(): bool
    {
        return now(Kalender::ZONA)->isSunday();
    }

    public function qr()
    {
        return view('admin.pintu.qr', ['alamat' => route('hadir', Hadir::kode())]);
    }

    public function gantiQr()
    {
        if (! Hadir::gantiKode()) return back()->with('error', 'QR belum terganti karena server tidak bisa menyimpan. Coba lagi.');
        ActivityLog::catat('GANTI QR ABSEN', 'mengganti QR absen. Cetakan lama tidak berlaku lagi');

        return back()->with('success', 'QR sudah diganti. Cetak yang baru dan lepas cetakan lama.');
    }
}
