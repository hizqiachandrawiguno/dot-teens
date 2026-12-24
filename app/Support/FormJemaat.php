<?php

namespace App\Support;

use App\Models\Member;
use App\Models\Visitor;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Satu aturan isian untuk absen QR, form Gabung, form Fire Cell, dan ubah data oleh pengurus. */
class FormJemaat
{
    public const KELAS = [7 => 'Kelas 7', 8 => 'Kelas 8', 9 => 'Kelas 9', 10 => 'Kelas 10', 11 => 'Kelas 11', 12 => 'Kelas 12', 13 => 'Sudah lulus SMA'];

    public const MINAT = [
        'musik' => 'Musik dan pujian', 'sosmed' => 'Sosmed dan multimedia', 'usher' => 'Usher dan penyambutan',
        'doa' => 'Tim doa', 'acara' => 'Acara', 'cell' => 'Fire Cell', 'belum' => 'Belum tahu',
    ];

    public const KECAMATAN = [
        'Beji', 'Bojongsari', 'Cilodong', 'Cimanggis', 'Cinere', 'Cipayung', 'Limo', 'Pancoran Mas', 'Sawangan', 'Sukmajaya', 'Tapos', 'Kecamatan lain',
    ];

    /** Pembagian tiga langkah di layar. */
    public const LANGKAH = [
        ['name', 'nickname', 'birth_date', 'phone_number', 'instagram'],
        ['address', 'district', 'grade', 'school'],
        ['fire_cell', 'interests', 'parent_name', 'parent_phone', 'consent'],
    ];

    public static function fireCell(): array
    {
        return array_column(require resource_path('data/firecell.php'), 'nama');
    }

    /**
     * Periksa isian, lalu kembalikan data yang siap disimpan.
     * $lama + $hanya = melengkapi isian yang kosong saja.
     * $longgar = diisi pengurus: hanya nama yang wajib, karena yang lain mungkin belum diketahui.
     */
    public static function periksa(Request $request, ?Member $lama = null, ?array $hanya = null, bool $longgar = false): array
    {
        $nomor = function ($nama, $isi, $gagal) {
            if (! is_string($isi) || ! preg_match('/^628\d{7,12}$/', Wa::nomor($isi))) $gagal('Nomor WhatsApp-nya belum pas. Contoh: 081234567890.');
        };
        $aturan = [
            'name' => 'required|string|max:100',
            'nickname' => 'required|string|max:30',
            'phone_number' => ['bail', 'required', $nomor],
            'birth_date' => 'required|date_format:Y-m-d|before:-5 years|after:-80 years',
            'instagram' => 'nullable|string|max:60',
            'address' => 'required|string|max:500',
            'district' => 'required|in:' . implode(',', self::KECAMATAN),
            'grade' => 'required|in:' . implode(',', array_keys(self::KELAS)),
            'school' => 'nullable|required_unless:grade,13|string|max:100',
            'fire_cell' => 'required|in:belum,tidak-tahu,' . implode(',', self::fireCell()),
            'interests' => 'required|array|min:1',
            'interests.*' => 'in:' . implode(',', array_keys(self::MINAT)),
            'parent_name' => 'required|string|max:100',
            'parent_phone' => ['bail', 'required', $nomor, function ($nama, $isi, $gagal) use ($request, $lama) {
                $anak = $request->input('phone_number', $lama?->phone_number);
                if (is_string($anak) && Wa::nomor($anak) === Wa::nomor($isi)) $gagal('Nomor orang tua tidak boleh sama dengan nomormu.');
            }],
            'consent' => 'accepted',
        ];
        if ($hanya !== null) $aturan = array_filter($aturan, fn ($nama) => in_array(explode('.', $nama)[0], $hanya, true), ARRAY_FILTER_USE_KEY);

        if ($longgar) {
            unset($aturan['consent']);
            foreach ($aturan as $nama => $a) {
                if (in_array($nama, ['name', 'interests.*'], true)) continue;
                $aturan[$nama] = array_map(fn ($r) => is_string($r) && str_starts_with($r, 'required') ? 'nullable' : $r, is_array($a) ? $a : explode('|', $a));
            }
        }

        $isi = Validator::make($request->all(), $aturan, [
            'name.*' => 'Isi nama lengkapmu.',
            'nickname.*' => 'Isi nama panggilanmu, paling panjang 30 huruf.',
            'phone_number.required' => 'Isi nomor WhatsApp-mu.',
            'birth_date.*' => 'Tanggal lahirnya belum benar.',
            'address.*' => 'Isi alamat rumahmu.',
            'district.*' => 'Pilih kecamatanmu.',
            'grade.*' => 'Pilih kelasmu.',
            'school.*' => 'Isi nama sekolahmu.',
            'fire_cell.*' => 'Pilih Fire Cell-mu, atau pilih "Belum punya".',
            'interests.*' => 'Pilih minat pelayananmu, minimal satu. Boleh "Belum tahu".',
            'parent_name.*' => 'Isi nama orang tua atau walimu.',
            'parent_phone.required' => 'Isi nomor WhatsApp orang tua atau walimu. Lihat di kontak HP kamu.',
            'consent.*' => 'Centang persetujuan Kebijakan Privasi dulu ya.',
        ])->validate();

        $data = self::rapikan($isi);
        if (! $longgar) return $data;

        // Fire Cell yang tidak dipilih tidak menghapus yang sudah tercatat
        if (empty($isi['fire_cell'])) unset($data['fire_cell']);

        return ['interests' => $data['interests'] ?? [], 'phone_number' => $data['phone_number'] ?? '-', 'birth_date' => $data['birth_date'] ?? Member::TANGGAL_KOSONG] + $data;
    }

