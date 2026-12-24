<?php

namespace App\Http\Controllers;

use App\Models\Kunjungan;
use App\Models\Visitor;
use Illuminate\Http\Request;

class StatistikController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(in_array(auth()->user()->role, ['super_admin', 'div_sosmed'], true), 403);
        Kunjungan::ensureTableExists();
        Visitor::ensureTableExists();

        $lama = $request->query('hari') === '30' ? 30 : 7;
        $awal = now('Asia/Jakarta')->startOfDay()->subDays($lama - 1);
        $data = Kunjungan::where('day', '>=', $awal->toDateString())->get();

        $jumlah = fn (string $kolom, string $isi) => $data->groupBy($kolom)->map->sum($isi)->filter()->sortDesc();

        return view('admin.statistik', [
            'lama' => $lama,
            'kunjungan' => $data->sum('visits'),
            'dibuka' => $data->sum('views'),
            'tamu' => Visitor::where('created_at', '>=', $awal->copy()->setTimezone(config('app.timezone')))->count(),
            'asal' => $jumlah('source', 'visits'),
            'halaman' => $jumlah('path', 'views')->mapWithKeys(fn ($n, $p) => [(Kunjungan::HALAMAN[$p] ?? $p) => $n]),
            'harian' => collect(range($lama - 1, 0))->mapWithKeys(function ($mundur) use ($data) {
                $hari = now('Asia/Jakarta')->subDays($mundur);

                return [$hari->locale('id')->translatedFormat('l, j M') => $data->filter(fn ($d) => str_starts_with($d->day, $hari->toDateString()))->sum('visits')];
            })->reverse(),
        ]);
    }
}
