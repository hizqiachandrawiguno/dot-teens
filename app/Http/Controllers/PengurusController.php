<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CellSchedule;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Kunjungan;
use App\Models\Member;
use App\Models\User;
use App\Models\Visitor;
use App\Support\FormJemaat;
use App\Support\Kalender;
use App\Support\MenuPengurus;
use App\Support\Unggah;
use Illuminate\Http\Request;

/** Halaman dashboard pengurus. Penyimpanan datanya tetap di AdminController. */
class PengurusController extends Controller
{
    public function beranda()
    {
        $user = auth()->user();
        $tempat = [
            'volunteer' => '/scanner',
            'div_pastoral' => '/admin/pastoral',
            'div_prayer' => '/admin/prayer',
            'bendahara' => '/admin/kas',
        ];
        if (isset($tempat[$user->role])) return redirect($tempat[$user->role]);

        $super = $user->role === 'super_admin';
        $hari = (int) now(Kalender::ZONA)->startOfDay()->diffInDays(Kalender::mingguIni()->startOfDay());

        return view('admin.dashboard', [
            'user' => $user,
            'sapaan' => match ($hari) {
                0 => 'hari ini kita kumpul!',
                1 => 'besok kita kumpul',
                default => "Minggu tinggal {$hari} hari lagi",
            },
            'tugas' => $this->tugas($user),
            'acara' => Event::where('event_date', '>=', now()->toDateString())->orderBy('event_date')->take(4)->get(),
            'angka' => $super || $user->role === 'div_sosmed' ? $this->angka() : null,
            'aktivitas' => $super ? $this->log()->take(5)->get() : null,
        ]);
    }

    private function tugas(User $user): array
    {
        $boleh = fn (string ...$peran) => $user->role === 'super_admin' || in_array($user->role, $peran, true);
        $tugas = [];

        if ($boleh('div_cell') && ($tamu = MenuPengurus::tamuMingguIni())->isNotEmpty()) {
            $diajak = $tamu->whereNotNull('invited_by')->count();
            $tugas[] = [$tamu->count(), 'Tamu mau datang Minggu ini', $diajak ? "{$diajak} di antaranya diajak teman" : 'Sambut mereka di pintu', '/admin/tamu', 'Lihat'];
        }
        if ($boleh('div_cell') && ($anggota = MenuPengurus::anggotaBelumDiajak())->isNotEmpty()) {
            $lama = (int) $anggota->first()->created_at?->diffInDays(now());
            $tugas[] = [$anggota->count(), 'Anggota baru belum diajak ke Fire Cell', $lama ? "Paling lama menunggu {$lama} hari" : 'Baru mendaftar hari ini', '/admin/anggota', 'Ajak'];
        }
        if ($boleh() && ($akun = User::where('status', 'pending')->get())->isNotEmpty()) {
            $tugas[] = [$akun->count(), 'Pengurus minta dibukakan akun', $akun->pluck('role')->unique()->map(fn ($r) => MenuPengurus::PERAN[$r] ?? $r)->join(', ', ' dan '), '/admin/pengurus', 'Periksa'];
        }
        if ($boleh() && ($doa = MenuPengurus::menunggu('doa'))) {
            $tugas[] = [$doa, 'Pokok doa belum didoakan', 'Dari halaman depan website', '/admin/prayer', 'Buka'];
        }

        return $tugas;
    }

    private function angka(): array
    {
        Kunjungan::ensureTableExists();
        Visitor::ensureTableExists();
        $kunjungan = Kunjungan::where('day', '>=', now(Kalender::ZONA)->subDays(6)->toDateString())->get();

        return [
            'Kunjungan website' => $kunjungan->sum('visits'),
            'Paling banyak dari' => $kunjungan->groupBy('source')->map->sum('visits')->filter()->sortDesc()->keys()->first() ?? 'belum ada data',
            'Mengisi "Pertama kali?"' => Visitor::where('created_at', '>=', now()->subDays(6)->startOfDay())->count(),
            'Anggota terdaftar' => Member::count(),
        ];
    }

    public function anggota(Request $request)
    {
        Member::pastikanKolom();
        $semua = Member::aktif()->oldest()->get();
        $daftar = [
            'belum' => $semua->where('is_joined', false)->where('is_invited', false),
            'sudah' => $semua->where('is_joined', false)->where('is_invited', true),
            'masuk' => $semua->where('is_joined', true)->sortBy('name'),
        ];
        $pilih = $request->query('status');
        $pilih = is_string($pilih) && isset($daftar[$pilih]) ? $pilih : 'belum';

        return view('admin.anggota', ['daftar' => $daftar, 'pilih' => $pilih, 'anggota' => $daftar[$pilih]]);
    }

    public function pilihCell(Request $request, Member $member)
    {
        $cell = $request->validate(['fire_cell' => 'required|in:' . implode(',', FormJemaat::fireCell())], ['fire_cell.*' => 'Pilih Fire Cell-nya dulu.'])['fire_cell'];
        Member::pastikanKolom();
        $member->update(['fire_cell' => $cell, 'is_joined' => true, 'fire_cell_ragu' => false]);
        ActivityLog::catat('PILIH FIRE CELL', "memasukkan {$member->name} ke {$cell}");

        return back()->with('success', "{$member->name} sudah masuk {$cell}.");
    }

    /** Daftar jadwal, sekaligus halaman ubah jadwal kalau $id diisi. */
    public function jadwal(?int $id = null)
    {
        [$nanti, $lewat] = CellSchedule::orderBy('meeting_date')->orderBy('meeting_time')->get()
            ->partition(fn ($j) => substr($j->meeting_date, 0, 10) >= now()->toDateString());

        return view('admin.jadwal-cell', [
            'ubah' => $id ? CellSchedule::findOrFail($id) : null,
            'nanti' => $nanti,
            'lewat' => $lewat->reverse(),
            'fireCells' => require resource_path('data/firecell.php'),
        ]);
    }

    public function foto()
    {
        return view('admin.foto', [
            'galleries' => Gallery::latest()->get(),
            'bingkai' => file_exists($berkas = public_path('uploads/twibbon/active_frame.png'))
                ? asset('uploads/twibbon/active_frame.png') . '?v=' . filemtime($berkas) : null,
            'batasMb' => Unggah::batasMb(),
        ]);
    }

    public function akun()
    {
        $urutan = array_keys(MenuPengurus::PERAN);

        return view('admin.pengurus', [
            'menunggu' => User::where('status', 'pending')->oldest()->get(),
            'pengurus' => User::where('status', '!=', 'pending')->orderBy('name')->get()->groupBy('role')
                ->sortBy(fn ($g, $peran) => ($i = array_search($peran, $urutan, true)) === false ? 99 : $i),
        ]);
    }

    public function aktivitas(Request $request)
    {
        $cari = is_string($request->query('cari')) ? trim($request->query('cari')) : '';
        $log = $this->log();
        if ($cari !== '') {
            $log->where(fn ($q) => $q->where('user_name', 'like', "%{$cari}%")->orWhere('action', 'like', "%{$cari}%")->orWhere('description', 'like', "%{$cari}%"));
        }

        return view('admin.aktivitas', ['cari' => $cari, 'log' => $log->take(100)->get()]);
    }

    private function log()
    {
        ActivityLog::ensureTableExists();

        return ActivityLog::latest()->latest('id');
    }
}
