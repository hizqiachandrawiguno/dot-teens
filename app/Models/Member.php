<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Member extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'name', 'phone_number', 'birth_date', 'address', 'phone', 'is_joined',
        'fire_cell', 'hobby', 'instagram', 'email', 'parent_name', 'parent_phone', 'school', 'consent_at',
        'nickname', 'district', 'grade', 'grade_year', 'interests', 'fire_cell_ragu', 'inactive_at',
    ];

    protected $hidden = ['device_token'];

    protected $casts = [
        'consent_at' => 'datetime',
        'inactive_at' => 'datetime',
        'interests' => 'array',
        'fire_cell_ragu' => 'boolean',
        'grade' => 'integer',
        'grade_year' => 'integer',
        'is_joined' => 'boolean',
    ];

    /**
     * Kolom pendataan 2027. grade: kelas 7 sampai 12, 13 = sudah lulus, dicatat bersama tahun ajarannya.
     * fire_cell_ragu: true = tidak tahu Fire Cell-nya, false = belum punya, null = belum ditanya.
     */
    public const KOLOM_BARU = [
        'nickname' => 'string', 'district' => 'string', 'grade' => 'smallInteger', 'grade_year' => 'smallInteger',
        'interests' => 'text', 'fire_cell_ragu' => 'boolean', 'device_token' => 'string', 'inactive_at' => 'timestamp',
    ];

    /** Dipakai migrasi, dan oleh halaman jemaat kalau server belum menjalankan `php artisan migrate`. */
    public static function pastikanKolom(): void
    {
        // consent_at milik migrasi 2026_12_23, yang mungkin juga belum dijalankan
        $kolom = self::KOLOM_BARU + ['consent_at' => 'timestamp'];
        $kurang = array_diff(array_keys($kolom), Schema::getColumnListing('members'));
        if (! $kurang) return;

        Schema::table('members', function (Blueprint $table) use ($kurang, $kolom) {
            foreach ($kurang as $nama) {
                $baru = $table->{$kolom[$nama]}($nama)->nullable();
                if ($nama === 'device_token') $baru->unique();
            }
        });
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    /** Kolom birth_date wajib diisi, jadi tanggal ini dipakai kalau tanggal lahirnya tidak diketahui. */
    public const TANGGAL_KOSONG = '2000-01-01';

    /** Tanggal lahir, atau null kalau tidak diketahui. */
    public function getTanggalLahirAttribute(): ?\Carbon\Carbon
    {
        $isi = substr((string) $this->birth_date, 0, 10);
        if (in_array($isi, ['', self::TANGGAL_KOSONG, '1970-01-01', '0000-00-00'], true)) return null;

        return \Carbon\Carbon::parse($isi)->locale('id');
    }

    /** Tahun ajaran berjalan, ditulis dengan tahun awalnya. Berganti setiap Juli. */
    public static function tahunAjaran(): int
    {
        return now()->month >= 7 ? now()->year : now()->year - 1;
    }

    public function getKelasKiniAttribute(): ?int
    {
        return $this->grade && $this->grade_year ? min(13, $this->grade + self::tahunAjaran() - $this->grade_year) : null;
    }

    public function getNamaKelasAttribute(): string
    {
        return match ($this->kelas_kini) { null => '-', 13 => 'Sudah lulus', default => "Kelas {$this->kelas_kini}" };
    }

    public function getNamaMinatAttribute(): string
    {
        return collect($this->interests)->map(fn ($k) => \App\Support\FormJemaat::MINAT[$k] ?? $k)->join(', ');
    }

    public function getPanggilanAttribute(): string
    {
        return $this->nickname ?: explode(' ', trim($this->name))[0];
    }

    public function scopeKelas($q, int $kelas)
    {
        return $q->whereNotNull('grade')->whereRaw('grade_year - grade ' . ($kelas === 13 ? '<=' : '=') . ' ?', [self::tahunAjaran() - $kelas]);
    }

    public function scopeAktif($q)
    {
        return $q->whereNull('inactive_at');
    }

    /** Isian wajib yang masih kosong, dengan nama isian di form. */
    public function kurang(): array
    {
        $ada = [
            'name' => $this->name, 'nickname' => $this->nickname,
            'phone_number' => strlen(preg_replace('/\D/', '', (string) $this->phone_number)) >= 8,
            'birth_date' => $this->tanggal_lahir, 'address' => $this->address, 'district' => $this->district,
            'grade' => $this->grade, 'school' => $this->school || $this->kelas_kini === 13,
            'fire_cell' => $this->fire_cell || $this->fire_cell_ragu !== null, 'interests' => $this->interests,
            'parent_name' => $this->parent_name,
            'parent_phone' => strlen(preg_replace('/\D/', '', (string) $this->parent_phone)) >= 8,
            'consent' => $this->consent_at,
        ];

        return array_keys(array_filter($ada, fn ($isi) => ! $isi));
    }
}
