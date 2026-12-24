<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\PrayerRequest;
use App\Support\Csv;
use Illuminate\Http\Request;

/** Ruang tim doa. Pokok doa dari website disimpan lewat AdminController::storePrayerPublic. */
class DoaController extends Controller
{
    public const STATUS = ['menunggu' => 'Belum didoakan', 'didoakan' => 'Sedang didoakan', 'terjawab' => 'Sudah terjawab'];

    public function index(Request $request)
    {
        $pilih = $request->query('status');
        $pilih = is_string($pilih) && isset(self::STATUS[$pilih]) ? $pilih : 'menunggu';

        return view('admin.doa', [
            'pilih' => $pilih,
            'jumlah' => $this->saring($request)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
            // Yang belum didoakan: paling lama menunggu di atas
            'doa' => $this->saring($request)->where('status', $pilih)->orderBy('created_at', $pilih === 'menunggu' ? 'asc' : 'desc')->get(),
            'rentang' => array_filter($request->only('start_date', 'end_date')),
        ]);
    }

    public function status(int $id, string $status)
    {
        $doa = PrayerRequest::findOrFail($id);
        $doa->status = $status;
        $doa->save();

        return back()->with('success', 'Dipindah ke "' . self::STATUS[$status] . '".');
    }

    public function unduh(Request $request)
    {
        return Csv::unduh('Data_Doa_DOT_' . date('d-m-Y') . '.csv', [
            ['Tanggal Masuk', 'Nama Jemaat', 'Pokok Doa', 'Status'],
            ...$this->saring($request)->latest()->get()->map(fn ($d) => [$d->created_at?->format('d/m/Y H:i'), $d->name ?? 'Anonim', $d->topic, self::STATUS[$d->status] ?? $d->status]),
        ]);
    }

    public function hapusSemua()
    {
        $jumlah = PrayerRequest::count();
        PrayerRequest::query()->delete();
        ActivityLog::catat('HAPUS POKOK DOA', "menghapus semua pokok doa ({$jumlah})");

        return redirect('/admin/prayer')->with('success', "{$jumlah} pokok doa sudah dihapus.");
    }

    private function saring(Request $request)
    {
        $tanggal = $request->validate(['start_date' => 'nullable|date', 'end_date' => 'nullable|date'], ['date' => 'Tanggalnya belum benar.']);

        return PrayerRequest::query()
            ->when($tanggal['start_date'] ?? null, fn ($q, $t) => $q->whereDate('created_at', '>=', $t))
            ->when($tanggal['end_date'] ?? null, fn ($q, $t) => $q->whereDate('created_at', '<=', $t));
    }
}
