<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Data jemaat: kelas yang naik sendiri, kelengkapan, dan halaman pastoral. */
class DataJemaatTest extends TestCase
{
    use RefreshDatabase;

    private function anak(array $isi = []): Member
    {
        return Member::forceCreate($isi + [
            'name' => 'Maureen Contoh', 'nickname' => 'Maureen', 'phone_number' => '+6281200001111', 'birth_date' => '2011-05-02',
            'address' => 'Jl. Rahasia 9', 'district' => 'Sawangan', 'grade' => 9, 'grade_year' => 2026, 'school' => 'SMPN 1 Depok',
            'fire_cell' => 'Awesome', 'is_joined' => true, 'interests' => ['musik'],
            'parent_name' => 'Ibu Contoh', 'parent_phone' => '+6281200002222', 'consent_at' => now(),
        ]);
    }

    public function test_grade_goes_up_every_july(): void
    {
        $a = $this->anak();
        foreach (['2027-06-30' => 'Kelas 9', '2027-07-01' => 'Kelas 10', '2030-06-30' => 'Kelas 12', '2031-08-01' => 'Sudah lulus'] as $hari => $kelas) {
            $this->travelTo($hari);
            $this->assertSame($kelas, $a->fresh()->nama_kelas, $hari);
        }
        $this->assertSame(1, Member::kelas(13)->count());
        $this->travelTo('2027-07-01');
        $this->assertSame([0, 1, 0], [Member::kelas(9)->count(), Member::kelas(10)->count(), Member::kelas(13)->count()]);
        $this->assertSame('-', (new Member)->nama_kelas);
    }

    public function test_missing_answers_are_listed(): void
    {
        $this->assertSame([], $this->anak()->fresh()->kurang());
        $this->assertSame([], $this->anak(['grade' => 13, 'school' => null, 'fire_cell' => null, 'fire_cell_ragu' => false])->fresh()->kurang());
        $kurang = $this->anak(['address' => '', 'birth_date' => Member::TANGGAL_KOSONG, 'phone_number' => '-', 'fire_cell' => null, 'interests' => null, 'consent_at' => null])->fresh()->kurang();
        $this->assertSame(['phone_number', 'birth_date', 'address', 'fire_cell', 'interests', 'consent'], $kurang);
    }

    public function test_attendance_is_saved_once_and_reactivates(): void
    {
        $a = $this->anak(['inactive_at' => now()]);
        $this->assertSame(0, Member::aktif()->count());
        $this->assertTrue(Attendance::catat($a, '2027-01-03'));
        $this->assertFalse(Attendance::catat($a, '2027-01-03'));
        $this->assertSame(1, Attendance::count());
        $this->assertNull($a->fresh()->inactive_at);
    }

    public function test_columns_are_added_without_migration(): void
    {
        Schema::table('members', fn ($t) => $t->dropUnique(['device_token']));
        Schema::table('members', fn ($t) => $t->dropColumn(array_keys(Member::KOLOM_BARU)));
        Member::pastikanKolom();
        Member::pastikanKolom();
        $this->assertTrue(Schema::hasColumns('members', array_keys(Member::KOLOM_BARU)));
    }
}