    private static function rapikan(array $isi): array
    {
        $data = array_map(fn ($v) => is_string($v) ? trim(preg_replace('/\s+/u', ' ', $v)) : $v, $isi);
        foreach (['phone_number', 'parent_phone'] as $n) if (isset($data[$n])) $data[$n] = '+' . Wa::nomor($data[$n]);
        if (isset($data['interests'])) $data['interests'] = array_values(array_unique($data['interests']));
        if (isset($data['grade'])) {
            $data['grade'] = (int) $data['grade'];
            $data['grade_year'] = Member::tahunAjaran();
            if ($data['grade'] === 13) $data['school'] = null;
        }
        if (isset($data['fire_cell'])) {
            $punya = ! in_array($data['fire_cell'], ['belum', 'tidak-tahu'], true);
            $data['fire_cell_ragu'] = $data['fire_cell'] === 'tidak-tahu';
            $data['is_joined'] = $punya;
            if (! $punya) $data['fire_cell'] = null;
        }
        if (isset($data['consent'])) $data['consent_at'] = now();
        unset($data['consent']);

        return $data;
    }

    /** Orang yang tanggal lahirnya sama, dan nama atau WhatsApp-nya juga sama. */
    public static function kembar(array $data): ?Member
    {
        $setanggal = Member::whereDate('birth_date', $data['birth_date'])->get();
        $sebut = fn ($nama) => mb_strtolower(preg_replace('/\s+/u', ' ', trim($nama)));

        return $setanggal->first(fn ($m) => $sebut($m->name) === $sebut($data['name']))
            ?? self::cari($data['phone_number'], $data['birth_date'])->first()
            // Data lama yang tanggal lahirnya belum diketahui: nama dan nomornya harus sama-sama cocok
            ?? Member::whereDate('birth_date', Member::TANGGAL_KOSONG)->get()->first(fn ($m) => self::namaSama($m, $data) && self::nomorSama($m, $data['phone_number']));
    }

    public static function namaSama(Member $m, array $data): bool
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($m->name))) === mb_strtolower($data['name']);
    }

    /** Semua orang dengan WhatsApp dan tanggal lahir ini. Anak kembar bisa lebih dari satu. */
    public static function cari(string $nomor, string $lahir)
    {
        if ($lahir === Member::TANGGAL_KOSONG) return Member::whereKey([])->get(); // tanda "belum diketahui", bukan tanggal lahir

        return Member::whereDate('birth_date', $lahir)->get()->filter(fn ($m) => self::nomorSama($m, $nomor))->values();
    }

    public static function nomorSama(Member $m, string $nomor): bool
    {
        return strlen(preg_replace('/\D/', '', (string) $m->phone_number)) >= 8 && Wa::nomor($m->phone_number) === Wa::nomor($nomor);
    }

    /** Isi yang masih kosong saja. Data yang sudah ada tidak pernah ditimpa. */
    public static function lengkapi(Member $member, array $data): Member
    {
        $ikut = ['grade' => ['grade', 'grade_year'], 'fire_cell' => ['fire_cell', 'fire_cell_ragu', 'is_joined'], 'consent' => ['consent_at']];
        $kolom = array_merge([], ...array_map(fn ($isian) => $ikut[$isian] ?? [$isian], $member->kurang()));

        return self::simpan(array_intersect_key($data, array_flip($kolom)), $member);
    }

    /** Kiriman dengan nomor yang sama diproses satu-satu, supaya tombol yang ditekan dua kali tidak membuat dua orang. */
    public static function bergiliran(string $nomor, \Closure $kerja): mixed
    {
        try {
            return Cache::store(config('cache.limiter', 'file'))->lock('jemaat:' . $nomor, 15)->block(10, $kerja);
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['phone_number' => 'Website lagi ramai. Tekan kirim sekali lagi.']);
        }
    }

    public static function simpan(array $data, ?Member $lama = null): Member
    {
        $member = $lama ?? new Member;
        $member->fill($data)->save();

        return $member;
    }

    /** Tamu yang mendaftar di /datang ditandai sudah datang. */
    public static function tamuDatang(Member $member): void
    {
        Visitor::ensureTableExists();
        Visitor::where('phone', Wa::nomor($member->phone_number))->whereNull('arrived_at')->update(['arrived_at' => now()]);
    }
}
