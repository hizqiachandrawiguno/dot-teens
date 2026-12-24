<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Member;
use App\Models\User;
use App\Support\Hadir;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Meja usher di pintu ibadah. */
class PintuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo('2027-01-10 11:40:00');
        $this->actingAs(User::factory()->create(['role' => 'volunteer', 'status' => 'approved', 'name' => 'Kak Rio']));
    }

    private function anak(string $nama): Member
    {
        return Member::create(['name' => $nama, 'nickname' => strtok($nama, ' '), 'phone_number' => '+6281200001111', 'birth_date' => '2011-05-02', 'address' => 'Jl. Rahasia 9', 'grade' => 9, 'grade_year' => 2026, 'parent_name' => 'Ibu Contoh', 'parent_phone' => '+6281200002222']);
    }

    public function test_usher_sees_and_changes_attendance(): void
    {
        [$ani, $budi] = [$this->anak('Ani Satu'), $this->anak('Budi Dua')];
        $this->anak('Cici Pindah')->update(['inactive_at' => now()]);
        Attendance::catat($budi, '2027-01-03');

        $this->get('/admin/pintu')->assertOk()->assertSee('0 sudah hadir')->assertSee('Ani Satu')->assertSee('Kelas 9')
            ->assertSee(e(route('hadir.isi', ['kode' => Hadir::kode(), 'pinjam' => 1])), false)
            ->assertDontSee('Rahasia')->assertDontSee('1200001111')->assertDontSee('1200002222')->assertDontSee('Ibu Contoh');
        foreach ([$ani, $budi] as $a) $this->post("/admin/pintu/{$a->id}", ['hadir' => 1])->assertRedirect();
        $this->post("/admin/pintu/{$ani->id}", ['hadir' => 1]);
        $this->assertSame(3, Attendance::count());
        $html = $this->get('/admin/pintu')->assertSee('2 sudah hadir')->getContent();
        $this->assertSame(1, substr_count($html, 'Baru pertama datang'));

        $this->post("/admin/pintu/{$budi->id}", ['hadir' => 0]);
        $this->assertSame(['2027-01-03'], $budi->attendances()->pluck('attendance_date')->map(fn ($t) => substr($t, 0, 10))->all());
        $this->assertStringContainsString('Budi Dua', ActivityLog::where('action', 'BATAL HADIR')->sole()->description);
    }

    public function test_only_on_sundays_and_only_for_ushers(): void
    {
        $a = $this->anak('Ani');
        $this->travelTo('2027-01-11 11:00');
        $this->get('/admin/pintu')->assertOk()->assertSee('hari Minggu')->assertDontSee('Catat hadir');
        $this->post("/admin/pintu/{$a->id}", ['hadir' => 1])->assertSessionHas('error');
        $this->assertSame(0, Attendance::count());
        $this->travelTo('2027-01-10 11:00');
        $this->actingAs(User::factory()->create(['role' => 'div_sosmed', 'status' => 'approved']));
        $this->get('/admin/pintu')->assertForbidden();
        $this->post("/admin/pintu/{$a->id}", ['hadir' => 1])->assertForbidden();
    }
}
