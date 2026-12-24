<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Visitor;
use App\Support\Kalender;
use Illuminate\Http\Request;

class VisitorController extends Controller
{
    /** Yang boleh membuka daftar tamu. */
    private const PENYAMBUT = ['super_admin', 'volunteer', 'div_pastoral', 'div_cell'];

    public function create(Request $request)
    {
        return view('datang', ['minggu' => Kalender::mingguIni(), 'pengajak' => self::namaPengajak($request->query('ajak'))]);
    }

    /** Halaman pembuat undangan. */
    public function ajak(Request $request)
    {
        return view('ajak', ['nama' => self::namaPengajak($request->query('nama'))]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => ['bail', 'required', 'string', function ($attribute, $isi, $gagal) {
                if (! preg_match('/^628\d{7,12}$/', self::nomorWa($isi))) $gagal('Nomornya belum pas. Contoh: 081234567890.');
            }],
            'birth_year' => 'required|integer|between:' . (now()->year - 60) . ',' . (now()->year - 5),
            'consent' => 'accepted',
        ], [
            'name.required' => 'Isi namamu dulu ya.',
            'name.max' => 'Namanya kepanjangan, cukup nama panggilan.',
            'phone.required' => 'Isi nomor WhatsApp-mu dulu ya.',
            'phone.string' => 'Nomornya belum pas. Contoh: 081234567890.',
            'birth_year.*' => 'Tulis tahun lahirmu 4 angka. Contoh: 2011.',
            'consent.accepted' => 'Centang persetujuannya dulu ya.',
        ]);

        Visitor::ensureTableExists();
        $minggu = Kalender::mingguIni();

        // Mengisi dua kali tidak membuat dua tamu
        Visitor::updateOrCreate(
            ['phone' => self::nomorWa($data['phone']), 'name' => $data['name'], 'visit_date' => $minggu->toDateString()],
            ['birth_year' => $data['birth_year'], 'consent_at' => now()]
                + array_filter(['invited_by' => self::namaPengajak($request->input('ajak'))]),
        );

        return redirect()->route('datang')->with('tamu', $data['name']);
    }

    public function index()
    {
        $this->khususPenyambut();
        Visitor::ensureTableExists();

        $minggu = Kalender::mingguIni();
        $tamu = Visitor::orderByDesc('visit_date')->orderBy('name')->get();
        [$berikutnya, $lalu] = $tamu->partition(fn ($t) => $t->visit_date->toDateString() >= $minggu->toDateString());

        return view('admin.tamu', [
            'minggu' => $minggu,
            'berikutnya' => $berikutnya,
            'lalu' => $lalu->groupBy(fn ($t) => $t->visit_date->toDateString()),
            'pengajak' => $tamu->whereNotNull('invited_by')->groupBy(fn ($t) => mb_strtolower($t->invited_by))
                ->map(fn ($g) => ['nama' => $g->first()->invited_by, 'jumlah' => $g->count(), 'datang' => $g->whereNotNull('arrived_at')->count()])
                ->sortByDesc('jumlah')->take(10),
            'fireCells' => require resource_path('data/firecell.php'),
        ]);
    }

    public function toggle(Visitor $visitor)
    {
        $this->khususPenyambut();
        $visitor->update(['arrived_at' => $visitor->arrived_at ? null : now()]);

        return back();
    }

    public function destroy(Visitor $visitor)
    {
        abort_unless(in_array(auth()->user()->role, ['super_admin', 'div_pastoral'], true), 403);
        $visitor->delete();

        ActivityLog::create([
            'user_name' => auth()->user()->name,
            'role' => auth()->user()->role,
            'action' => 'HAPUS TAMU',
            'description' => auth()->user()->name . ' menghapus data tamu bernama: ' . $visitor->name,
        ]);

        return back()->with('success', "Data {$visitor->name} sudah dihapus.");
    }

    /** 0812..., 62812..., dan +62 812-... menjadi satu bentuk: 62812... */
    private static function nomorWa(string $nomor): string
    {
        return '62' . preg_replace('/^(62|0)/', '', preg_replace('/\D/', '', $nomor));
    }

    /** Nama dari link undangan. Siapa pun bisa mengubah link, jadi hanya huruf yang diterima. */
    private static function namaPengajak(mixed $nama): ?string
    {
        $nama = is_string($nama) ? trim($nama) : '';

        return preg_match("/^\p{L}[\p{L}\p{M} .'-]{0,29}$/u", $nama) ? $nama : null;
    }

    private function khususPenyambut(): void
    {
        abort_unless(in_array(auth()->user()->role, self::PENYAMBUT, true), 403);
    }
}
