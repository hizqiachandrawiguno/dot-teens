<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Member;
use App\Support\FormJemaat;
use App\Support\Hadir;
use App\Support\Wa;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Absen lewat QR di pintu. Pertama kali: isi data dulu. Minggu berikutnya: satu tombol.
 * HP dikenali lewat cookie berisi kode acak. Halaman ini tidak pernah menampilkan alamat, nomor, atau data orang tua.
 */
class HadirController extends Controller
{
    private const KUE = 'hadir_hp';

    public function __construct()
    {
        Member::pastikanKolom();
    }

    public function scan(Request $request, ?string $kode = null)
    {
        $keadaan = $kode === null ? 'tanpa' : Hadir::cek($kode);
        if ($keadaan !== 'buka') return view('hadir.tutup', ['keadaan' => $keadaan, 'hari' => Hadir::hari()]);

        return view('hadir.scan', ['kode' => $kode, 'orang' => $this->diingat($request)]);
    }

    public function form(Request $request, string $kode)
    {
        if (Hadir::cek($kode, true) !== 'buka') return redirect()->route('hadir', $kode);
        $lama = $request->has('lengkapi') ? $this->yangBoleh($request, $request->query('lengkapi')) : null;
        if ($request->has('lengkapi') && ! $lama) return redirect()->route('hadir', $kode);

        // no-store: tombol kembali tidak memunculkan lagi isian anak sebelumnya di HP pinjaman
        return response()->view('hadir.form', ['kode' => $kode, 'lama' => $lama, 'hanya' => $lama?->kurang(), 'pinjam' => $request->boolean('pinjam')])->header('Cache-Control', 'no-store, private');
    }

    public function simpan(Request $request, string $kode)
    {
        if (Hadir::cek($kode, true) !== 'buka') return redirect()->route('hadir', $kode);

        if ($request->has('lengkapi')) {
            $lama = $this->yangBoleh($request, $request->input('lengkapi'));
            if (! $lama) return $this->baruSaja($request, $kode, $request->input('lengkapi'));

            return $this->hadir($request, $kode, FormJemaat::simpan(FormJemaat::periksa($request, $lama, $lama->kurang()), $lama));
        }

        $data = FormJemaat::periksa($request);

        // Dikunci per nomor, supaya kiriman ganda tidak membuat dua orang
        return FormJemaat::bergiliran($data['phone_number'], function () use ($request, $kode, $data) {
            $kembar = FormJemaat::kembar($data);
            if ($kembar && FormJemaat::namaSama($kembar, $data)) {
                // Nama, tanggal lahir, dan nomor cocok: ini orangnya. Yang masih kosong dilengkapi, lalu diabsen
                if (FormJemaat::nomorSama($kembar, $data['phone_number'])) return $this->hadirAtauLengkapi($request, $kode, FormJemaat::lengkapi($kembar, $data));

                return redirect()->route('hadir.cari', array_filter(['kode' => $kode, 'pinjam' => $request->boolean('pinjam') ? 1 : null]))->with('error', 'Kamu sudah pernah mengisi data. Masukkan nomor WhatsApp yang dulu. Kalau nomornya sudah ganti, minta bantuan kakak di pintu.');
            }
            if ($kembar && ! $request->boolean('saudara')) {
                if ($tunggu = $this->kebanyakan($request, $data['phone_number'])) return back()->withInput()->with('error', $tunggu);

                return back()->withInput()->withErrors(['saudara' => "Nomor dan tanggal lahir ini sudah dipakai {$kembar->panggilan}. Kalau kamu {$kembar->panggilan}, pilih \"Sudah pernah isi data\"."]);
            }

            return $this->hadir($request, $kode, FormJemaat::simpan($data));
        });
    }

    public function cari(Request $request, string $kode)
    {
        if (Hadir::cek($kode, true) !== 'buka') return redirect()->route('hadir', $kode);

        return view('hadir.cari', ['kode' => $kode, 'ketemu' => null, 'pinjam' => $request->boolean('pinjam')]);
    }

    public function cocokkan(Request $request, string $kode)
    {
        if (Hadir::cek($kode, true) !== 'buka') return redirect()->route('hadir', $kode);
        $isi = $request->validate(['phone_number' => 'required|string|max:30', 'birth_date' => 'required|date_format:Y-m-d'], ['*' => 'Isi nomor WhatsApp dan tanggal lahirmu.']);
        if ($tunggu = $this->kebanyakan($request, $isi['phone_number'])) return back()->withInput()->with('error', $tunggu);

        $ketemu = FormJemaat::cari($isi['phone_number'], $isi['birth_date']);
        if ($ketemu->isEmpty()) return back()->withInput()->with('error', 'Belum ketemu. Cek lagi nomor dan tanggal lahirnya, atau minta bantuan kakak di pintu.');
        $request->session()->put('hadir_boleh', $ketemu->pluck('id')->all());

        return view('hadir.cari', ['kode' => $kode, 'ketemu' => $ketemu, 'pinjam' => $request->boolean('pinjam')]);
    }

    public function saya(Request $request, string $kode)
    {
        $member = $this->yangBoleh($request, $request->input('id'));
        if (Hadir::cek($kode, true) !== 'buka') return redirect()->route('hadir', $kode);
        if (! $member) return $this->baruSaja($request, $kode, $request->input('id'));

        return $this->hadirAtauLengkapi($request, $kode, $member);
    }

    public function sudah(Request $request, string $kode)
    {
        $absen = Attendance::with('member')->whereDate('attendance_date', now()->toDateString())->where('member_id', $request->session()->get('hadir_id'))->first();
        if (! $absen) return redirect()->route('hadir', $kode);

        return view('hadir.sudah', ['kode' => $kode, 'absen' => $absen, 'pinjam' => $request->session()->get('hadir_pinjam')]);
    }

    private function hadirAtauLengkapi(Request $request, string $kode, Member $member)
    {
        if (! $member->kurang()) return $this->hadir($request, $kode, $member);
        $request->session()->put('hadir_boleh', [$member->id]);

        return redirect()->route('hadir.isi', array_filter(['kode' => $kode, 'lengkapi' => $member->id, 'pinjam' => $request->boolean('pinjam') ? 1 : null]));
    }

    private function hadir(Request $request, string $kode, Member $member)
    {
        Attendance::catat($member, now()->toDateString());
        FormJemaat::tamuDatang($member);
        $pinjam = $request->boolean('pinjam');
        $request->session()->forget('hadir_boleh');
        $request->session()->put(['hadir_id' => $member->id, 'hadir_pinjam' => $pinjam]);
        $jawab = redirect()->route('hadir.sudah', $kode);

        return $pinjam ? $jawab : $jawab->withCookie($this->ingat($request, $member));
    }

    /** Tombol ditekan dua kali di HP pinjaman: kiriman kedua tetap menuju layar hijau. */
    private function baruSaja(Request $request, string $kode, mixed $id)
    {
        // Halaman hijau sendiri memeriksa apakah dia memang sudah absen hari ini
        return redirect()->route(is_numeric($id) && (int) $id === $request->session()->get('hadir_id') ? 'hadir.sudah' : 'hadir', $kode);
    }

    /** Orang yang HP ini boleh absenkan: yang diingat cookie, atau yang baru dicocokkan. */
    private function yangBoleh(Request $request, mixed $id): ?Member
    {
        if (! is_numeric($id)) return null;
        $boleh = in_array((int) $id, $request->session()->get('hadir_boleh', []), true) || $this->diingat($request)->contains('id', (int) $id);

        return $boleh ? Member::find((int) $id) : null;
    }

    private function diingat(Request $request): Collection
    {
        $kode = $this->kodeHp($request);

        return $kode ? Member::whereIn('device_token', $kode)->orderBy('id')->get() : collect();
    }

    private function kodeHp(Request $request): array
    {
        $kue = $request->cookie(self::KUE);

        return array_filter((array) (is_string($kue) ? json_decode($kue, true) : []), 'is_string');
    }

    /** Paling banyak 5 orang per HP, untuk kakak dan adik yang memakai HP yang sama. */
    private function ingat(Request $request, Member $member)
    {
        if (! $member->device_token) $member->forceFill(['device_token' => Str::random(40)])->save();
        $kode = array_slice(array_values(array_unique([$member->device_token, ...$this->kodeHp($request)])), 0, 5);

        return cookie(self::KUE, json_encode($kode), 60 * 24 * 365);
    }

    /** Dibatasi per nomor. Batas per alamat IP longgar, karena satu gereja memakai WiFi yang sama. */
    private function kebanyakan(Request $request, string $nomor): ?string
    {
        foreach (['hadir-nomor:' . Wa::nomor($nomor) => 5, 'hadir-ip:' . $request->ip() => 200] as $kunci => $batas) {
            if (RateLimiter::tooManyAttempts($kunci, $batas)) return 'Terlalu banyak dicoba. Tunggu satu menit, atau minta bantuan kakak di pintu.';
            RateLimiter::hit($kunci);
        }

        return null;
    }
}
